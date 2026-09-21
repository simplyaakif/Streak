<?php

namespace Tests\Feature\Models;

use App\Models\Account;
use App\Models\Recovery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecoveryLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function makeRecovery(array $overrides = []): Recovery
    {
        return Recovery::create(array_merge([
            'batch_student_id' => 1,
            'batch_id' => 1,
            'student_id' => 1,
            'amount' => 3000,
            'due_date' => now(),
            'is_paid' => false,
            'course_id' => 1,
        ], $overrides));
    }

    public function test_marking_a_recovery_paid_posts_a_ledger_line_and_increases_the_account_balance(): void
    {
        $account = Account::factory()->create(['amount' => 0]);

        $recovery = $this->makeRecovery(['account_id' => $account->id]);

        $this->assertNull($recovery->journalEntry()->first());

        $recovery->is_paid = true;
        $recovery->paid_on = now();
        $recovery->save();

        $this->assertNotNull($recovery->journalEntry()->first());
        $this->assertEquals(3000, $account->fresh()->current_balance);
    }

    public function test_a_recovery_without_an_account_does_not_post_to_the_ledger_even_if_paid(): void
    {
        $recovery = $this->makeRecovery(['is_paid' => true, 'paid_on' => now()]);

        $this->assertNull($recovery->journalEntry);
    }
}
