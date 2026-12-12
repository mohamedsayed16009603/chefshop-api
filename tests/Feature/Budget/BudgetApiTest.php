<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\BudgetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Member 4 - Budget API tests.
class BudgetApiTest extends TestCase
{
    use RefreshDatabase;

    private int $userCounter = 0;

    private function makeUser(string $role): User
    {
        $this->userCounter++;
        $username = "{$role}{$this->userCounter}";

        return User::create([
            'username' => $username,
            'name' => ucfirst($role).' Test',
            'email' => "{$username}@chefshop.test",
            'password' => 'secret123',
            'role' => $role,
        ]);
    }

    private function loginAs(string $role): User
    {
        $user = $this->makeUser($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private array $line = [
        'category' => 'Utilities',
        'year' => 2026,
        'month' => 3,
        'planned' => 3000,
        'spent' => 3600,
        'notes' => 'Gas price went up',
    ];

    // ---------- access ----------

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/budgets')->assertStatus(401);
        $this->getJson('/api/budgets/summary')->assertStatus(401);
    }

    public function test_student_gets_403(): void
    {
        $this->loginAs('student');

        $this->getJson('/api/budgets')->assertStatus(403);
        $this->getJson('/api/budgets/summary')->assertStatus(403);
        $this->postJson('/api/budgets', $this->line)->assertStatus(403);
    }

    public function test_admin_and_accountant_can_read(): void
    {
        $this->seed(BudgetSeeder::class);

        foreach (['admin', 'accountant'] as $role) {
            $this->loginAs($role);
            $this->getJson('/api/budgets?year=2026')->assertOk()->assertJsonCount(72, 'budgets');
        }
    }

    // ---------- CRUD ----------

    public function test_accountant_can_create_a_budget_line(): void
    {
        $accountant = $this->loginAs('accountant');

        $this->postJson('/api/budgets', $this->line)
            ->assertCreated()
            ->assertJsonPath('budget.category', 'Utilities')
            ->assertJsonPath('budget.monthLabel', 'Mar')
            ->assertJsonPath('budget.remaining', -600)
            ->assertJsonPath('budget.usedPercent', 120)
            ->assertJsonPath('budget.overBudget', true)
            ->assertJsonPath('budget.createdBy', $accountant->id);

        $this->assertDatabaseHas('budgets', ['category' => 'Utilities', 'month' => 3, 'created_by' => $accountant->id]);
    }

    public function test_spent_defaults_to_zero(): void
    {
        $this->loginAs('admin');

        $data = $this->line;
        unset($data['spent']);

        $this->postJson('/api/budgets', $data)
            ->assertCreated()
            ->assertJsonPath('budget.spent', 0)
            ->assertJsonPath('budget.overBudget', false);
    }

    public function test_create_is_validated(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/budgets', [
            'category' => 'Holidays',
            'year' => 1990,
            'month' => 13,
            'planned' => -5,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category', 'year', 'month', 'planned']);
    }

    public function test_same_category_and_month_cannot_be_added_twice(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/budgets', $this->line)->assertCreated();
        $this->postJson('/api/budgets', $this->line)
            ->assertStatus(422)
            ->assertJsonPath('errors.category.0', 'This category already has a budget for that month.');

        // a different month is fine
        $this->postJson('/api/budgets', [...$this->line, 'month' => 4])->assertCreated();
    }

    public function test_list_can_be_filtered(): void
    {
        $this->seed(BudgetSeeder::class);
        $this->loginAs('accountant');

        $this->getJson('/api/budgets?year=2026&month=1')->assertOk()->assertJsonCount(6, 'budgets');
        $this->getJson('/api/budgets?year=2026&category=Salaries')->assertOk()->assertJsonCount(12, 'budgets');
        $this->getJson('/api/budgets?category=Holidays')->assertStatus(422);
    }

    public function test_show_update_and_delete(): void
    {
        $this->loginAs('admin');
        $budget = Budget::factory()->create(['category' => 'Marketing', 'month' => 5, 'planned' => 2000, 'spent' => 500]);

        $this->getJson("/api/budgets/{$budget->id}")
            ->assertOk()
            ->assertJsonPath('budget.planned', 2000);

        $this->putJson("/api/budgets/{$budget->id}", ['spent' => 2500])
            ->assertOk()
            ->assertJsonPath('budget.spent', 2500)
            ->assertJsonPath('budget.overBudget', true)
            ->assertJsonPath('budget.category', 'Marketing'); // unchanged fields stay

        $this->deleteJson("/api/budgets/{$budget->id}")->assertOk();
        $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
        $this->getJson("/api/budgets/{$budget->id}")->assertStatus(404);
    }

    public function test_update_cannot_move_a_line_onto_an_existing_month(): void
    {
        $this->loginAs('admin');
        Budget::factory()->create(['category' => 'Equipment', 'year' => 2026, 'month' => 1]);
        $feb = Budget::factory()->create(['category' => 'Equipment', 'year' => 2026, 'month' => 2]);

        $this->putJson("/api/budgets/{$feb->id}", ['month' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category']);

        // saving a line without changing its month is fine
        $this->putJson("/api/budgets/{$feb->id}", ['month' => 2, 'planned' => 100])->assertOk();
    }

    // ---------- chart data ----------

    public function test_summary_gives_the_chart_data(): void
    {
        $this->loginAs('accountant');
        Budget::factory()->create(['category' => 'Ingredients', 'year' => 2026, 'month' => 1, 'planned' => 1000, 'spent' => 800]);
        Budget::factory()->create(['category' => 'Utilities', 'year' => 2026, 'month' => 1, 'planned' => 500, 'spent' => 700]);
        Budget::factory()->create(['category' => 'Ingredients', 'year' => 2026, 'month' => 2, 'planned' => 1000, 'spent' => 500]);
        Budget::factory()->create(['category' => 'Ingredients', 'year' => 2025, 'month' => 2, 'planned' => 9999, 'spent' => 9999]); // other year

        $this->getJson('/api/budgets/summary?year=2026')
            ->assertOk()
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('totals.planned', 2500)
            ->assertJsonPath('totals.spent', 2000)
            ->assertJsonPath('totals.remaining', 500)
            ->assertJsonPath('totals.usedPercent', 80)
            ->assertJsonPath('totals.overBudgetLines', 1)
            // bar chart (labels follow Budget::CATEGORIES: Ingredients is 0, Utilities is 3)
            ->assertJsonPath('byCategory.labels.0', 'Ingredients')
            ->assertJsonPath('byCategory.planned.0', 2000)
            ->assertJsonPath('byCategory.spent.0', 1300)
            ->assertJsonPath('byCategory.spent.3', 700)
            // line chart
            ->assertJsonCount(12, 'byMonth.labels')
            ->assertJsonPath('byMonth.spent.0', 1500)
            ->assertJsonPath('byMonth.spent.1', 500)
            ->assertJsonPath('byMonth.spent.2', 0)
            // pie chart: 1300 / 2000 = 65%, 700 / 2000 = 35%
            ->assertJsonPath('spendingShare.values.0', 65)
            ->assertJsonPath('spendingShare.values.3', 35)
            // over-budget table
            ->assertJsonCount(1, 'overBudget')
            ->assertJsonPath('overBudget.0.category', 'Utilities');
    }

    public function test_summary_with_no_data_returns_zeros(): void
    {
        $this->loginAs('admin');

        $this->getJson('/api/budgets/summary?year=2030')
            ->assertOk()
            ->assertJsonPath('totals.planned', 0)
            ->assertJsonPath('totals.usedPercent', 0)
            ->assertJsonPath('spendingShare.values.0', 0)
            ->assertJsonCount(0, 'overBudget');
    }

    public function test_summary_includes_store_revenue_from_orders(): void
    {
        $this->loginAs('admin');
        $student = $this->makeUser('student');

        $order = fn (string $status, float $total, string $date) => Order::forceCreate([
            'user_id' => $student->id,
            'customer_name' => 'Sam',
            'phone' => '01012345678',
            'address' => '12 Tahrir St',
            'payment_method' => 'cash',
            'total' => $total,
            'status' => $status,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        $order('delivered', 450, '2026-03-10 12:00:00');
        $order('confirmed', 50, '2026-03-20 12:00:00');
        $order('pending', 999, '2026-03-21 12:00:00');   // not paid yet: ignored
        $order('cancelled', 999, '2026-03-22 12:00:00'); // ignored
        $order('delivered', 999, '2025-03-22 12:00:00'); // other year: ignored

        $this->getJson('/api/budgets/summary?year=2026')
            ->assertOk()
            ->assertJsonPath('storeRevenue.values.2', 500)
            ->assertJsonPath('storeRevenue.total', 500);
    }

    public function test_summary_year_is_validated(): void
    {
        $this->loginAs('admin');
        $this->getJson('/api/budgets/summary?year=abc')->assertStatus(422);
    }
}
