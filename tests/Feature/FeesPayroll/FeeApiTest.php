<?php

namespace Tests\Feature\FeesPayroll;

use App\Models\FeeInvoice;
use App\Models\User;
use Database\Seeders\FeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Member 3 - Student fees API tests.
class FeeApiTest extends TestCase
{
    use RefreshDatabase;

    private array $invoice = [
        'studentUsername' => 'mona',
        'module' => 'Knife Skills',
        'amount' => 3000,
        'dueDate' => '2026-12-31',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FeeSeeder::class); // student, mona, karim + 4 invoices (15,200 billed, 7,000 paid)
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

    private function loginAsSeededStudent(): User
    {
        $user = User::where('username', 'student')->first();
        Sanctum::actingAs($user);

        return $user;
    }

    // ---------- access ----------

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/fees')->assertStatus(401);
        $this->postJson('/api/fees', $this->invoice)->assertStatus(401);
    }

    public function test_accountant_sees_all_invoices_and_server_totals(): void
    {
        $this->loginAs('accountant');

        $this->getJson('/api/fees')
            ->assertOk()
            ->assertJsonCount(4, 'invoices')
            ->assertJsonPath('totals.billed', 15200)
            ->assertJsonPath('totals.paid', 7000)
            ->assertJsonPath('totals.outstanding', 8200);
    }

    public function test_student_sees_only_own_invoices(): void
    {
        $this->loginAsSeededStudent();

        $response = $this->getJson('/api/fees')->assertOk()->assertJsonCount(2, 'invoices');

        foreach ($response->json('invoices') as $invoice) {
            $this->assertSame('student', $invoice['studentUsername']);
        }
        $response->assertJsonPath('totals.billed', 7500);
    }

    public function test_student_cannot_open_someone_elses_invoice(): void
    {
        $this->loginAsSeededStudent();
        $monas = FeeInvoice::whereHas('student', fn ($q) => $q->where('username', 'mona'))->first();

        $this->getJson("/api/fees/{$monas->id}")->assertStatus(403);
    }

    public function test_student_cannot_create_pay_or_delete(): void
    {
        $this->loginAsSeededStudent();
        $id = FeeInvoice::first()->id;

        $this->postJson('/api/fees', $this->invoice)->assertStatus(403);
        $this->postJson("/api/fees/{$id}/pay")->assertStatus(403);
        $this->deleteJson("/api/fees/{$id}")->assertStatus(403);
        $this->getJson('/api/fees/students')->assertStatus(403);
    }

    // ---------- CRUD ----------

    public function test_accountant_can_create_an_unpaid_invoice(): void
    {
        $this->loginAs('accountant');

        $this->postJson('/api/fees', $this->invoice)
            ->assertStatus(201)
            ->assertJsonPath('invoice.studentName', 'Mona Hassan')
            ->assertJsonPath('invoice.status', 'unpaid')
            ->assertJsonPath('invoice.paidOn', null);

        $this->getJson('/api/fees')->assertJsonPath('totals.billed', 18200);
    }

    public function test_create_validates_the_data(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/fees', [...$this->invoice, 'amount' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson('/api/fees', [...$this->invoice, 'module' => 'Rocket Science'])
            ->assertStatus(422)->assertJsonValidationErrors('module');
        $this->postJson('/api/fees', [...$this->invoice, 'studentUsername' => 'nobody'])
            ->assertStatus(422)->assertJsonValidationErrors('studentUsername');
        $this->postJson('/api/fees', [...$this->invoice, 'studentUsername' => 'admin_tester'])
            ->assertStatus(422)->assertJsonValidationErrors('studentUsername'); // not a student
    }

    public function test_mark_paid_sets_the_date_on_the_server(): void
    {
        $this->loginAs('accountant');
        $unpaid = FeeInvoice::where('status', 'unpaid')->first();

        $this->postJson("/api/fees/{$unpaid->id}/pay")
            ->assertOk()
            ->assertJsonPath('invoice.status', 'paid')
            ->assertJsonPath('invoice.paidOn', now()->toDateString());

        // paying twice is refused
        $this->postJson("/api/fees/{$unpaid->id}/pay")->assertStatus(422);
    }

    public function test_status_filter_gives_the_payment_history(): void
    {
        $this->loginAs('admin');

        $this->getJson('/api/fees?status=paid')->assertOk()->assertJsonCount(2, 'invoices');
        $this->getJson('/api/fees?status=unpaid')->assertOk()->assertJsonCount(2, 'invoices');
    }

    public function test_admin_can_update_and_delete_an_invoice(): void
    {
        $this->loginAs('admin');
        $id = FeeInvoice::first()->id;

        $this->putJson("/api/fees/{$id}", ['amount' => 4800])
            ->assertOk()->assertJsonPath('invoice.amount', 4800);

        $this->deleteJson("/api/fees/{$id}")->assertOk();
        $this->getJson("/api/fees/{$id}")->assertStatus(404);
    }

    public function test_students_list_for_the_form(): void
    {
        $this->loginAs('accountant');

        $this->getJson('/api/fees/students')
            ->assertOk()
            ->assertJsonCount(3, 'students')
            ->assertJsonFragment(['username' => 'mona', 'name' => 'Mona Hassan']);
    }
}
