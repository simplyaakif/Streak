<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\BatchStudent;
use App\Models\Recovery;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only lookup of one admission for the online registration site, protected by a shared key.
 */
class AdmissionLookupController extends Controller
{
    public function __invoke(Request $request, int $admission): JsonResponse
    {
        $key = (string) config('services.admission_lookup.key');

        abort_if($key === '', Response::HTTP_NOT_FOUND);
        abort_unless(hash_equals($key, (string) $request->bearerToken()), Response::HTTP_UNAUTHORIZED);

        $record = BatchStudent::query()->with(['student', 'batch'])->find($admission);

        abort_if($record?->student === null, Response::HTTP_NOT_FOUND);

        $fees = Recovery::query()
            ->withoutGlobalScope('without_special')
            ->with('account')
            ->where('batch_student_id', $record->id)
            ->orderBy('paid_on')
            ->get();
        $paid = $fees->where('is_paid', true);

        return response()->json([
            'admission_id' => $record->id,
            'status' => $record->status,
            'batch' => $record->batch?->title,
            'student' => $record->student->only(['name', 'mobile', 'email']),
            'paid_total' => (int) $paid->sum('amount'),
            'unpaid_total' => (int) $fees->where('is_paid', false)->sum('amount'),
            'payments' => $paid->map(fn (Recovery $payment): array => [
                'amount' => (int) $payment->amount,
                'paid_on' => $payment->paid_on ? CarbonImmutable::parse($payment->paid_on)->toDateString() : null,
                'account' => $payment->account?->title,
                'account_type' => $payment->account?->type,
                'slip_number' => $payment->slip_number,
            ])->values()->all(),
        ]);
    }
}
