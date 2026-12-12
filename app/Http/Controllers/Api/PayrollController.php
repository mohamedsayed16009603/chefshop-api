<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffMemberResource;
use App\Models\StaffMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Member 3 - Staff payroll: staff CRUD + the monthly JSON salary report.
// Only admin and accountant can use these routes (see routes/api.php).
class PayrollController extends Controller
{
    // GET /api/payroll/staff
    public function index(): JsonResponse
    {
        $staff = StaffMember::orderBy('id')->get();

        return response()->json([
            'staff' => StaffMemberResource::collection($staff)->resolve(),
            'totalNet' => round($staff->sum(fn (StaffMember $s) => $s->netPay()), 2),
        ]);
    }

    // GET /api/payroll/staff/{id}
    public function show(StaffMember $staff): JsonResponse
    {
        return response()->json(['staff' => (new StaffMemberResource($staff))->resolve()]);
    }

    // POST /api/payroll/staff   { name, job, baseSalary, allowances?, deductions? }
    public function store(Request $request): JsonResponse
    {
        $staff = new StaffMember($this->toColumns($this->validated($request)));

        if ($staff->netPay() < 0) {
            return response()->json([
                'message' => 'Deductions cannot be more than salary + allowances.',
                'errors' => ['deductions' => ['Deductions cannot be more than salary + allowances.']],
            ], 422);
        }

        $staff->save();

        return response()->json([
            'message' => "{$staff->name} added to payroll.",
            'staff' => (new StaffMemberResource($staff->fresh()))->resolve(),
        ], 201);
    }

    // PUT /api/payroll/staff/{id}   (send only the fields you want to change)
    public function update(Request $request, StaffMember $staff): JsonResponse
    {
        $staff->fill($this->toColumns($this->validated($request, partial: true)));

        // Deductions can't be more than what the person earns (checked before saving)
        if ($staff->netPay() < 0) {
            return response()->json([
                'message' => 'Deductions cannot be more than salary + allowances.',
                'errors' => ['deductions' => ['Deductions cannot be more than salary + allowances.']],
            ], 422);
        }

        $staff->save();

        return response()->json([
            'message' => "{$staff->name}'s pay updated.",
            'staff' => (new StaffMemberResource($staff))->resolve(),
        ]);
    }

    // DELETE /api/payroll/staff/{id}
    public function destroy(StaffMember $staff): JsonResponse
    {
        $name = $staff->name;
        $staff->delete();

        return response()->json(['message' => "{$name} removed from payroll."]);
    }

    // GET /api/payroll/report?month=2026-12
    // The monthly salary report, generated on the server as JSON (Angular saves it as a .json file).
    public function report(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ], [
            'month.date_format' => 'The month must look like 2026-12.',
        ]);

        $staff = StaffMember::orderBy('id')->get();

        $report = [
            'school' => 'ChefShop Culinary School',
            'month' => $data['month'],
            'generatedAt' => now()->toIso8601String(),
            'generatedBy' => $request->user()->username,
            'staff' => $staff->map(fn (StaffMember $s) => [
                'name' => $s->name,
                'job' => $s->job,
                'baseSalary' => (float) $s->base_salary,
                'allowances' => (float) $s->allowances,
                'deductions' => (float) $s->deductions,
                'netPay' => $s->netPay(),
            ])->values(),
            'totals' => [
                'staffCount' => $staff->count(),
                'baseSalaries' => round((float) $staff->sum('base_salary'), 2),
                'allowances' => round((float) $staff->sum('allowances'), 2),
                'deductions' => round((float) $staff->sum('deductions'), 2),
            ],
            'totalNetPay' => round($staff->sum(fn (StaffMember $s) => $s->netPay()), 2),
        ];

        return response()->json($report, 200, [
            'Content-Disposition' => "inline; filename=\"salary-report-{$data['month']}.json\"",
        ]);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'min:2', 'max:100'],
            'job' => [$required, Rule::in(StaffMember::JOBS)],
            'baseSalary' => [$required, 'numeric', 'gt:0', 'max:1000000'],
            'allowances' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
            'deductions' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'baseSalary.gt' => 'The base salary must be more than 0.',
            'allowances.min' => 'Allowances cannot be negative.',
            'deductions.min' => 'Deductions cannot be negative.',
        ]);
    }

    /** camelCase from Angular → snake_case columns */
    private function toColumns(array $data): array
    {
        $map = ['name' => 'name', 'job' => 'job', 'baseSalary' => 'base_salary', 'allowances' => 'allowances', 'deductions' => 'deductions'];
        $columns = [];
        foreach ($map as $key => $column) {
            if (array_key_exists($key, $data)) $columns[$column] = $data[$key];
        }

        return $columns;
    }
}
