<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BudgetEntryResource;
use App\Models\BudgetEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Member 4 - Budget: income/expense entries per department + the numbers for the charts.
// Only admin and accountant can use these routes (see routes/api.php).
class BudgetController extends Controller
{
    // GET /api/budget/entries?department=Kitchen&type=expense
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'department' => ['nullable', Rule::in(BudgetEntry::DEPARTMENTS)],
            'type' => ['nullable', Rule::in(BudgetEntry::TYPES)],
        ]);

        $entries = BudgetEntry::query()
            ->when($request->query('department'), fn ($q, $department) => $q->where('department', $department))
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->orderBy('id')
            ->get();

        return response()->json([
            'entries' => BudgetEntryResource::collection($entries)->resolve(),
            'departments' => BudgetEntry::DEPARTMENTS,
        ]);
    }

    // GET /api/budget/entries/{id}
    public function show(BudgetEntry $entry): JsonResponse
    {
        return response()->json(['entry' => (new BudgetEntryResource($entry))->resolve()]);
    }

    // POST /api/budget/entries   { department, type, description, amount }
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $entry = BudgetEntry::create($data);

        return response()->json([
            'message' => 'Entry added.',
            'entry' => (new BudgetEntryResource($entry))->resolve(),
        ], 201);
    }

    // PUT /api/budget/entries/{id}   (send only the fields you want to change)
    public function update(Request $request, BudgetEntry $entry): JsonResponse
    {
        $entry->update($this->validated($request, partial: true));

        return response()->json([
            'message' => 'Entry updated.',
            'entry' => (new BudgetEntryResource($entry->fresh()))->resolve(),
        ]);
    }

    // DELETE /api/budget/entries/{id}
    public function destroy(BudgetEntry $entry): JsonResponse
    {
        $entry->delete();

        return response()->json(['message' => 'Entry deleted.']);
    }

    // GET /api/budget/summary
    // Totals and one row per department, calculated by the server. The charts use this.
    public function summary(): JsonResponse
    {
        // One query: SUM(amount) grouped by department and type
        $sums = BudgetEntry::query()
            ->selectRaw('department, type, SUM(amount) as total')
            ->groupBy('department', 'type')
            ->get();

        $sum = fn (string $department, string $type) => round((float) ($sums
            ->first(fn ($row) => $row->department === $department && $row->type === $type)?->total ?? 0), 2);

        $byDepartment = array_map(function (string $department) use ($sum) {
            $income = $sum($department, 'income');
            $expenses = $sum($department, 'expense');

            return [
                'department' => $department,
                'income' => $income,
                'expenses' => $expenses,
                'profit' => round($income - $expenses, 2),
            ];
        }, BudgetEntry::DEPARTMENTS);

        $income = round(array_sum(array_column($byDepartment, 'income')), 2);
        $expenses = round(array_sum(array_column($byDepartment, 'expenses')), 2);

        return response()->json([
            'totals' => [
                'income' => $income,
                'expenses' => $expenses,
                'balance' => round($income - $expenses, 2),
            ],
            'byDepartment' => $byDepartment,
        ]);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'department' => [$required, Rule::in(BudgetEntry::DEPARTMENTS)],
            'type' => [$required, Rule::in(BudgetEntry::TYPES)],
            'description' => [$required, 'string', 'min:2', 'max:255'],
            'amount' => [$required, 'numeric', 'gt:0', 'max:99999999'],
        ], [
            'amount.gt' => 'The amount must be more than 0.',
        ]);
    }
}
