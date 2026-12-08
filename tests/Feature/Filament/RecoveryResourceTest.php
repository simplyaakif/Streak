<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\RecoveryResource\Pages\EditRecovery;
use App\Models\Account;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Student;
use App\Models\BatchStudent;
use App\Models\Recovery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecoveryResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_a_recovery_paid_through_the_resource_posts_to_the_ledger(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $account = Account::factory()->create(['amount' => 0]);

        $course = Course::factory()->create();
        $batch = Batch::factory()->create(['course_id' => $course->id]);
        $student = Student::factory()->create();

        $batchStudent = new BatchStudent();
        $batchStudent->batch_id = $batch->id;
        $batchStudent->student_id = $student->id;
        $batchStudent->session_start_date = now();
        $batchStudent->session_end_date = now()->addMonths(6);
        $batchStudent->batch_status = 1;
        $batchStudent->is_special = false;
        $batchStudent->save();

        $recovery = Recovery::create([
            'batch_student_id' => $batchStudent->id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'amount' => 3000,
            'due_date' => now(),
            'is_paid' => false,
            'course_id' => $course->id,
        ]);

        Livewire::test(EditRecovery::class, ['record' => $recovery->getRouteKey()])
            ->fillForm([
                'is_paid' => true,
                'paid_on' => now()->toDateString(),
                'account_id' => $account->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(3000, $account->fresh()->current_balance);
    }
}
