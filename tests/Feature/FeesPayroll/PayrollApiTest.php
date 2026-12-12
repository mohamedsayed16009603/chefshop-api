<?php

namespace Tests\Feature\FeesPayroll;

use App\Models\StaffMember;
use App\Models\User;
use Database\Seeders\PayrollSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Member 3 - Staff payroll API tests.
class PayrollApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PayrollSeeder::class); // Omar 16,500 + Laila 14,800 + Hany 7,900 = 39,200 net
    }

    private function loginAs(string $role): User
    {
        $user = User::create([
            'username' => "{$role}_tester",
            'name' => ucfirst($role).' Tester',
            'email' => "{$role}_tester@chefshop.test",
            'password' => 'secret123',
            'role' => $role,
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_guest_gets_401_and_student_gets_403(): void
    {
        $this->getJson('/api/payroll/staff')->assertStatus(401);

        $this->loginAs('student');
        $this->getJson('/api/payroll/staff')->assertStatus(403);
        $this->getJson('/api/payroll/report?month=2026-12')->assertStatus(403);
    }

    public function test_net_pay_is_calculated_by_the_server(): void
    {
        $this->loginAs('accountant');

        $this->getJson('/api/payroll/staff')
            ->assertOk()
            ->assertJsonCount(3, 'staff')
            ->assertJsonPath('staff.0.netPay', 16500)
            ->assertJsonPath('totalNet', 39200);
    }

    public function test_accountant_can_add_staff(): void
    {
        $this->loginAs('accountant');

        $this->postJson('/api/payroll/staff', ['name' => 'Nour Ali', 'job' => 'Chef', 'baseSalary' => 12000])
            ->assertStatus(201)
            ->assertJsonPath('staff.allowances', 0)
            ->assertJsonPath('staff.netPay', 12000);

        $this->getJson('/api/payroll/staff')->assertJsonPath('totalNet', 51200);
    }

    public function test_update_allowance_recalculates_net_pay(): void
    {
        $this->loginAs('admin');
        $hany = StaffMember::where('name', 'Hany Samir')->first();

        $this->putJson("/api/payroll/staff/{$hany->id}", ['allowances' => 1500])
            ->assertOk()
            ->assertJsonPath('staff.netPay', 8900);

        $this->getJson('/api/payroll/staff')->assertJsonPath('totalNet', 40200);
    }

    public function test_validation_errors(): void
    {
        $this->loginAs('admin');
        $hany = StaffMember::where('name', 'Hany Samir')->first();

        $this->postJson('/api/payroll/staff', ['name' => 'X', 'job' => 'Pilot', 'baseSalary' => -5])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'job', 'baseSalary']);

        $this->putJson("/api/payroll/staff/{$hany->id}", ['deductions' => -1])
            ->assertStatus(422)->assertJsonValidationErrors('deductions');

        // deductions bigger than the pay are refused and nothing is saved
        $this->putJson("/api/payroll/staff/{$hany->id}", ['deductions' => 99999])
            ->assertStatus(422);
        $this->assertEquals(600, (float) $hany->fresh()->deductions);
    }

    public function test_admin_can_remove_staff(): void
    {
        $this->loginAs('admin');
        $id = StaffMember::first()->id;

        $this->deleteJson("/api/payroll/staff/{$id}")->assertOk();
        $this->getJson("/api/payroll/staff/{$id}")->assertStatus(404);
    }

    public function test_monthly_json_report_is_generated_on_the_server(): void
    {
        $this->loginAs('accountant');

        $this->getJson('/api/payroll/report?month=2026-12')
            ->assertOk()
            ->assertJsonPath('school', 'ChefShop Culinary School')
            ->assertJsonPath('month', '2026-12')
            ->assertJsonPath('generatedBy', 'accountant_tester')
            ->assertJsonCount(3, 'staff')
            ->assertJsonPath('totals.allowances', 5500)
            ->assertJsonPath('totalNetPay', 39200);
    }

    public function test_report_needs_a_valid_month(): void
    {
        $this->loginAs('accountant');

        $this->getJson('/api/payroll/report')->assertStatus(422);
        $this->getJson('/api/payroll/report?month=December')->assertStatus(422);
    }
}
