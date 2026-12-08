<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Filament\Course\CourseCreate as AdminCourseCreate;
use App\Livewire\Admin\Filament\Course\CourseIndex;
use App\Livewire\Admin\Filament\Student\Batch\BatchIndex;
use App\Livewire\Admin\Filament\Student\StudentEdit;
use App\Livewire\Admin\Finance\RecoveryTable;
use App\Livewire\Course\Create as CourseCreate;
use App\Livewire\Course\Edit as CourseEdit;
use App\Livewire\Student\Create as StudentCreate;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\User;
use App\Support\Admissions\CourseFeePolicy;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CourseFeeRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
        Repeater::fake();

        $this->actingAs(User::factory()->create(['is_super' => true]));
    }

    private function makeBatch(Course $course): Batch
    {
        return Batch::factory()->create(['course_id' => $course->id]);
    }

    private function makeEnrollment(Batch $batch): BatchStudent
    {
        $enrollment = new BatchStudent;
        $enrollment->forceFill([
            'batch_id' => $batch->id,
            'student_id' => Student::factory()->create()->id,
            'session_start_date' => now()->toDateString(),
            'session_end_date' => now()->addMonths(3)->toDateString(),
            'batch_status' => 1,
            'is_special' => 0,
        ])->save();

        return $enrollment;
    }

    private function makeRecovery(BatchStudent $enrollment, int $amount, bool $isPaid = false): Recovery
    {
        return Recovery::create([
            'batch_student_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id,
            'student_id' => $enrollment->student_id,
            'course_id' => $enrollment->batch->course_id,
            'amount' => $amount,
            'due_date' => now()->toDateString(),
            'is_paid' => $isPaid,
        ]);
    }

    private function admissionForm(Batch $batch)
    {
        return Livewire::test(StudentCreate::class, ['student' => new Student])
            ->set('student.name', 'Ali Khan')
            ->set('student.mobile', '03001234567')
            ->set('student.email', 'ali@example.com')
            ->set('notifications.account', false)
            ->set('selectBoxBatchId', $batch->id)
            ->call('addBatch');
    }

    public function test_new_courses_allow_installments_and_discount_by_default(): void
    {
        $course = Course::factory()->create();

        $this->assertTrue($course->fresh()->allowsInstallments());
        $this->assertTrue($course->fresh()->allowsDiscount());
    }

    public function test_policy_reports_installment_and_discount_violations(): void
    {
        $course = Course::factory()->withoutInstallments()->withoutDiscount()->create(['price' => 10000]);

        $this->assertSame([], CourseFeePolicy::violations($course, [10000], 10000));
        $this->assertCount(1, CourseFeePolicy::violations($course, [5000, 5000], 10000));
        $this->assertCount(1, CourseFeePolicy::violations($course, [9000], 10000));
        $this->assertCount(1, CourseFeePolicy::violations($course, [10000], 10000, 1));
        $this->assertSame([], CourseFeePolicy::violations(Course::factory()->create(), [1, 2, 3], 99999, 4));
    }

    public function test_fee_rules_can_be_set_when_creating_and_editing_a_course(): void
    {
        Livewire::test(CourseCreate::class, ['course' => new Course])
            ->set('course.title', 'IELTS')
            ->set('course.price', 25000)
            ->set('course.duration', '2 Months')
            ->set('course.allow_installments', false)
            ->set('course.allow_discount', false)
            ->call('submit')
            ->assertHasNoErrors();

        $course = Course::query()->where('title', 'IELTS')->firstOrFail();
        $this->assertFalse($course->allowsInstallments());
        $this->assertFalse($course->allowsDiscount());

        Livewire::test(CourseEdit::class, ['course' => $course])
            ->set('course.allow_installments', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertTrue($course->fresh()->allowsInstallments());
        $this->assertFalse($course->fresh()->allowsDiscount());
    }

    public function test_admission_for_course_without_installments_cannot_add_a_second_installment(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutInstallments()->create(['price' => 20000]));

        $component = $this->admissionForm($batch)
            ->call('addInstallment', 0)
            ->assertHasErrors('selectedBatches.0.installments');

        $this->assertCount(1, $component->get('selectedBatches')[0]['installments']);
    }

    public function test_admission_for_course_without_installments_keeps_the_single_installment_equal_to_the_fee(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutInstallments()->create(['price' => 20000]));

        $component = $this->admissionForm($batch)->set('selectedBatches.0.total_fee', 18000);

        $this->assertEquals(18000, $component->get('selectedBatches')[0]['installments'][0]['installment_amount']);
    }

    public function test_admission_for_course_without_discount_resets_an_edited_fee(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutDiscount()->create(['price' => 20000]));

        $component = $this->admissionForm($batch)->set('selectedBatches.0.total_fee', 15000);

        $this->assertEquals(20000, $component->get('selectedBatches')[0]['total_fee']);
    }

    public function test_admission_for_course_without_discount_is_rejected_when_installments_are_discounted(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutDiscount()->create(['price' => 20000]));

        $this->admissionForm($batch)
            ->call('addInstallment', 0)
            ->set('selectedBatches.0.installments.0.installment_amount', 10000)
            ->set('selectedBatches.0.installments.1.installment_amount', 5000)
            ->call('submit')
            ->assertHasErrors('selectedBatches.0.installments');

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('recoveries', 0);
    }

    public function test_admission_for_course_without_discount_is_saved_when_installments_add_up_to_the_fee(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutDiscount()->create(['price' => 20000]));

        $this->admissionForm($batch)
            ->call('addInstallment', 0)
            ->set('selectedBatches.0.installments.0.installment_amount', 12000)
            ->set('selectedBatches.0.installments.1.installment_amount', 8000)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('recoveries', 2);
        $this->assertEquals(20000, Recovery::query()->withoutGlobalScopes()->sum('amount'));
    }

    public function test_admission_for_course_with_both_rules_open_still_allows_discounted_installments(): void
    {
        $batch = $this->makeBatch(Course::factory()->create(['price' => 20000]));

        $this->admissionForm($batch)
            ->set('selectedBatches.0.total_fee', 15000)
            ->call('addInstallment', 0)
            ->set('selectedBatches.0.installments.0.installment_amount', 10000)
            ->set('selectedBatches.0.installments.1.installment_amount', 5000)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('recoveries', 2);
    }

    public function test_adding_a_batch_to_a_student_follows_the_course_rules(): void
    {
        $batch = $this->makeBatch(Course::factory()->withoutDiscount()->create(['price' => 20000]));
        $student = Student::factory()->create();

        Livewire::test(StudentEdit::class, ['student_id' => $student->id])
            ->callAction(TestAction::make('add_batch')->table($student), [
                'batch_id' => $batch->id,
                'session_start_date' => now()->toDateString(),
                'session_end_date' => now()->addMonths(3)->toDateString(),
                'recoveries' => [['amount' => 15000, 'due_date' => now()->toDateString()]],
            ]);

        $this->assertDatabaseCount('batch_student', 0);

        Livewire::test(StudentEdit::class, ['student_id' => $student->id])
            ->callAction(TestAction::make('add_batch')->table($student), [
                'batch_id' => $batch->id,
                'session_start_date' => now()->toDateString(),
                'session_end_date' => now()->addMonths(3)->toDateString(),
                'recoveries' => [['amount' => 20000, 'due_date' => now()->toDateString()]],
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('batch_student', 1);
        $this->assertDatabaseHas('recoveries', ['student_id' => $student->id, 'amount' => 20000]);
    }

    public function test_regenerating_recoveries_cannot_split_a_course_without_installments(): void
    {
        $enrollment = $this->makeEnrollment($this->makeBatch(Course::factory()->withoutInstallments()->create(['price' => 20000])));
        $this->makeRecovery($enrollment, 20000);

        Livewire::test(BatchIndex::class, ['student_id' => $enrollment->student_id])
            ->callAction(TestAction::make('edit_recoveries')->table($enrollment), [
                'recoveries' => [
                    ['amount' => 10000, 'due_date' => now()->toDateString()],
                    ['amount' => 10000, 'due_date' => now()->addMonth()->toDateString()],
                ],
            ]);

        $this->assertEquals(1, Recovery::query()->withoutGlobalScopes()->where('batch_student_id', $enrollment->id)->count());
    }

    public function test_regenerating_recoveries_cannot_reduce_the_fee_of_a_course_without_discount(): void
    {
        $enrollment = $this->makeEnrollment($this->makeBatch(Course::factory()->withoutDiscount()->create(['price' => 20000])));
        $this->makeRecovery($enrollment, 5000, isPaid: true);
        $this->makeRecovery($enrollment, 15000);

        Livewire::test(BatchIndex::class, ['student_id' => $enrollment->student_id])
            ->callAction(TestAction::make('edit_recoveries')->table($enrollment), [
                'recoveries' => [
                    ['amount' => 5000, 'due_date' => now()->toDateString()],
                    ['amount' => 5000, 'due_date' => now()->addMonth()->toDateString()],
                ],
            ]);

        $this->assertEquals(15000, Recovery::query()->withoutGlobalScopes()->where('batch_student_id', $enrollment->id)->where('is_paid', 0)->sum('amount'));

        Livewire::test(BatchIndex::class, ['student_id' => $enrollment->student_id])
            ->callAction(TestAction::make('edit_recoveries')->table($enrollment), [
                'recoveries' => [
                    ['amount' => 7500, 'due_date' => now()->toDateString()],
                    ['amount' => 7500, 'due_date' => now()->addMonth()->toDateString()],
                ],
            ])
            ->assertHasNoFormErrors();

        $this->assertEquals(2, Recovery::query()->withoutGlobalScopes()->where('batch_student_id', $enrollment->id)->where('is_paid', 0)->count());
    }

    public function test_finance_installment_editor_follows_the_course_rules(): void
    {
        $enrollment = $this->makeEnrollment($this->makeBatch(Course::factory()->withoutInstallments()->withoutDiscount()->create(['price' => 20000])));
        $recovery = $this->makeRecovery($enrollment, 20000);

        Livewire::test(RecoveryTable::class)
            ->call('showEditModal', $recovery->id)
            ->call('addInstallment')
            ->call('addInstallment')
            ->assertHasErrors('newRecoveries')
            ->set('newRecoveries.0.amount', 12000)
            ->call('updateNewRecoveries')
            ->assertHasErrors('newRecoveries');

        $this->assertEquals(20000, $recovery->fresh()->amount);
    }

    public function test_admin_course_screens_set_the_fee_rules(): void
    {
        Livewire::test(AdminCourseCreate::class)
            ->fillForm([
                'title' => 'Spoken English',
                'price' => 18000,
                'duration' => '2 Months',
                'allow_installments' => false,
                'allow_discount' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $course = Course::query()->where('title', 'Spoken English')->firstOrFail();
        $this->assertFalse($course->allowsInstallments());
        $this->assertFalse($course->allowsDiscount());

        Livewire::test(CourseIndex::class)
            ->assertTableColumnExists('allow_installments')
            ->mountAction(TestAction::make('edit')->table($course))
            ->assertSchemaStateSet(['allow_installments' => false, 'allow_discount' => false])
            ->fillForm(['allow_installments' => true])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertTrue($course->fresh()->allowsInstallments());
        $this->assertFalse($course->fresh()->allowsDiscount());
    }
}
