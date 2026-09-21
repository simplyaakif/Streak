<x-filament-panels::page>
    @php($report = $this->getReport())

    <div class="flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">As Of</label>
            <input type="date" wire:model.live="asOf" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Accounts Receivable</h3>
                <span class="text-sm font-semibold text-gray-950 dark:text-white">PKR {{ number_format($report->totalReceivables(), 2) }}</span>
            </div>
            <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Unpaid student fees, by how overdue they are.</p>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($report->receivables() as $bucket)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $bucket['label'] }} <span class="text-xs text-gray-400">({{ $bucket['count'] }})</span></td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($bucket['total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Accounts Payable</h3>
                <span class="text-sm font-semibold text-gray-950 dark:text-white">PKR {{ number_format($report->totalPayables(), 2) }}</span>
            </div>
            <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Unpaid vendor bills, by how overdue they are.</p>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($report->payables() as $bucket)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $bucket['label'] }} <span class="text-xs text-gray-400">({{ $bucket['count'] }})</span></td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($bucket['total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
