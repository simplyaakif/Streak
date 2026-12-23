<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Recovery;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionLookupTest extends TestCase
{
    use RefreshDatabase;

    private function admission(): BatchStudent
    {
        $course = Course::factory()->create();
        $batch = Batch::factory()->create(['course_id' => $course->id, 'title' => 'Double Offer - Spoken + IT']);
        $student = Student::factory()->create(['name' => 'Ali Khan', 'mobile' => '03001234567', 'email' => 'ali@example.com', 'cnic_passport' => '3740512345671']);

        $admission = new BatchStudent;
        $admission->forceFill([
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'session_start_date' => '2026-12-15',
            'session_end_date' => '2027-02-15',
            'batch_status' => 1,
            'is_special' => false,
        ])->save();

        $fee = ['batch_student_id' => $admission->id, 'batch_id' => $batch->id, 'student_id' => $student->id, 'course_id' => $course->id, 'due_date' => '2026-12-15'];
        $account = Account::factory()->create(['title' => 'Cash RWP', 'type' => 'cash']);
        Recovery::query()->create([...$fee, 'amount' => 30000, 'is_paid' => true, 'paid_on' => '2026-12-15', 'account_id' => $account->id, 'slip_number' => '7476']);
        Recovery::query()->create([...$fee, 'amount' => 10000, 'is_paid' => false]);

        return $admission;
    }

    public function test_the_registration_site_can_look_up_an_admission(): void
    {
        config(['services.admission_lookup.key' => 'test-key']);
        $admission = $this->admission();

        $this->withToken('test-key')->getJson("/api/v1/admission-lookup/{$admission->id}")
            ->assertOk()
            ->assertExactJson([
                'admission_id' => $admission->id,
                'status' => 'Active',
                'batch' => 'Double Offer - Spoken + IT',
                'student' => ['name' => 'Ali Khan', 'mobile' => '03001234567', 'email' => 'ali@example.com'],
                'paid_total' => 30000,
                'unpaid_total' => 10000,
                'payments' => [['amount' => 30000, 'paid_on' => '2026-12-15', 'account' => 'Cash RWP', 'account_type' => 'cash', 'slip_number' => '7476']],
            ]);
        $this->withToken('test-key')->getJson('/api/v1/admission-lookup/999999')->assertNotFound();
    }

    public function test_a_wrong_or_missing_key_is_refused(): void
    {
        config(['services.admission_lookup.key' => 'test-key']);
        $admission = $this->admission();

        $this->getJson("/api/v1/admission-lookup/{$admission->id}")->assertUnauthorized();
        $this->withToken('wrong')->getJson("/api/v1/admission-lookup/{$admission->id}")->assertUnauthorized();
    }

    public function test_the_lookup_is_off_without_a_key(): void
    {
        config(['services.admission_lookup.key' => null]);
        $admission = $this->admission();

        $this->getJson("/api/v1/admission-lookup/{$admission->id}")->assertNotFound();
    }
}
