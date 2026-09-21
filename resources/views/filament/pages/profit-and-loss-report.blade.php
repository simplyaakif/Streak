<x-filament-panels::page>
    @php($report = $this->getReport())

    <div class="flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">From</label>
            <input type="date" wire:model.live="from" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200" />
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">To</label>
            <input type="date" wire:model.live="to" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Income</p>
            <p class="mt-1 text-2xl font-semibold text-success-600 dark:text-success-400">PKR {{ number_format($report->totalIncome(), 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Expense</p>
            <p class="mt-1 text-2xl font-semibold text-danger-600 dark:text-danger-400">PKR {{ number_format($report->totalExpense(), 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Net Profit</p>
            <p @class([
                'mt-1 text-2xl font-semibold',
                'text-success-600 dark:text-success-400' => $report->netProfit() >= 0,
                'text-danger-600 dark:text-danger-400' => $report->netProfit() < 0,
            ])>PKR {{ number_format($report->netProfit(), 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Income by Source</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($report->incomeByType() as $line)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $line['label'] }}</td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($line['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-400" colspan="2">No income recorded in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Expense by Category</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($report->expenseByType() as $line)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $line['label'] }}</td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($line['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-400" colspan="2">No paid expenses in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
