<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\BatchStudentResource\Pages\ListBatchStudents;
use App\Filament\Resources\QueryResource\Pages\CreateQuery;
use App\Filament\Resources\QueryResource\Pages\ListQueries;
use App\Filament\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Resources\StudentResource\Pages\ListStudents;
use App\Filament\Resources\StudentResource\RelationManagers\AdmissionsRelationManager;
use App\Filament\Resources\StudentResource\RelationManagers\RecoveriesRelationManager;
use App\Filament\Resources\RecoveryResource\Pages\EditRecovery;
use App\Filament\Resources\RecoveryResource\Pages\ListRecoveries;
use App\Models\Account;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\Timeline;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StreakTablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_super' => true]));
    }

    private function makeAdmission(bool $isSpecial = false, int $status = 1): BatchStudent
    {
        $batch = Batch::factory()->create(['course_id' => Course::factory()->create()->id]);

        $admission = new BatchStudent;
        $admission->forceFill([
            'batch_id' => $batch->id,
            'student_id' => Student::factory()->create()->id,
            'session_start_date' => now()->toDateString(),
            'session_end_date' => now()->addMonths(3)->toDateString(),
            'batch_status' => $status,
            'is_special' => $isSpecial,
        ])->save();

        return $admission;
    }

    private function makeRecovery(BatchStudent $admission, int $amount = 10000, bool $isPaid = false, ?string $dueDate = null): Recovery
    {
        return Recovery::query()->withoutGlobalScopes()->create([
            'batch_student_id' => $admission->id,
            'batch_id' => $admission->batch_id,
            'student_id' => $admission->student_id,
            'course_id' => $admission->batch->course_id,
            'amount' => $amount,
            'due_date' => $dueDate ?? now()->toDateString(),
            'is_paid' => $isPaid,
        ]);
    }

    public function test_recoveries_hide_special_batches_by_default_and_can_show_them(): void
    {
        $regular = $this->makeRecovery($this->makeAdmission());
        $special = $this->makeRecovery($this->makeAdmission(isSpecial: true));

        Livewire::test(ListRecoveries::class)
            ->assertCanSeeTableRecords([$regular])
            ->assertCanNotSeeTableRecords([$special])
            ->filterTable('special_batch', true)
            ->assertCanSeeTableRecords([$special])
            ->assertCanNotSeeTableRecords([$regular])
            ->filterTable('special_batch', null)
            ->assertCanSeeTableRecords([$regular, $special]);
    }

    public function test_special_batch_recoveries_can_be_opened_for_editing(): void
    {
        $special = $this->makeRecovery($this->makeAdmission(isSpecial: true), 7000);

        Livewire::test(EditRecovery::class, ['record' => $special->getRouteKey()])
            ->assertSchemaStateSet(['amount' => 7000]);
    }

    public function test_recoveries_can_be_filtered_by_overdue_and_admission_status(): void
    {
        $overdue = $this->makeRecovery($this->makeAdmission(), dueDate: now()->subWeek()->toDateString());
        $upcoming = $this->makeRecovery($this->makeAdmission(status: 4), dueDate: now()->addWeek()->toDateString());

        Livewire::test(ListRecoveries::class)
            ->filterTable('overdue', true)
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$upcoming])
            ->resetTableFilters()
            ->filterTable('special_batch', false)
            ->filterTable('admission_status', [4])
            ->assertCanSeeTableRecords([$upcoming])
            ->assertCanNotSeeTableRecords([$overdue]);
    }

    public function test_recoveries_can_be_searched_by_student_name(): void
    {
        $match = $this->makeRecovery($this->makeAdmission());
        $other = $this->makeRecovery($this->makeAdmission());

        Livewire::test(ListRecoveries::class)
            ->searchTable($match->student->name)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_an_unpaid_recovery_can_be_paid_from_the_table(): void
    {
        $account = Account::factory()->create();
        $recovery = $this->makeRecovery($this->makeAdmission(), 9000);

        Livewire::test(ListRecoveries::class)
            ->callAction(TestAction::make('pay')->table($recovery), [
                'amount' => 9000,
                'account_id' => $account->id,
                'slip_number' => 'SLIP-1',
                'paid_on' => now()->toDateString(),
            ])
            ->assertHasNoFormErrors();

        $recovery->refresh();
        $this->assertTrue((bool) $recovery->is_paid);
        $this->assertSame($account->id, (int) $recovery->account_id);
        $this->assertSame('SLIP-1', $recovery->slip_number);
    }

    public function test_admissions_show_fee_totals_and_filter_by_status_and_special(): void
    {
        $active = $this->makeAdmission();
        $this->makeRecovery($active, 6000, isPaid: true);
        $this->makeRecovery($active, 4000);
        $cancelledSpecial = $this->makeAdmission(isSpecial: true, status: 4);
        $this->makeRecovery($cancelledSpecial, 5000);

        Livewire::test(ListBatchStudents::class)
            ->assertCanSeeTableRecords([$active, $cancelledSpecial])
            ->assertTableColumnStateSet('total_fee', 10000, $active)
            ->assertTableColumnStateSet('paid_fee', 6000, $active)
            ->assertTableColumnStateSet('total_fee', 5000, $cancelledSpecial)
            ->filterTable('is_special', true)
            ->assertCanSeeTableRecords([$cancelledSpecial])
            ->assertCanNotSeeTableRecords([$active])
            ->resetTableFilters()
            ->filterTable('batch_status', [1])
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$cancelledSpecial]);
    }

    public function test_admissions_status_can_be_changed_in_bulk(): void
    {
        $first = $this->makeAdmission();
        $second = $this->makeAdmission();

        Livewire::test(ListBatchStudents::class)
            ->selectTableRecords([$first->id, $second->id])
            ->callAction(TestAction::make('change_status')->table()->bulk(), ['batch_status' => 3])
            ->assertHasNoFormErrors();

        $this->assertSame(3, (int) $first->fresh()->batch_status);
        $this->assertSame(3, (int) $second->fresh()->batch_status);
    }

    public function test_student_page_lists_admissions_and_fee_including_special_batches(): void
    {
        $admission = $this->makeAdmission(isSpecial: true);
        $recovery = $this->makeRecovery($admission, 8000);

        Livewire::test(AdmissionsRelationManager::class, ['ownerRecord' => $admission->student, 'pageClass' => EditStudent::class])
            ->assertCanSeeTableRecords([$admission]);

        Livewire::test(RecoveriesRelationManager::class, ['ownerRecord' => $admission->student, 'pageClass' => EditStudent::class])
            ->assertCanSeeTableRecords([$recovery]);
    }

    public function test_students_can_be_filtered_by_batch_and_outstanding_fee(): void
    {
        $withBalance = $this->makeAdmission();
        $this->makeRecovery($withBalance, 5000);
        $settled = $this->makeAdmission();
        $this->makeRecovery($settled, 5000, isPaid: true);

        Livewire::test(ListStudents::class)
            ->filterTable('fee_outstanding', true)
            ->assertCanSeeTableRecords([$withBalance->student])
            ->assertCanNotSeeTableRecords([$settled->student])
            ->resetTableFilters()
            ->filterTable('batch', [$settled->batch_id])
            ->assertCanSeeTableRecords([$settled->student])
            ->assertCanNotSeeTableRecords([$withBalance->student]);
    }

    public function test_queries_show_current_status_and_record_follow_ups(): void
    {
        Timeline::query()->insert([
            ['id' => 1, 'title' => '1. Entry as New Query'],
            ['id' => 4, 'title' => '4. Follow Up'],
        ]);
        $lead = Query::query()->create(['name' => 'Sara', 'mobile' => '03000000001']);
        $lead->timelines()->attach(1, ['remarks' => 'New', 'fw_date_time' => now()->subDay()]);
        $other = Query::query()->create(['name' => 'Bilal', 'mobile' => '03000000002']);
        $other->timelines()->attach(1, ['remarks' => 'New', 'fw_date_time' => now()->addWeek()]);

        Livewire::test(ListQueries::class)
            ->assertTableColumnFormattedStateSet('latest_timeline_id', '1. Entry as New Query', $lead)
            ->filterTable('follow_up_due', true)
            ->assertCanSeeTableRecords([$lead])
            ->assertCanNotSeeTableRecords([$other])
            ->resetTableFilters()
            ->callAction(TestAction::make('add_follow_up')->table($lead), [
                'timeline_id' => 4,
                'remarks' => 'Called, coming for demo',
            ])
            ->assertHasNoFormErrors()
            ->filterTable('latest_status', [4])
            ->assertCanSeeTableRecords([$lead])
            ->assertCanNotSeeTableRecords([$other]);

        $this->assertDatabaseHas('query_timeline', ['query_id' => $lead->id, 'timeline_id' => 4, 'remarks' => 'Called, coming for demo']);
    }

    public function test_creating_a_query_records_the_first_timeline_entry(): void
    {
        Timeline::query()->insert([['id' => 1, 'title' => '1. Entry as New Query']]);
        $course = Course::factory()->create();

        Livewire::test(CreateQuery::class)
            ->fillForm([
                'name' => 'Hina',
                'mobile' => '03001112223',
                'courses' => [$course->id],
                'initial_timeline_id' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lead = Query::query()->where('name', 'Hina')->firstOrFail();
        $this->assertTrue($lead->courses->contains($course));
        $this->assertDatabaseHas('query_timeline', ['query_id' => $lead->id, 'timeline_id' => 1]);
    }
}
