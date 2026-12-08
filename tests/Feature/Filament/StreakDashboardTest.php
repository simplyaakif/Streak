<?php

namespace Tests\Feature\Filament;

use App\Filament\Widgets\DailyTrendChart;
use App\Filament\Widgets\MonthOverview;
use App\Filament\Widgets\RecoveryDuesOverview;
use App\Filament\Widgets\TodayOverview;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Expense;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\User;
use App\Support\Reports\DashboardSummary;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StreakDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmission(bool $isSpecial = false, bool $isSaleSkip = false): BatchStudent
    {
        $batch = Batch::factory()->create(['course_id' => Course::factory()->create()->id, 'is_sale_skip' => $isSaleSkip]);

        $admission = new BatchStudent;
        $admission->forceFill([
            'batch_id' => $batch->id,
            'student_id' => Student::factory()->create()->id,
            'session_start_date' => now()->toDateString(),
            'session_end_date' => now()->addMonths(3)->toDateString(),
            'batch_status' => 1,
            'is_special' => $isSpecial,
        ])->save();

        return $admission;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeRecovery(BatchStudent $admission, array $attributes): Recovery
    {
        return Recovery::query()->withoutGlobalScopes()->create([
            'batch_student_id' => $admission->id,
            'batch_id' => $admission->batch_id,
            'student_id' => $admission->student_id,
            'course_id' => $admission->batch->course_id,
            'is_paid' => 0,
            ...$attributes,
        ]);
    }

    public function test_summary_splits_collections_and_buckets_dues(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00'));

        $ace = $this->makeAdmission();
        $individual = $this->makeAdmission(isSaleSkip: true);
        $special = $this->makeAdmission(isSpecial: true);

        $this->makeRecovery($ace, ['amount' => 10000, 'is_paid' => 1, 'paid_on' => '2026-12-15', 'due_date' => '2026-12-15', 'meta' => ['installment_number' => 1]]);
        $this->makeRecovery($individual, ['amount' => 4000, 'is_paid' => 1, 'paid_on' => '2026-12-03', 'due_date' => '2026-12-03', 'meta' => ['installment_number' => 2]]);
        $this->makeRecovery($special, ['amount' => 99000, 'is_paid' => 1, 'paid_on' => '2026-12-15', 'due_date' => '2026-12-15']);
        $this->makeRecovery($ace, ['amount' => 3000, 'due_date' => '2026-12-01']);
        $this->makeRecovery($ace, ['amount' => 2000, 'due_date' => '2026-12-15']);
        $this->makeRecovery($ace, ['amount' => 1500, 'due_date' => '2026-12-28']);
        $this->makeRecovery($ace, ['amount' => 5000, 'due_date' => '2027-01-15']);
        $this->makeRecovery($special, ['amount' => 77000, 'due_date' => '2026-12-01']);
        Expense::query()->create(['type' => '0', 'amount' => 800, 'is_paid' => true]);
        Query::query()->create(['name' => 'Lead', 'mobile' => '0300']);

        $summary = DashboardSummary::today();

        $day = $summary->forDay();
        $this->assertSame(1, $day['new_queries']);
        $this->assertEquals(10000, $day['collections']['total']);
        $this->assertEquals(10000, $day['collections']['admission_fees']);
        $this->assertEquals(800, $day['expenses']);

        $month = $summary->forMonth();
        $this->assertEquals(14000, $month['collections']['total']);
        $this->assertEquals(4000, $month['collections']['installments']);
        $this->assertEquals(4000, $month['collections']['individual_batches']);
        $this->assertEquals(10000, $month['collections']['ace_batches']);

        $this->assertEquals(['overdue' => 3000.0, 'due_today' => 2000.0, 'due_this_month' => 3500.0, 'upcoming' => 5000.0], $summary->recoveryDues());

        $trend = $summary->dailyTrend();
        $this->assertCount(15, $trend['labels']);
        $this->assertEquals(4000, $trend['collections'][2]);
        $this->assertEquals(10000, $trend['collections'][14]);
        $this->assertSame(1, $trend['queries'][14]);
    }

    public function test_dashboard_widgets_render_on_the_streak_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $this->makeRecovery($this->makeAdmission(), ['amount' => 2500, 'due_date' => now()->subDay()->toDateString()]);

        Livewire::test(TodayOverview::class)->assertOk()->assertSee('New queries');
        Livewire::test(MonthOverview::class)->assertOk()->assertSee('Fee collected this month');
        Livewire::test(RecoveryDuesOverview::class)->assertOk()->assertSee('Rs 2,500');
        Livewire::test(DailyTrendChart::class)->assertOk();

        $this->get('/streak')->assertOk()->assertSeeLivewire(RecoveryDuesOverview::class)->assertSeeLivewire(TodayOverview::class);
    }
}
