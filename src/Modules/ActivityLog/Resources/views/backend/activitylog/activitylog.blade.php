<div x-data="{ open: false }" class="mt-6">
    <button
        type="button"
        x-on:click="open = !open"
        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
    >
        <i class="fas fa-history text-gray-400 dark:text-gray-500"></i>
        @lang("Activity Log")
        <i class="fas fa-chevron-down text-xs transition-transform duration-200 dark:text-gray-400" x-bind:class="open ? 'rotate-180' : ''"></i>
    </button>

    <div x-show="open" x-transition class="mt-3 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                <tr>
                    <th scope="col" class="px-4 py-3">@lang("Current")</th>
                    <th scope="col" class="px-4 py-3">@lang("Old")</th>
                    <th scope="col" class="px-4 py-3">@lang("At")</th>
                    <th scope="col" class="px-4 py-3">@lang("User")</th>
                    <th scope="col" class="px-4 py-3">@lang("Type")</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $activity)
                    @php
                        $changes = $activity->attribute_changes ?? [];
                        $currentAttributes = $changes['attributes'] ?? [];
                        $oldAttributes = $changes['old'] ?? [];
                    @endphp
                    <tr class="border-b border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700">
                        <td class="px-4 py-3 align-top">
                            @if ($currentAttributes)
                                <ul class="space-y-0.5">
                                    @foreach ($currentAttributes as $key => $value)
                                        <li class="flex items-start gap-1.5 text-xs">
                                            <i class="fas fa-angle-right mt-0.5 shrink-0 text-gray-400"></i>
                                            <span>
                                                <em class="text-gray-500 dark:text-gray-400">{{ label_case($key) }}</em>:
                                                <mark class="rounded bg-yellow-100 px-0.5 dark:bg-yellow-900/40 dark:text-yellow-200">{{ is_array($value) ? json_encode($value) : $value }}</mark>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top">
                            @if ($oldAttributes)
                                <ul class="space-y-0.5">
                                    @foreach ($oldAttributes as $key => $value)
                                        <li class="flex items-start gap-1.5 text-xs">
                                            <i class="fas fa-angle-right mt-0.5 shrink-0 text-gray-400"></i>
                                            <span>
                                                <em class="text-gray-500 dark:text-gray-400">{{ label_case($key) }}</em>:
                                                <mark class="rounded bg-yellow-100 px-0.5 dark:bg-yellow-900/40 dark:text-yellow-200">{{ is_array($value) ? json_encode($value) : $value }}</mark>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-xs">
                            <span class="block text-gray-500 dark:text-gray-400">{{ $activity->updated_at->diffForHumans() }}</span>
                            <span class="block text-gray-400 dark:text-gray-500">{{ $activity->updated_at->isoFormat("llll") }}</span>
                        </td>
                        <td class="px-4 py-3 align-top text-xs">
                            {{ label_case($activity->causer_id) }}
                        </td>
                        <td class="px-4 py-3 align-top text-xs">
                            <x-cube::badge :text="label_case($activity->description)" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400 dark:text-gray-500">
                            @lang("No activity recorded.")
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($activities->hasPages())
            <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
</div>
