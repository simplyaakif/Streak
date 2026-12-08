<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\PortalServer;
use App\Mcp\Tools\Academics\CreateBatchTool;
use App\Mcp\Tools\Academics\CreateCourseTool;
use App\Mcp\Tools\Academics\CreateLessonTool;
use App\Mcp\Tools\Academics\ListEnrollmentsTool;
use App\Mcp\Tools\Academics\UpdateBatchTool;
use App\Mcp\Tools\Academics\UpdateCourseTool;
use App\Mcp\Tools\Academics\UpdateLessonTool;
use App\Mcp\Tools\Finance\CreateAccountTool;
use App\Mcp\Tools\Finance\CreateRecoveryTool;
use App\Mcp\Tools\Finance\CreateTransferTool;
use App\Mcp\Tools\Finance\ListJournalEntriesTool;
use App\Mcp\Tools\Finance\ListTransfersTool;
use App\Mcp\Tools\Finance\UpdateAccountTool;
use App\Mcp\Tools\Finance\UpdateExpenseTool;
use App\Mcp\Tools\Finance\UpdateIncomeTool;
use App\Mcp\Tools\Finance\UpdateRecoveryTool;
use App\Mcp\Tools\Queries\UpdateQueryTool;
use App\Mcp\Tools\Registrations\ListWhatsappResponsesTool;
use App\Mcp\Tools\Registrations\SaveWhatsappResponseTool;
use App\Mcp\Tools\Staff\ListRolesTool;
use App\Mcp\Tools\Staff\ListUsersTool;
use App\Mcp\Tools\Students\CreateStudentTool;
use App\Mcp\Tools\Students\EnrollStudentTool;
use App\Mcp\Tools\Students\UpdateEnrollmentTool;
use App\Mcp\Tools\Students\UpdateStudentTool;
use App\Models\Account;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Lesson;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\Transfer;
use App\Models\WhatsappResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementToolsTest extends TestCase
{
    use CreatesMcpUsers;
    use RefreshDatabase;

    private function makeBatch(): Batch
    {
        $course = Course::factory()->create(['price' => 30000, 'duration' => '3 Months']);

        return Batch::factory()->create(['course_id' => $course->id, 'title' => 'Python Morning']);
    }

    private function makeEnrollment(?Batch $batch = null, ?Student $student = null): BatchStudent
    {
        $enrollment = new BatchStudent;
        $enrollment->forceFill([
            'batch_id' => ($batch ?? $this->makeBatch())->id,
            'student_id' => ($student ?? Student::factory()->create())->id,
            'session_start_date' => now()->toDateString(),
            'session_end_date' => now()->addMonths(3)->toDateString(),
            'batch_status' => 1,
            'is_special' => 0,
        ])->save();

        return $enrollment;
    }

    public function test_transfer_moves_money_between_active_accounts_and_is_listed(): void
    {
        $cash = Account::factory()->create(['title' => 'Cash', 'amount' => 10000]);
        $bank = Account::factory()->create(['title' => 'Meezan Bank', 'amount' => 0]);
        $user = $this->mcpUser(['finance_access', 'finance_management_access']);

        PortalServer::actingAs($user)
            ->tool(CreateTransferTool::class, ['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'amount' => 4000, 'note' => 'Deposit'])
            ->assertOk();

        $this->assertEquals(6000, $cash->fresh()->current_balance);
        $this->assertEquals(4000, $bank->fresh()->current_balance);
        $this->assertDatabaseHas('transfers', ['created_by' => $user->id, 'amount' => 4000]);

        PortalServer::actingAs($user)->tool(ListTransfersTool::class, ['account_id' => $bank->id])
            ->assertOk()
            ->assertSee('Meezan Bank');

        PortalServer::actingAs($user)->tool(ListJournalEntriesTool::class, ['account_id' => $cash->id])
            ->assertOk()
            ->assertSee('Deposit');
    }

    public function test_transfer_rejects_inactive_or_identical_accounts(): void
    {
        $cash = Account::factory()->create();
        $closed = Account::factory()->create(['is_active' => false]);
        $user = $this->mcpUser(['finance_management_access']);

        PortalServer::actingAs($user)
            ->tool(CreateTransferTool::class, ['from_account_id' => $cash->id, 'to_account_id' => $closed->id, 'amount' => 100])
            ->assertHasErrors();

        PortalServer::actingAs($user)
            ->tool(CreateTransferTool::class, ['from_account_id' => $cash->id, 'to_account_id' => $cash->id, 'amount' => 100])
            ->assertHasErrors();

        $this->assertSame(0, Transfer::query()->count());
    }

    public function test_accounts_are_created_and_updated_without_touching_the_opening_balance(): void
    {
        $employee = Employee::factory()->create();
        $user = $this->mcpUser(['finance_management_access']);

        PortalServer::actingAs($user)
            ->tool(CreateAccountTool::class, [
                'title' => 'JazzCash',
                'type' => 'wallet',
                'account_number' => '03001234567',
                'opening_balance' => 2500,
                'overseen_by_employee_id' => $employee->id,
            ])
            ->assertOk();

        $account = Account::query()->where('title', 'JazzCash')->firstOrFail();

        PortalServer::actingAs($user)
            ->tool(UpdateAccountTool::class, ['account_id' => $account->id, 'is_active' => false, 'opening_balance' => 99999])
            ->assertOk();

        $account->refresh();
        $this->assertFalse((bool) $account->is_active);
        $this->assertEquals(2500, $account->current_balance);
    }

    public function test_marking_an_unpaid_expense_as_paid_requires_an_account_and_posts_to_the_ledger(): void
    {
        $account = Account::factory()->create(['amount' => 10000]);
        $expense = Expense::query()->create(['type' => 2, 'amount' => 1500, 'is_paid' => false, 'due_date' => now()->addWeek()]);
        $user = $this->mcpUser(['expense_edit']);

        PortalServer::actingAs($user)
            ->tool(UpdateExpenseTool::class, ['expense_id' => $expense->id, 'is_paid' => true])
            ->assertHasErrors(['A paid expense needs both account_id and paid_on.']);

        $this->assertFalse($expense->fresh()->is_paid);

        PortalServer::actingAs($user)
            ->tool(UpdateExpenseTool::class, ['expense_id' => $expense->id, 'is_paid' => true, 'account_id' => $account->id, 'paid_on' => now()->toDateString()])
            ->assertOk();

        $this->assertTrue($expense->fresh()->is_paid);
        $this->assertEquals(8500, $account->fresh()->current_balance);
    }

    public function test_changing_income_amount_updates_the_ledger(): void
    {
        $account = Account::factory()->create(['amount' => 0]);
        $income = Income::factory()->create(['amount' => 700, 'account_id' => $account->id]);

        PortalServer::actingAs($this->mcpUser(['income_edit']))
            ->tool(UpdateIncomeTool::class, ['income_id' => $income->id, 'amount' => 900])
            ->assertOk();

        $this->assertEquals(900, $account->fresh()->current_balance);
    }

    public function test_installments_are_added_with_the_next_number_and_can_be_edited(): void
    {
        $enrollment = $this->makeEnrollment();
        $user = $this->mcpUser(['recovery_edit']);

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $enrollment->id, 'amount' => 10000, 'due_date' => now()->toDateString()])
            ->assertOk()
            ->assertSee('"installment_number":1');

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $enrollment->id, 'amount' => 5000, 'due_date' => now()->addMonth()->toDateString()])
            ->assertOk()
            ->assertSee('"installment_number":2');

        $recovery = Recovery::query()->where('amount', 5000)->firstOrFail();
        $this->assertSame($enrollment->batch->course_id, $recovery->course_id);
        $this->assertFalse((bool) $recovery->is_paid);

        PortalServer::actingAs($user)
            ->tool(UpdateRecoveryTool::class, ['recovery_id' => $recovery->id, 'amount' => 6000, 'due_date' => now()->addMonths(2)->toDateString()])
            ->assertOk();

        $this->assertEquals(6000, $recovery->fresh()->amount);
        $this->assertSame(2, $recovery->fresh()->meta['installment_number']);
    }

    public function test_courses_and_batches_are_created_and_updated(): void
    {
        $user = $this->mcpUser(['course_create', 'course_edit', 'batch_create', 'batch_edit']);

        PortalServer::actingAs($user)
            ->tool(CreateCourseTool::class, ['title' => 'Data Science', 'price' => 45000, 'duration' => '4 Months'])
            ->assertOk();

        $course = Course::query()->where('title', 'Data Science')->firstOrFail();
        $this->assertEquals(45000, $course->price);

        PortalServer::actingAs($user)
            ->tool(UpdateCourseTool::class, ['course_id' => $course->id, 'price' => 50000])
            ->assertOk();

        $this->assertEquals(50000, $course->fresh()->price);
        $this->assertSame('4 Months', $course->fresh()->duration);

        PortalServer::actingAs($user)
            ->tool(CreateBatchTool::class, ['title' => 'DS Evening', 'course_id' => $course->id, 'class_time' => '17:00', 'seat_limit' => 20])
            ->assertOk();

        $batch = Batch::query()->where('title', 'DS Evening')->firstOrFail();
        $this->assertSame('17:00', $batch->time);

        PortalServer::actingAs($user)
            ->tool(UpdateBatchTool::class, ['batch_id' => $batch->id, 'class_time' => '18:00', 'is_individual' => true])
            ->assertOk();

        $this->assertSame('18:00', $batch->fresh()->time);
        $this->assertTrue((bool) $batch->fresh()->is_sale_skip);
        $this->assertSame(20, $batch->fresh()->limit);
    }

    public function test_lessons_default_to_the_caller_and_today(): void
    {
        $batch = $this->makeBatch();
        $user = $this->mcpUser(['lesson_create', 'lesson_edit']);

        PortalServer::actingAs($user)
            ->tool(CreateLessonTool::class, ['batch_id' => $batch->id, 'title' => 'Loops', 'short_description' => 'For and while', 'long_description' => 'Covered for and while loops.'])
            ->assertOk();

        $lesson = Lesson::query()->firstOrFail();
        $this->assertSame($user->id, $lesson->user_id);
        $this->assertSame(today()->toDateString(), (string) $lesson->date);

        PortalServer::actingAs($user)
            ->tool(UpdateLessonTool::class, ['lesson_id' => $lesson->id, 'title' => 'Loops and ranges'])
            ->assertOk();

        $this->assertSame('Loops and ranges', $lesson->fresh()->title);
        $this->assertSame('For and while', $lesson->fresh()->short_description);
    }

    public function test_student_is_created_enrolled_and_admission_status_changed(): void
    {
        $batch = $this->makeBatch();
        $user = $this->mcpUser(['student_create', 'student_edit', 'batch_access']);

        PortalServer::actingAs($user)
            ->tool(CreateStudentTool::class, ['name' => 'Ayesha Malik', 'mobile' => '03001112223', 'gender' => 'female'])
            ->assertOk();

        $student = Student::query()->where('name', 'Ayesha Malik')->firstOrFail();

        PortalServer::actingAs($user)
            ->tool(UpdateStudentTool::class, ['student_id' => $student->id, 'father_name' => 'Tariq Malik'])
            ->assertOk();

        $this->assertSame('Tariq Malik', $student->fresh()->father_name);
        $this->assertSame('03001112223', $student->fresh()->mobile);

        $enroll = ['student_id' => $student->id, 'batch_id' => $batch->id, 'session_start_date' => now()->toDateString(), 'session_end_date' => now()->addMonths(3)->toDateString()];

        PortalServer::actingAs($user)->tool(EnrollStudentTool::class, $enroll)->assertOk();
        PortalServer::actingAs($user)->tool(EnrollStudentTool::class, $enroll)
            ->assertHasErrors(['This student already has an active admission in that batch.']);

        $enrollment = BatchStudent::query()->where('student_id', $student->id)->sole();
        $this->assertSame(1, (int) $enrollment->batch_status);

        PortalServer::actingAs($user)
            ->tool(UpdateEnrollmentTool::class, ['admission_id' => $enrollment->id, 'status' => 'Frozen', 'status_comments' => 'Travelling'])
            ->assertOk();

        $this->assertSame(3, (int) $enrollment->fresh()->batch_status);
        $this->assertSame('Travelling', $enrollment->fresh()->status_comments);

        PortalServer::actingAs($user)
            ->tool(UpdateEnrollmentTool::class, ['admission_id' => $enrollment->id, 'session_end_date' => now()->subYear()->toDateString()])
            ->assertHasErrors();

        PortalServer::actingAs($user)
            ->tool(ListEnrollmentsTool::class, ['status' => 'Frozen'])
            ->assertOk()
            ->assertSee('Ayesha Malik');
    }

    public function test_query_details_and_courses_are_updated(): void
    {
        $user = $this->mcpUser(['query_edit']);
        $query = Query::factory()->create(['name' => 'Bilal Ahmed', 'staff_user_id' => $user->id]);
        $courses = Course::factory()->count(2)->create(['price' => 1000, 'duration' => '1 Month']);
        $query->courses()->attach($courses[0]);

        PortalServer::actingAs($user)
            ->tool(UpdateQueryTool::class, ['query_id' => $query->id, 'email' => 'bilal@example.com', 'course_ids' => [$courses[1]->id]])
            ->assertOk();

        $this->assertSame('bilal@example.com', $query->fresh()->email);
        $this->assertSame('Bilal Ahmed', $query->fresh()->name);
        $this->assertSame([$courses[1]->id], $query->courses()->pluck('courses.id')->all());
    }

    public function test_update_tools_require_at_least_one_change(): void
    {
        $account = Account::factory()->create();

        PortalServer::actingAs($this->mcpUser(['finance_management_access']))
            ->tool(UpdateAccountTool::class, ['account_id' => $account->id])
            ->assertHasErrors(['Pass at least one field to change.']);
    }

    public function test_whatsapp_text_responses_are_created_and_edited_but_media_ones_are_protected(): void
    {
        $course = Course::factory()->create(['price' => 1000, 'duration' => '1 Month', 'title' => 'React JS']);
        $user = $this->mcpUser(['course_access', 'course_edit']);

        PortalServer::actingAs($user)
            ->tool(SaveWhatsappResponseTool::class, ['type' => 'Registration Reply', 'messages' => ['Hi!', 'We will call you.'], 'course_ids' => [$course->id]])
            ->assertOk();

        $response = WhatsappResponse::query()->firstOrFail();
        $this->assertSame('text', $response->content[0]['type']);
        $this->assertSame('We will call you.', $response->content[1]['data']['message']);
        $this->assertSame([$course->id], $response->courses()->pluck('courses.id')->all());

        PortalServer::actingAs($user)->tool(ListWhatsappResponsesTool::class)
            ->assertOk()
            ->assertSee('React JS');

        $withMedia = WhatsappResponse::query()->create(['type' => 'Brochure', 'content' => [['type' => 'media', 'data' => ['caption' => 'Brochure']]]]);

        PortalServer::actingAs($user)
            ->tool(SaveWhatsappResponseTool::class, ['response_id' => $withMedia->id, 'messages' => ['Replaced']])
            ->assertHasErrors();

        $this->assertSame('media', $withMedia->fresh()->content[0]['type']);
    }

    public function test_users_and_roles_are_listed_without_sensitive_fields(): void
    {
        $user = $this->mcpUser(['user_access', 'role_access']);

        PortalServer::actingAs($user)->tool(ListUsersTool::class)
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee('password');

        PortalServer::actingAs($user)->tool(ListRolesTool::class)
            ->assertOk()
            ->assertSee('role_access');
    }

    public function test_installment_tools_follow_the_course_fee_rules(): void
    {
        $user = $this->mcpUser(['recovery_edit']);

        $singlePayment = $this->makeEnrollment(Batch::factory()->create([
            'course_id' => Course::factory()->withoutInstallments()->create(['price' => 20000])->id,
        ]));

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $singlePayment->id, 'amount' => 20000, 'due_date' => now()->toDateString()])
            ->assertOk();

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $singlePayment->id, 'amount' => 1000, 'due_date' => now()->toDateString()])
            ->assertHasErrors(['does not allow installments']);

        $fixedFee = $this->makeEnrollment(Batch::factory()->create([
            'course_id' => Course::factory()->withoutDiscount()->create(['price' => 20000])->id,
        ]));

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $fixedFee->id, 'amount' => 25000, 'due_date' => now()->toDateString()])
            ->assertHasErrors(['does not allow a discount']);

        PortalServer::actingAs($user)
            ->tool(CreateRecoveryTool::class, ['admission_id' => $fixedFee->id, 'amount' => 20000, 'due_date' => now()->toDateString()])
            ->assertOk();

        $recovery = Recovery::query()->where('batch_student_id', $fixedFee->id)->firstOrFail();

        PortalServer::actingAs($user)
            ->tool(UpdateRecoveryTool::class, ['recovery_id' => $recovery->id, 'amount' => 15000])
            ->assertHasErrors(['does not allow a discount']);

        $this->assertEquals(20000, $recovery->fresh()->amount);
        $this->assertSame(1, Recovery::query()->where('batch_student_id', $singlePayment->id)->count());
    }

    public function test_course_fee_rules_can_be_set_through_the_course_tools(): void
    {
        $user = $this->mcpUser(['course_create', 'course_edit']);

        PortalServer::actingAs($user)
            ->tool(CreateCourseTool::class, ['title' => 'IELTS', 'price' => 25000, 'duration' => '2 Months', 'allow_discount' => false])
            ->assertOk()
            ->assertSee('"allow_discount":false');

        $course = Course::query()->where('title', 'IELTS')->firstOrFail();
        $this->assertTrue($course->allowsInstallments());
        $this->assertFalse($course->allowsDiscount());

        PortalServer::actingAs($user)
            ->tool(UpdateCourseTool::class, ['course_id' => $course->id, 'allow_installments' => false])
            ->assertOk();

        $this->assertFalse($course->fresh()->allowsInstallments());
    }
}
