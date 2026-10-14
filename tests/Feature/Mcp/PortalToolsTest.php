<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\PortalServer;
use App\Mcp\Tools\Dashboard\GetDashboardSummaryTool;
use App\Mcp\Tools\Finance\CreateExpenseTool;
use App\Mcp\Tools\Finance\CreateIncomeTool;
use App\Mcp\Tools\Finance\GetFinancialReportTool;
use App\Mcp\Tools\Finance\ListAccountsTool;
use App\Mcp\Tools\Finance\ListRecoveriesTool;
use App\Mcp\Tools\Finance\RecordRecoveryPaymentTool;
use App\Mcp\Tools\Queries\AddQueryFollowUpTool;
use App\Mcp\Tools\Queries\CreateQueryTool;
use App\Mcp\Tools\Queries\GetQueryTool;
use App\Mcp\Tools\Queries\ListQueryFollowUpsTool;
use App\Mcp\Tools\Queries\SearchQueriesTool;
use App\Mcp\Tools\Registrations\ListOnlineRegistrationsTool;
use App\Mcp\Tools\Registrations\UpdateOnlineRegistrationStatusTool;
use App\Mcp\Tools\Students\GetStudentTool;
use App\Mcp\Tools\Students\SearchStudentsTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\Account;
use App\Models\Batch;
use App\Models\Campus;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Expense;
use App\Models\OnlineRegistration;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\Timeline;
use App\Notifications\NewQueryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use ReflectionClass;
use Tests\TestCase;

class PortalToolsTest extends TestCase
{
    use CreatesMcpUsers;
    use RefreshDatabase;

    private function seedTimelines(): void
    {
        foreach ([1 => '1. Entry as New Query', 4 => '4. Follow Up', 5 => '7. Admission', 6 => '0. Rejected'] as $id => $title) {
            Timeline::query()->create(['id' => $id, 'title' => $title]);
        }
    }

    private function makeCourse(array $attributes = []): Course
    {
        return Course::factory()->create(['price' => 30000, 'duration' => '3 Months', ...$attributes]);
    }

    private function makeRecovery(array $attributes = []): Recovery
    {
        $course = $this->makeCourse();
        $batch = Batch::factory()->create(['course_id' => $course->id, 'title' => 'Python Morning']);
        $student = Student::factory()->create(['name' => 'Ali Khan']);

        $admission = new BatchStudent();
        $admission->batch_id = $batch->id;
        $admission->student_id = $student->id;
        $admission->session_start_date = now();
        $admission->session_end_date = now()->addMonths(3);
        $admission->batch_status = 1;
        $admission->is_special = false;
        $admission->save();

        return Recovery::query()->create([
            'batch_student_id' => $admission->id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 5000,
            'due_date' => now()->subDays(10)->toDateString(),
            'is_paid' => false,
            'meta' => ['installment_number' => 2],
            ...$attributes,
        ]);
    }

    public function test_who_am_i_returns_the_connected_user(): void
    {
        $user = $this->mcpUser();

        PortalServer::actingAs($user)->tool(WhoAmITool::class)
            ->assertOk()
            ->assertSee($user->email);
    }

    public function test_tools_without_the_required_permission_are_hidden(): void
    {
        PortalServer::actingAs($this->mcpUser(['query_access']))
            ->tool(ListAccountsTool::class)
            ->assertHasErrors();
    }

    public function test_dashboard_summary_reports_todays_numbers(): void
    {
        $this->makeRecovery(['is_paid' => true, 'paid_on' => now()->toDateString(), 'meta' => ['installment_number' => 1]]);

        PortalServer::actingAs($this->mcpUser(['dashboard_access']))
            ->tool(GetDashboardSummaryTool::class)
            ->assertOk()
            ->assertSee('"admission_fees":5000');
    }

    public function test_search_queries_matches_by_mobile(): void
    {
        $this->seedTimelines();
        $user = $this->mcpUser(['query_access']);
        Query::factory()->create(['name' => 'Sara Ahmed', 'mobile' => '03001234567', 'staff_user_id' => $user->id, 'created_at' => now()]);
        Query::factory()->create(['name' => 'Other Person', 'mobile' => '03119999999', 'staff_user_id' => $user->id, 'created_at' => now()]);

        PortalServer::actingAs($user)
            ->tool(SearchQueriesTool::class, ['search' => '0300123'])
            ->assertOk()
            ->assertSee('Sara Ahmed')
            ->assertDontSee('Other Person');
    }

    public function test_create_query_records_the_lead_course_and_first_timeline_without_messaging_them(): void
    {
        Notification::fake();
        $this->seedTimelines();
        $course = $this->makeCourse(['title' => 'Web Development']);
        $user = $this->mcpUser(['query_create']);

        PortalServer::actingAs($user)
            ->tool(CreateQueryTool::class, [
                'name' => 'Bilal Raza',
                'mobile' => '03215550000',
                'course_id' => $course->id,
                'follow_up_at' => now()->addDay()->format('Y-m-d H:i'),
            ])
            ->assertOk()
            ->assertSee('Web Development');

        $query = Query::query()->where('name', 'Bilal Raza')->firstOrFail();
        $this->assertSame($user->id, (int) $query->staff_user_id);
        $this->assertSame([$course->id], $query->courses()->pluck('courses.id')->all());
        $this->assertSame(1, $query->timelines()->count());
        Notification::assertNothingSent();
    }

    public function test_create_query_sends_welcome_message_only_when_requested(): void
    {
        Notification::fake();
        $this->seedTimelines();
        $course = $this->makeCourse();

        PortalServer::actingAs($this->mcpUser(['query_create']))
            ->tool(CreateQueryTool::class, [
                'name' => 'Hina Malik',
                'mobile' => '03215550001',
                'course_id' => $course->id,
                'send_welcome_message' => true,
            ])
            ->assertOk();

        Notification::assertSentTo(Query::query()->where('name', 'Hina Malik')->first(), NewQueryNotification::class);
    }

    public function test_create_query_validates_input(): void
    {
        PortalServer::actingAs($this->mcpUser(['query_create']))
            ->tool(CreateQueryTool::class, ['name' => 'Al', 'course_id' => 999])
            ->assertHasErrors();

        $this->assertSame(0, Query::query()->count());
    }

    public function test_follow_up_is_added_and_closing_status_removes_it_from_follow_ups(): void
    {
        $this->seedTimelines();
        $user = $this->mcpUser(['query_edit', 'query_follow', 'query_show']);
        $query = Query::factory()->create(['staff_user_id' => $user->id, 'created_at' => now(), 'name' => 'Usman Tariq']);
        $query->timelines()->attach(1, ['remarks' => 'New lead', 'fw_date_time' => now()->subDay(), 'user_id' => $user->id, 'created_at' => now()->subDays(2)]);

        PortalServer::actingAs($user)
            ->tool(ListQueryFollowUpsTool::class, ['bucket' => 'overdue'])
            ->assertOk()
            ->assertSee('Usman Tariq');

        PortalServer::actingAs($user)
            ->tool(AddQueryFollowUpTool::class, ['query_id' => $query->id, 'timeline_id' => 5, 'remarks' => 'Paid admission fee'])
            ->assertOk();

        PortalServer::actingAs($user)
            ->tool(ListQueryFollowUpsTool::class)
            ->assertOk()
            ->assertDontSee('Usman Tariq');

        PortalServer::actingAs($user)
            ->tool(GetQueryTool::class, ['query_id' => $query->id])
            ->assertOk()
            ->assertSee('Paid admission fee')
            ->assertSee('"is_closed":true');
    }

    public function test_get_query_reports_missing_records(): void
    {
        PortalServer::actingAs($this->mcpUser(['query_show']))
            ->tool(GetQueryTool::class, ['query_id' => 12345])
            ->assertHasErrors(['Query not found.']);
    }

    public function test_student_search_and_profile_include_admissions_and_fees(): void
    {
        $recovery = $this->makeRecovery();
        $user = $this->mcpUser(['student_access', 'student_show']);

        PortalServer::actingAs($user)
            ->tool(SearchStudentsTool::class, ['search' => 'Ali Kh'])
            ->assertOk()
            ->assertSee('Python Morning');

        PortalServer::actingAs($user)
            ->tool(GetStudentTool::class, ['student_id' => $recovery->student_id])
            ->assertOk()
            ->assertSee('"total_overdue":5000');
    }

    public function test_list_recoveries_returns_overdue_installments_with_totals(): void
    {
        $this->makeRecovery();

        PortalServer::actingAs($this->mcpUser(['recovery_access']))
            ->tool(ListRecoveriesTool::class, ['state' => 'overdue'])
            ->assertOk()
            ->assertSee('"matching_total_amount":5000')
            ->assertSee('Ali Khan');
    }

    public function test_recording_a_recovery_payment_marks_it_paid_and_posts_to_the_ledger(): void
    {
        $recovery = $this->makeRecovery();
        $account = Account::factory()->create(['amount' => 0]);
        $user = $this->mcpUser(['recovery_edit']);

        PortalServer::actingAs($user)
            ->tool(RecordRecoveryPaymentTool::class, [
                'recovery_id' => $recovery->id,
                'account_id' => $account->id,
                'paid_on' => now()->toDateString(),
                'slip_number' => 'TRX-1',
            ])
            ->assertOk();

        $this->assertTrue((bool) $recovery->fresh()->is_paid);
        $this->assertEquals(5000, $account->fresh()->current_balance);

        PortalServer::actingAs($user)
            ->tool(RecordRecoveryPaymentTool::class, [
                'recovery_id' => $recovery->id,
                'account_id' => $account->id,
                'paid_on' => now()->toDateString(),
            ])
            ->assertHasErrors(['This installment is already marked as paid.']);

        $this->assertEquals(5000, $account->fresh()->current_balance);
    }

    public function test_recording_a_payment_rejects_future_dates(): void
    {
        $recovery = $this->makeRecovery();
        $account = Account::factory()->create();

        PortalServer::actingAs($this->mcpUser(['recovery_edit']))
            ->tool(RecordRecoveryPaymentTool::class, [
                'recovery_id' => $recovery->id,
                'account_id' => $account->id,
                'paid_on' => now()->addWeek()->toDateString(),
            ])
            ->assertHasErrors();

        $this->assertFalse((bool) $recovery->fresh()->is_paid);
    }

    public function test_paid_expense_requires_account_and_posts_to_the_ledger(): void
    {
        $account = Account::factory()->create(['amount' => 10000]);
        $user = $this->mcpUser(['expense_create']);

        PortalServer::actingAs($user)
            ->tool(CreateExpenseTool::class, ['type' => '2', 'amount' => 1500, 'is_paid' => true])
            ->assertHasErrors();

        PortalServer::actingAs($user)
            ->tool(CreateExpenseTool::class, [
                'type' => '2',
                'amount' => 1500,
                'is_paid' => true,
                'account_id' => $account->id,
                'paid_on' => now()->toDateString(),
            ])
            ->assertOk();

        $this->assertSame(1, Expense::query()->count());
        $this->assertEquals(8500, $account->fresh()->current_balance);
    }

    public function test_income_is_recorded_against_the_caller(): void
    {
        $account = Account::factory()->create(['amount' => 0]);
        $user = $this->mcpUser(['income_create']);

        PortalServer::actingAs($user)
            ->tool(CreateIncomeTool::class, [
                'type' => '1',
                'amount' => 700,
                'paid_by' => 'Walk-in candidate',
                'paid_on' => now()->toDateString(),
                'account_id' => $account->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('incomes', ['amount' => 700, 'user_id' => $user->id]);
        $this->assertEquals(700, $account->fresh()->current_balance);
    }

    public function test_financial_reports_run(): void
    {
        $user = $this->mcpUser(['finance_access']);
        Account::factory()->create(['title' => 'Meezan Bank', 'amount' => 2500]);

        foreach (['profit_and_loss', 'balance_sheet', 'cash_flow', 'aging', 'collections'] as $report) {
            PortalServer::actingAs($user)
                ->tool(GetFinancialReportTool::class, ['report' => $report])
                ->assertOk()
                ->assertSee($report);
        }

        PortalServer::actingAs($user)
            ->tool(GetFinancialReportTool::class, ['report' => 'balance_sheet'])
            ->assertSee('Meezan Bank');
    }

    public function test_registration_status_update_keeps_history_and_filters_by_latest_status(): void
    {
        $registration = OnlineRegistration::query()->create(['name' => 'Zainab Noor', 'father_name' => 'Noor Ahmed', 'pakistan_mobile' => '03001112222', 'whatsapp_mobile' => '03001112222', 'email' => 'zainab@example.com', 'pak_cnic' => '3740512345671', 'campus_id' => Campus::query()->create(['name' => 'G-10 Campus', 'address' => 'Islamabad'])->id, 'mode_of_learning' => 'Online']);
        $user = $this->mcpUser(['online_registration_access']);

        PortalServer::actingAs($user)
            ->tool(UpdateOnlineRegistrationStatusTool::class, ['registration_id' => $registration->id, 'status' => 'Contacted'])
            ->assertOk();

        PortalServer::actingAs($user)
            ->tool(UpdateOnlineRegistrationStatusTool::class, ['registration_id' => $registration->id, 'status' => 'Enrolled', 'message' => 'Joined batch'])
            ->assertOk();

        $this->assertCount(2, $registration->fresh()->status);
        $this->assertSame('Enrolled', $registration->fresh()->latestStatus()['status']);

        PortalServer::actingAs($user)
            ->tool(ListOnlineRegistrationsTool::class, ['status' => 'Enrolled'])
            ->assertOk()
            ->assertSee('Zainab Noor');

        PortalServer::actingAs($user)
            ->tool(ListOnlineRegistrationsTool::class, ['status' => 'Pending'])
            ->assertOk()
            ->assertDontSee('Zainab Noor');
    }

    public function test_every_read_tool_runs_with_default_arguments(): void
    {
        $this->seedTimelines();
        $this->makeRecovery();
        $user = $this->mcpUser(collect(PortalServer::TOOLS)->map(fn (string $class): string => app($class)->permission())->filter()->unique()->all());

        $readTools = collect(PortalServer::TOOLS)
            ->filter(fn (string $class): bool => (new ReflectionClass($class))->getAttributes(IsReadOnly::class) !== [])
            ->reject(fn (string $class): bool => in_array($class, [GetQueryTool::class, GetStudentTool::class, GetFinancialReportTool::class], true));

        $this->assertGreaterThan(15, $readTools->count());

        foreach ($readTools as $tool) {
            PortalServer::actingAs($user)->tool($tool)->assertOk();
        }
    }
}
