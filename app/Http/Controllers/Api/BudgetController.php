<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BudgetResource;
use App\Models\Budget;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Member 4 - Budget: CRUD for budget lines + chart data for the budget page.
// Only admin and accountant can use these routes (see routes/api.php).
class BudgetController extends Controller
{
    // GET /api/budgets?year=2026&month=3&category=Utilities
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'category' => ['nullable', Rule::in(Budget::CATEGORIES)],
        ]);

        $budgets = Budget::query()
            ->when($request->query('year'), fn ($q, $year) => $q->where('year', $year))
            ->when($request->query('month'), fn ($q, $month) => $q->where('month', $month))
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->orderBy('year')
            ->orderBy('month')
            ->orderBy('category')
            ->get();

        return response()->json([
            'budgets' => BudgetResource::collection($budgets)->resolve(),
            'categories' => Budget::CATEGORIES,
        ]);
    }

    // GET /api/budgets/{id}
    public function show(Budget $budget): JsonResponse
    {
        return response()->json(['budget' => (new BudgetResource($budget))->resolve()]);
    }

    // POST /api/budgets   { category, year, month, planned, spent?, notes? }
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $budget = Budget::create($data);

        return response()->json([
            'message' => 'Budget line added.',
            'budget' => (new BudgetResource($budget))->resolve(),
        ], 201);
    }

    // PUT /api/budgets/{id}   (send only the fields you want to change)
    public function update(Request $request, Budget $budget): JsonResponse
    {
        $budget->update($this->validated($request, $budget));

        return response()->json([
            'message' => 'Budget line updated.',
            'budget' => (new BudgetResource($budget->fresh()))->resolve(),
        ]);
    }

    // DELETE /api/budgets/{id}
    public function destroy(Budget $budget): JsonResponse
    {
        $budget->delete();

        return response()->json(['message' => 'Budget line deleted.']);
    }

    // GET /api/budgets/summary?year=2026
    // Everything the budget charts need, already grouped by the server.
    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $year = (int) ($request->query('year') ?? now()->year);
        $budgets = Budget::where('year', $year)->get();

        $planned = (float) $budgets->sum('planned');
        $spent = (float) $budgets->sum('spent');

        // Bar chart: planned vs spent per category
        $byCategory = ['labels' => Budget::CATEGORIES, 'planned' => [], 'spent' => []];
        foreach (Budget::CATEGORIES as $category) {
            $rows = $budgets->where('category', $category);
            $byCategory['planned'][] = round((float) $rows->sum('planned'), 2);
            $byCategory['spent'][] = round((float) $rows->sum('spent'), 2);
        }

        // Line chart: planned vs spent per month
        $byMonth = ['labels' => Budget::MONTH_LABELS, 'planned' => [], 'spent' => []];
        for ($month = 1; $month <= 12; $month++) {
            $rows = $budgets->where('month', $month);
            $byMonth['planned'][] = round((float) $rows->sum('planned'), 2);
            $byMonth['spent'][] = round((float) $rows->sum('spent'), 2);
        }

        // Pie / doughnut chart: share of total spending per category (percent)
        $spendingShare = [
            'labels' => Budget::CATEGORIES,
            'values' => array_map(
                fn ($value) => $spent > 0 ? round($value / $spent * 100, 1) : 0,
                $byCategory['spent'],
            ),
        ];

        // Table: every line where spending went over the plan
        $overBudget = $budgets
            ->filter(fn ($b) => (float) $b->spent > (float) $b->planned)
            ->sortBy([['month', 'asc'], ['category', 'asc']])
            ->values();

        return response()->json([
            'year' => $year,
            'totals' => [
                'planned' => round($planned, 2),
                'spent' => round($spent, 2),
                'remaining' => round($planned - $spent, 2),
                'usedPercent' => $planned > 0 ? round($spent / $planned * 100, 1) : 0,
                'lines' => $budgets->count(),
                'overBudgetLines' => $overBudget->count(),
            ],
            'byCategory' => $byCategory,
            'byMonth' => $byMonth,
            'spendingShare' => $spendingShare,
            'overBudget' => BudgetResource::collection($overBudget)->resolve(),
            'storeRevenue' => $this->storeRevenue($year),
        ]);
    }

    // Income from the store (Member 2's orders): confirmed + delivered orders per month.
    // Grouped in PHP so it works the same on MySQL and on the SQLite test database.
    private function storeRevenue(int $year): array
    {
        $values = array_fill(0, 12, 0.0);

        Order::whereIn('status', ['confirmed', 'delivered'])
            ->whereBetween('created_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
            ->get(['total', 'created_at'])
            ->each(function ($order) use (&$values) {
                $values[$order->created_at->month - 1] += (float) $order->total;
            });

        return [
            'labels' => Budget::MONTH_LABELS,
            'values' => array_map(fn ($v) => round($v, 2), $values),
            'total' => round(array_sum($values), 2),
        ];
    }

    private function validated(Request $request, ?Budget $budget = null): array
    {
        $partial = $budget !== null;
        $required = $partial ? 'sometimes' : 'required';

        // The (category, year, month) of the line after this request
        $category = $request->input('category', $budget?->category);
        $year = $request->input('year', $budget?->year);
        $month = $request->input('month', $budget?->month);

        $unique = Rule::unique('budgets', 'category')
            ->where(fn ($q) => $q->where('year', $year)->where('month', $month));
        if ($budget) {
            $unique->ignore($budget->id);
        }

        $data = $request->validate([
            'category' => [$required, Rule::in(Budget::CATEGORIES)],
            'year' => [$required, 'integer', 'between:2000,2100'],
            'month' => [$required, 'integer', 'between:1,12'],
            'planned' => [$required, 'numeric', 'min:0', 'max:99999999'],
            'spent' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Check the unique rule on the final values (also when only year or month changes)
        validator(
            ['category' => $category],
            ['category' => [$unique]],
            ['category.unique' => 'This category already has a budget for that month.'],
        )->validate();

        return $data;
    }
}
