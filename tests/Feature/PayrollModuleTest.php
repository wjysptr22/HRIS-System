<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Role;
use App\Models\SalaryRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PayrollModuleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    private function employee(): Employee
    {
        return Employee::create([
            'employee_number' => 'EMP900',
            'first_name' => 'Pay',
            'last_name' => 'Roll',
            'email' => 'pay.roll@example.com',
            'employment_type' => 'permanent',
            'employment_status' => 'active',
        ]);
    }

    public function test_salary_rate_crud_pages_render(): void
    {
        $employee = $this->employee();
        $rate = SalaryRate::create([
            'employee_id' => $employee->id,
            'salary_type' => 'monthly',
            'base_salary' => 9000000,
            'overtime_rate' => 50000,
            'effective_from' => now()->subYear()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get('/salary-rates')
            ->assertOk()
            ->assertSee('9.000.000', false);

        $this->get('/salary-rates/create')->assertOk();
        $this->get("/salary-rates/{$rate->id}/edit")->assertOk();

        $this->post('/salary-rates', [
            'employee_id' => $employee->id,
            'salary_type' => 'daily',
            'base_salary' => 300000,
            'overtime_rate' => 0,
            'effective_from' => '2020-01-01',
            'effective_until' => '2020-12-31',
        ])->assertRedirect(route('salary-rates.index'));

        $this->assertDatabaseHas('salary_rates', ['employee_id' => $employee->id, 'salary_type' => 'daily']);
    }

    public function test_salary_rate_overlap_is_rejected(): void
    {
        $employee = $this->employee();
        SalaryRate::create([
            'employee_id' => $employee->id,
            'salary_type' => 'monthly',
            'base_salary' => 9000000,
            'effective_from' => '2025-01-01',
        ]);

        $this->actingAs($this->admin())
            ->post('/salary-rates', [
                'employee_id' => $employee->id,
                'salary_type' => 'monthly',
                'base_salary' => 8000000,
                'effective_from' => '2025-06-01',
            ])
            ->assertSessionHasErrors('effective_from');
    }

    public function test_period_create_generate_approve_and_pay_flow(): void
    {
        $employee = $this->employee();
        SalaryRate::create([
            'employee_id' => $employee->id,
            'salary_type' => 'monthly',
            'base_salary' => 9000000,
            'effective_from' => '2025-01-01',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)->post('/payroll/periods', [
            'period_name' => 'November 2025',
            'start_date' => '2025-11-01',
            'end_date' => '2025-11-30',
        ])->assertRedirect(route('payroll.index'));

        $period = PayrollPeriod::where('period_name', 'November 2025')->first();
        $this->assertNotNull($period);

        $this->post('/payroll/generate', ['period_id' => $period->id])
            ->assertRedirect(route('payroll.index'));

        $payroll = Payroll::where('employee_id', $employee->id)->where('period_id', $period->id)->first();
        $this->assertNotNull($payroll);
        $this->assertSame('draft', $payroll->status);
        $this->assertSame(9000000.0, (float) $payroll->net_salary);

        $this->post("/payroll/{$payroll->id}/approve")->assertRedirect();
        $this->post("/payroll/{$payroll->id}/mark-as-paid")->assertRedirect();
        $this->assertSame('paid', $payroll->fresh()->status);
        $this->assertNotNull($payroll->fresh()->paid_at);
    }

    public function test_paid_payroll_cannot_be_edited(): void
    {
        $employee = $this->employee();
        $period = PayrollPeriod::create([
            'period_name' => 'Paid Period',
            'start_date' => '2025-10-01',
            'end_date' => '2025-10-31',
        ]);
        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'period_id' => $period->id,
            'basic_salary' => 1000000,
            'gross_salary' => 1000000,
            'net_salary' => 1000000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($this->admin())
            ->get("/payroll/{$payroll->id}/edit")
            ->assertRedirect(route('payroll.index'));
    }

    public function test_payslip_pdf_downloads(): void
    {
        $employee = $this->employee();
        $period = PayrollPeriod::create([
            'period_name' => 'Pdf Period',
            'start_date' => '2025-09-01',
            'end_date' => '2025-09-30',
        ]);
        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'period_id' => $period->id,
            'basic_salary' => 5000000,
            'gross_salary' => 5000000,
            'net_salary' => 5000000,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin())->get("/payroll/{$payroll->id}/pdf");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_report_page_renders(): void
    {
        $this->actingAs($this->admin())->get('/payroll/report')->assertOk();
        $this->get('/payroll/slips')->assertOk();
    }
}
