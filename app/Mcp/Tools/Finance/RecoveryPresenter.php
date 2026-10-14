<?php

namespace App\Mcp\Tools\Finance;

use App\Models\Recovery;
use Carbon\CarbonImmutable;

/**
 * Shapes Recovery (fee installment) records for MCP responses.
 */
class RecoveryPresenter
{
    public static function state(Recovery $recovery): string
    {
        if ($recovery->is_paid) {
            return 'paid';
        }

        return CarbonImmutable::parse($recovery->due_date)->lt(CarbonImmutable::today()) ? 'overdue' : 'due';
    }

    /**
     * @return array<string, mixed>
     */
    public static function summary(Recovery $recovery, bool $withStudent = true): array
    {
        return [
            'id' => $recovery->id,
            ...($withStudent ? [
                'student_id' => $recovery->student_id,
                'student' => $recovery->student?->name,
                'father_name' => $recovery->student?->father_name,
                'mobile' => $recovery->student?->mobile,
            ] : []),
            'batch' => $recovery->batch?->title,
            'installment_number' => $recovery->meta['installment_number'] ?? null,
            'amount' => (float) $recovery->amount,
            'due_date' => $recovery->due_date ? CarbonImmutable::parse($recovery->due_date)->toDateString() : null,
            'state' => self::state($recovery),
            'paid_on' => $recovery->paid_on ? CarbonImmutable::parse($recovery->paid_on)->toDateString() : null,
            'account' => $recovery->account?->title,
            'slip_number' => $recovery->slip_number,
        ];
    }
}
