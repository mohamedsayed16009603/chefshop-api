<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeInvoiceResource;
use App\Models\FeeInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Member 3 - Student fees: invoices CRUD + mark paid.
// Admin + accountant manage every invoice. A student can only read their OWN invoices
// (checked here on the server, not only in Angular).
class FeeController extends Controller
{
    // GET /api/fees?status=unpaid
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(FeeInvoice::STATUSES)],
        ]);

        $query = $this->visibleTo($request->user());

        // Totals are calculated by the server, over everything this user may see
        $billed = round((float) (clone $query)->sum('amount'), 2);
        $paid = round((float) (clone $query)->where('status', 'paid')->sum('amount'), 2);

        $invoices = $query
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'invoices' => FeeInvoiceResource::collection($invoices)->resolve(),
            'totals' => [
                'billed' => $billed,
                'paid' => $paid,
                'outstanding' => round($billed - $paid, 2),
            ],
            'modules' => FeeInvoice::MODULES,
        ]);
    }

    // GET /api/fees/students   (the list for the "Create invoice" form)
    public function students(): JsonResponse
    {
        $students = User::where('role', 'student')
            ->orderBy('name')
            ->get(['username', 'name']);

        return response()->json(['students' => $students]);
    }

    // GET /api/fees/{id}
    public function show(Request $request, FeeInvoice $invoice): JsonResponse
    {
        $this->ensureCanSee($request->user(), $invoice);

        return response()->json(['invoice' => (new FeeInvoiceResource($invoice->load('student')))->resolve()]);
    }

    // POST /api/fees   { studentUsername, module, amount, dueDate }
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $invoice = FeeInvoice::create([
            'student_id' => $data['student_id'],
            'module' => $data['module'],
            'amount' => $data['amount'],
            'due_date' => $data['dueDate'],
            'status' => 'unpaid',
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => "Invoice #{$invoice->id} created.",
            'invoice' => (new FeeInvoiceResource($invoice->load('student')))->resolve(),
        ], 201);
    }

    // PUT /api/fees/{id}   (send only the fields you want to change)
    public function update(Request $request, FeeInvoice $invoice): JsonResponse
    {
        $data = $this->validated($request, partial: true);

        $changes = [];
        if (isset($data['student_id'])) $changes['student_id'] = $data['student_id'];
        if (isset($data['module'])) $changes['module'] = $data['module'];
        if (isset($data['amount'])) $changes['amount'] = $data['amount'];
        if (isset($data['dueDate'])) $changes['due_date'] = $data['dueDate'];

        $invoice->update($changes);

        return response()->json([
            'message' => "Invoice #{$invoice->id} updated.",
            'invoice' => (new FeeInvoiceResource($invoice->fresh()->load('student')))->resolve(),
        ]);
    }

    // POST /api/fees/{id}/pay   (the server sets the payment date)
    public function markPaid(FeeInvoice $invoice): JsonResponse
    {
        if ($invoice->status === 'paid') {
            return response()->json(['message' => "Invoice #{$invoice->id} is already paid."], 422);
        }

        $invoice->update(['status' => 'paid', 'paid_on' => now()->toDateString()]);

        return response()->json([
            'message' => "Invoice #{$invoice->id} marked as paid.",
            'invoice' => (new FeeInvoiceResource($invoice->fresh()->load('student')))->resolve(),
        ]);
    }

    // DELETE /api/fees/{id}
    public function destroy(FeeInvoice $invoice): JsonResponse
    {
        $id = $invoice->id;
        $invoice->delete();

        return response()->json(['message' => "Invoice #{$id} deleted."]);
    }

    /** Admin + accountant see everything, a student only their own invoices. */
    private function visibleTo(User $user): Builder
    {
        return FeeInvoice::with('student')
            ->when($user->role === 'student', fn ($q) => $q->where('student_id', $user->id));
    }

    private function ensureCanSee(User $user, FeeInvoice $invoice): void
    {
        if ($user->role === 'student' && $invoice->student_id !== $user->id) {
            abort(response()->json(['message' => 'You can only see your own invoices.'], 403));
        }
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        $data = $request->validate([
            'studentUsername' => [$required, 'string', Rule::exists('users', 'username')->where('role', 'student')],
            'module' => [$required, Rule::in(FeeInvoice::MODULES)],
            'amount' => [$required, 'numeric', 'gt:0', 'max:1000000'],
            'dueDate' => [$required, 'date_format:Y-m-d'],
        ], [
            'studentUsername.exists' => 'Please choose an existing student.',
            'amount.gt' => 'The amount must be more than 0.',
            'dueDate.date_format' => 'The due date must look like 2026-12-31.',
        ]);

        if (isset($data['studentUsername'])) {
            $data['student_id'] = User::where('username', $data['studentUsername'])->value('id');
        }

        return $data;
    }
}
