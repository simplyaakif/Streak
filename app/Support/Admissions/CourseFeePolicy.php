<?php

namespace App\Support\Admissions;

use App\Models\Course;

/**
 * Enforces a course's fee rules on an admission's fee schedule.
 *
 * - Courses that do not allow installments may only have one recovery per admission.
 * - Courses that do not allow a discount must keep the scheduled fee at the expected total.
 */
class CourseFeePolicy
{
    /**
     * @param  array<int, int|float|string|null>  $amounts  Amounts of the recoveries being scheduled.
     * @param  float  $expectedTotal  What those amounts must add up to when no discount is allowed.
     * @param  int  $otherRecoveries  Recoveries the admission keeps besides the ones being scheduled.
     * @return array<int, string>
     */
    public static function violations(Course $course, array $amounts, float $expectedTotal, int $otherRecoveries = 0): array
    {
        $violations = [];

        if (! $course->allowsInstallments() && count($amounts) + $otherRecoveries > 1) {
            $violations[] = "{$course->title} does not allow installments: the fee must be scheduled as a single payment.";
        }

        $scheduledTotal = (float) array_sum(array_map(fn ($amount): float => (float) $amount, $amounts));

        if (! $course->allowsDiscount() && abs($scheduledTotal - $expectedTotal) > 0.009) {
            $violations[] = sprintf(
                '%s does not allow a discount: the fee must total Rs %s (scheduled Rs %s).',
                $course->title,
                number_format($expectedTotal),
                number_format($scheduledTotal),
            );
        }

        return $violations;
    }

    public static function coursePrice(Course $course): float
    {
        return (float) $course->price;
    }
}
