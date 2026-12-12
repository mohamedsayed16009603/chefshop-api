<?php

namespace Tests\Feature\Budget;

use App\Models\BudgetEntry;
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

    private array $entry = [
        'department' => 'Kitchen',
        'type' => 'expense',
        'description' => 'New oven',
        'amount' => 4500,
    ];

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

    // ---------- access ----------

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/budget/entries')->assertStatus(401);
        $this->getJson('/api/budget/summary')->assertStatus(401);
    }

    public function test_student_gets_403(): void
    {
        $this->loginAs('student');

        $this->getJson('/api/budget/entries')->assertStatus(403);
        $this->getJson('/api/budget/summary')->assertStatus(403);
        $this->postJson('/api/budget/entries', $this->entry)->assertStatus(403);
    }

    public function test_admin_and_accountant_can_list_entries(): void
    {
        $this->seed(BudgetSeeder::class);

        foreach (['admin', 'accountant'] as $role) {
            $this->loginAs($role);
            $this->getJson('/api/budget/entries')
                ->assertOk()
                ->assertJsonCount(8, 'entries')
                ->assertJsonPath('entries.0.department', 'Kitchen')
                ->assertJsonPath('entries.0.amount', 18000)
                ->assertJsonPath('departments', ['Kitchen', 'Catering', 'Store']);
        }
    }

    // ---------- CRUD ----------

    public function test_accountant_can_add_an_entry(): void
    {
        $accountant = $this->loginAs('accountant');

        $this->postJson('/api/budget/entries', $this->entry)
            ->assertCreated()
            ->assertJsonPath('message', 'Entry added.')
            ->assertJsonPath('entry.department', 'Kitchen')
            ->assertJsonPath('entry.type', 'expense')
            ->assertJsonPath('entry.amount', 4500)
            ->assertJsonPath('entry.createdBy', $accountant->id);

        $this->assertDatabaseHas('budget_entries', ['description' => 'New oven', 'created_by' => $accountant->id]);
    }

    public function test_add_is_validated(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/budget/entries', [
            'department' => 'Garden',
            'type' => 'gift',
            'description' => '',
            'amount' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['department', 'type', 'description', 'amount'])
            ->assertJsonPath('errors.amount.0', 'The amount must be more than 0.');
    }

    public function test_entries_can_be_filtered(): void
    {
        $this->seed(BudgetSeeder::class);
        $this->loginAs('accountant');

        $this->getJson('/api/budget/entries?department=Catering')->assertOk()->assertJsonCount(3, 'entries');
        $this->getJson('/api/budget/entries?type=income')->assertOk()->assertJsonCount(3, 'entries');
        $this->getJson('/api/budget/entries?department=Kitchen&type=expense')->assertOk()->assertJsonCount(2, 'entries');
        $this->getJson('/api/budget/entries?department=Garden')->assertStatus(422);
    }

    public function test_show_update_and_delete(): void
    {
        $this->loginAs('admin');
        $entry = BudgetEntry::factory()->create(['department' => 'Store', 'type' => 'income', 'amount' => 1000]);

        $this->getJson("/api/budget/entries/{$entry->id}")
            ->assertOk()
            ->assertJsonPath('entry.amount', 1000);

        $this->putJson("/api/budget/entries/{$entry->id}", ['amount' => 1500])
            ->assertOk()
            ->assertJsonPath('entry.amount', 1500)
            ->assertJsonPath('entry.department', 'Store'); // unchanged fields stay

        $this->putJson("/api/budget/entries/{$entry->id}", ['amount' => -5])->assertStatus(422);

        $this->deleteJson("/api/budget/entries/{$entry->id}")->assertOk();
        $this->assertDatabaseMissing('budget_entries', ['id' => $entry->id]);
        $this->getJson("/api/budget/entries/{$entry->id}")->assertStatus(404);
    }

    // ---------- chart data ----------

    public function test_summary_matches_the_milestone_1_numbers(): void
    {
        $this->seed(BudgetSeeder::class);
        $this->loginAs('accountant');

        $this->getJson('/api/budget/summary')
            ->assertOk()
            ->assertJsonPath('totals.income', 57000)
            ->assertJsonPath('totals.expenses', 33700)
            ->assertJsonPath('totals.balance', 23300)
            ->assertJsonCount(3, 'byDepartment')
            ->assertJsonPath('byDepartment.0', ['department' => 'Kitchen', 'income' => 18000, 'expenses' => 11700, 'profit' => 6300])
            ->assertJsonPath('byDepartment.1.profit', 11000)
            ->assertJsonPath('byDepartment.2.profit', 6000);
    }

    public function test_summary_updates_after_add_and_delete(): void
    {
        $this->seed(BudgetSeeder::class);
        $this->loginAs('admin');

        $this->postJson('/api/budget/entries', ['department' => 'Store', 'type' => 'income', 'description' => 'Spices sold', 'amount' => 1000])
            ->assertCreated();
        $this->getJson('/api/budget/summary')->assertJsonPath('totals.income', 58000);

        $first = BudgetEntry::orderBy('id')->first(); // Kitchen income 18000
        $this->deleteJson("/api/budget/entries/{$first->id}")->assertOk();
        $this->getJson('/api/budget/summary')
            ->assertJsonPath('totals.income', 40000)
            ->assertJsonPath('byDepartment.0.income', 0);
    }

    public function test_summary_with_no_entries_returns_zeros(): void
    {
        $this->loginAs('admin');

        $this->getJson('/api/budget/summary')
            ->assertOk()
            ->assertJsonPath('totals.balance', 0)
            ->assertJsonCount(3, 'byDepartment')
            ->assertJsonPath('byDepartment.2', ['department' => 'Store', 'income' => 0, 'expenses' => 0, 'profit' => 0]);
    }
}
