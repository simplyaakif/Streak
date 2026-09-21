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

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-medium text-gray-500 dark:text-gray-400">
                    <th class="pb-2">Account</th>
                    <th class="pb-2 text-right">Opening</th>
                    <th class="pb-2 text-right">Cash In</th>
                    <th class="pb-2 text-right">Cash Out</th>
                    <th class="pb-2 text-right">Closing</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($report->rows() as $row)
                    <tr>
                        <td class="py-2 text-gray-600 dark:text-gray-300">{{ $row['account']->title }}</td>
                        <td class="py-2 text-right text-gray-950 dark:text-white">PKR {{ number_format($row['opening'], 2) }}</td>
                        <td class="py-2 text-right text-success-600 dark:text-success-400">+PKR {{ number_format($row['in'], 2) }}</td>
                        <td class="py-2 text-right text-danger-600 dark:text-danger-400">PKR {{ number_format($row['out'], 2) }}</td>
                        <td class="py-2 text-right font-medium text-gray-950 dark:text-white">PKR {{ number_format($row['closing'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                    <td class="pt-2 text-gray-950 dark:text-white">Total</td>
                    <td class="pt-2 text-right text-gray-950 dark:text-white">PKR {{ number_format($report->totalOpening(), 2) }}</td>
                    <td class="pt-2 text-right text-success-600 dark:text-success-400">+PKR {{ number_format($report->totalIn(), 2) }}</td>
                    <td class="pt-2 text-right text-danger-600 dark:text-danger-400">PKR {{ number_format($report->totalOut(), 2) }}</td>
                    <td class="pt-2 text-right text-gray-950 dark:text-white">PKR {{ number_format($report->totalClosing(), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</x-filament-panels::page>
