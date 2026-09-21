<x-filament-panels::page>
    @php($report = $this->getReport())

    <div class="flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">As Of</label>
            <input type="date" wire:model.live="asOf" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Assets</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">PKR {{ number_format($report->totalAssets(), 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Liabilities</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">PKR {{ number_format($report->totalLiabilities(), 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Net Position</p>
            <p @class([
                'mt-1 text-2xl font-semibold',
                'text-success-600 dark:text-success-400' => $report->netPosition() >= 0,
                'text-danger-600 dark:text-danger-400' => $report->netPosition() < 0,
            ])>PKR {{ number_format($report->netPosition(), 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Assets</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($report->accountBalances() as $row)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $row['account']->title }} <span class="text-xs text-gray-400">({{ $row['account']->type_human }})</span></td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td class="py-2 text-gray-600 dark:text-gray-300">Accounts Receivable <span class="text-xs text-gray-400">(overdue student fees)</span></td>
                        <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($report->accountsReceivable(), 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Liabilities</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    <tr>
                        <td class="py-2 text-gray-600 dark:text-gray-300">Accounts Payable <span class="text-xs text-gray-400">(unpaid vendor bills)</span></td>
                        <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($report->accountsPayable(), 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
