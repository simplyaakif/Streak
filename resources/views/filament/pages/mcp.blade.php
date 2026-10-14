<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 lg:col-span-2 dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Server URL</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Add this URL as a remote MCP server or connector. Users sign in with their Portal account (OAuth) and must be listed below.</p>

            <div class="mt-3 flex items-center gap-2" x-data="{ copied: false }">
                <code class="flex-1 truncate rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-950 dark:bg-white/5 dark:text-white">{{ $this->getServerUrl() }}</code>
                <x-filament::button
                    size="sm"
                    color="gray"
                    x-on:click="navigator.clipboard.writeText('{{ $this->getServerUrl() }}'); copied = true; setTimeout(() => copied = false, 1500)"
                >
                    <span x-show="! copied">Copy</span>
                    <span x-show="copied" x-cloak>Copied</span>
                </x-filament::button>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">How to connect</h3>
            <ul class="mt-2 flex flex-col gap-2 text-xs text-gray-600 dark:text-gray-300">
                <li><span class="font-medium text-gray-950 dark:text-white">Claude:</span> Settings → Connectors → Add custom connector → paste the URL.</li>
                <li><span class="font-medium text-gray-950 dark:text-white">ChatGPT:</span> Settings → Apps &amp; Connectors → Create (developer mode) → paste the URL, authentication OAuth.</li>
                <li><span class="font-medium text-gray-950 dark:text-white">Other clients:</span> their OAuth redirect domain must be listed in <code class="rounded bg-gray-100 px-1 dark:bg-white/5">MCP_REDIRECT_DOMAINS</code>.</li>
            </ul>
        </div>
    </div>

    {{ $this->table }}

    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Available tools</h3>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">A user only sees the tools whose permission one of their roles grants. Manage permissions under Users Management → Roles.</p>

        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 dark:text-gray-400">
                        <th class="py-2 pr-4 font-medium">Tool</th>
                        <th class="py-2 pr-4 font-medium">Type</th>
                        <th class="py-2 pr-4 font-medium">Required permission</th>
                        <th class="py-2 font-medium">Description</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($this->getTools() as $tool)
                        <tr wire:key="mcp-tool-{{ $tool['name'] }}">
                            <td class="py-2 pr-4 font-mono text-xs whitespace-nowrap text-gray-950 dark:text-white">{{ $tool['name'] }}</td>
                            <td class="py-2 pr-4">
                                <x-filament::badge :color="$tool['writes'] ? 'warning' : 'gray'">
                                    {{ $tool['writes'] ? 'Write' : 'Read' }}
                                </x-filament::badge>
                            </td>
                            <td class="py-2 pr-4 font-mono text-xs whitespace-nowrap text-gray-600 dark:text-gray-300">{{ $tool['permission'] }}</td>
                            <td class="py-2 text-xs text-gray-600 dark:text-gray-300">{{ $tool['description'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
