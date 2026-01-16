<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.usage.title')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.usage" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.usage.title')
                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">
                    @lang('tenant::app.usage.description')
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <!-- Recalculate Button -->
                <button
                    type="button"
                    onclick="recalculateUsage()"
                    class="secondary-button"
                >
                    <span>@lang('tenant::app.usage.recalculate-btn')</span>
                </button>

                @if($plan)
                    <!-- Upgrade Button -->
                    <a
                        href="#"
                        class="primary-button"
                    >
                        @lang('tenant::app.usage.upgrade-plan-btn')
                    </a>
                @else
                    <!-- Choose Plan Button -->
                    <a
                        href="#"
                        class="primary-button"
                    >
                        @lang('tenant::app.usage.choose-plan-btn')
                    </a>
                @endif
            </div>
        </div>

        <!-- Plan Information -->
        @if($plan)
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4 text-lg font-semibold dark:text-white">
                    @lang('tenant::app.usage.current-plan')
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.usage.plan-name')
                        </div>
                        <div class="text-lg font-semibold dark:text-white">
                            {{ $plan->name }}
                        </div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.usage.plan-price')
                        </div>
                        <div class="text-lg font-semibold dark:text-white">
                            {{ $plan->getDisplayPrice() }}
                        </div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.usage.billing-interval')
                        </div>
                        <div class="text-lg font-semibold dark:text-white">
                            {{ $plan->getBillingIntervalLabel() }}
                        </div>
                    </div>
                </div>
                @if($subscription && $subscription->isOnTrial())
                    <div class="mt-4 rounded-md bg-blue-50 p-3 text-sm text-blue-700 dark:bg-blue-900/20 dark:text-blue-300">
                        @lang('tenant::app.usage.trial-ends', ['days' => $subscription->getRemainingTrialDays()])
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-6 dark:border-yellow-800 dark:bg-yellow-900/20">
                <div class="font-semibold text-yellow-800 dark:text-yellow-300">
                    @lang('tenant::app.usage.no-plan-title')
                </div>
                <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-400">
                    @lang('tenant::app.usage.no-plan-description')
                </div>
                <a
                    href="#"
                    class="mt-4 inline-block rounded bg-yellow-800 px-4 py-2 text-sm font-semibold text-white hover:bg-yellow-900 dark:bg-yellow-700 dark:hover:bg-yellow-600"
                >
                    @lang('tenant::app.usage.choose-plan-btn')
                </a>
            </div>
        @endif

        <!-- Usage Statistics -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <!-- Users Usage -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400">
                        @lang('tenant::app.usage.users')
                    </div>
                    <div class="rounded-full bg-blue-100 p-2 dark:bg-blue-900/30">
                        <svg class="h-5 w-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-2xl font-bold dark:text-white">
                        {{ $stats['users'] }}
                        @if($limits['users'])
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / {{ $limits['users'] }}
                            </span>
                        @else
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / @lang('tenant::app.usage.unlimited')
                            </span>
                        @endif
                    </div>
                    <div class="mt-2">
                        @if($limits['users'])
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.usage.usage-percentage', ['percentage' => number_format($percentages['users'], 1)])
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full @if($percentages['users'] >= 90) bg-red-500 @elseif($percentages['users'] >= 70) bg-yellow-500 @else bg-green-500 @endif transition-all duration-300"
                                    style="width: {{ min(100, $percentages['users']) }}%"
                                ></div>
                            </div>
                        @else
                            <div class="text-xs text-green-600 dark:text-green-400">
                                @lang('tenant::app.usage.unlimited-resources')
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Contacts Usage -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400">
                        @lang('tenant::app.usage.contacts')
                    </div>
                    <div class="rounded-full bg-green-100 p-2 dark:bg-green-900/30">
                        <svg class="h-5 w-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-2xl font-bold dark:text-white">
                        {{ $stats['contacts'] }}
                        @if($limits['contacts'])
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / {{ $limits['contacts'] }}
                            </span>
                        @else
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / @lang('tenant::app.usage.unlimited')
                            </span>
                        @endif
                    </div>
                    <div class="mt-2">
                        @if($limits['contacts'])
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.usage.usage-percentage', ['percentage' => number_format($percentages['contacts'], 1)])
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full @if($percentages['contacts'] >= 90) bg-red-500 @elseif($percentages['contacts'] >= 70) bg-yellow-500 @else bg-green-500 @endif transition-all duration-300"
                                    style="width: {{ min(100, $percentages['contacts']) }}%"
                                ></div>
                            </div>
                        @else
                            <div class="text-xs text-green-600 dark:text-green-400">
                                @lang('tenant::app.usage.unlimited-resources')
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Leads Usage -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400">
                        @lang('tenant::app.usage.leads')
                    </div>
                    <div class="rounded-full bg-purple-100 p-2 dark:bg-purple-900/30">
                        <svg class="h-5 w-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-2xl font-bold dark:text-white">
                        {{ $stats['leads'] }}
                        @if($limits['leads'])
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / {{ $limits['leads'] }}
                            </span>
                        @else
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / @lang('tenant::app.usage.unlimited')
                            </span>
                        @endif
                    </div>
                    <div class="mt-2">
                        @if($limits['leads'])
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.usage.usage-percentage', ['percentage' => number_format($percentages['leads'], 1)])
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full @if($percentages['leads'] >= 90) bg-red-500 @elseif($percentages['leads'] >= 70) bg-yellow-500 @else bg-green-500 @endif transition-all duration-300"
                                    style="width: {{ min(100, $percentages['leads']) }}%"
                                ></div>
                            </div>
                        @else
                            <div class="text-xs text-green-600 dark:text-green-400">
                                @lang('tenant::app.usage.unlimited-resources')
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Storage Usage -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400">
                        @lang('tenant::app.usage.storage')
                    </div>
                    <div class="rounded-full bg-orange-100 p-2 dark:bg-orange-900/30">
                        <svg class="h-5 w-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-2xl font-bold dark:text-white">
                        {{ number_format($stats['storage_mb']) }} MB
                        @if($limits['storage'])
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / {{ number_format($limits['storage']) }} MB
                            </span>
                        @else
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                / @lang('tenant::app.usage.unlimited')
                            </span>
                        @endif
                    </div>
                    <div class="mt-2">
                        @if($limits['storage'])
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.usage.usage-percentage', ['percentage' => number_format($percentages['storage'], 1)])
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full @if($percentages['storage'] >= 90) bg-red-500 @elseif($percentages['storage'] >= 70) bg-yellow-500 @else bg-green-500 @endif transition-all duration-300"
                                    style="width: {{ min(100, $percentages['storage']) }}%"
                                ></div>
                            </div>
                        @else
                            <div class="text-xs text-green-600 dark:text-green-400">
                                @lang('tenant::app.usage.unlimited-resources')
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Activities Count (Additional Info) -->
        <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">
                @lang('tenant::app.usage.activities')
            </div>
            <div class="mt-2 text-2xl font-bold dark:text-white">
                {{ $stats['activities'] }}
            </div>
            <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                @lang('tenant::app.usage.activities-help')
            </div>
        </div>

        <!-- Last Updated -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 text-center text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
            @lang('tenant::app.usage.last-updated', [
                'date' => $usage->last_calculated_at ? $usage->last_calculated_at->diffForHumans() : trans('tenant::app.usage.never')
            ])
        </div>
    </div>

    <script>
        function recalculateUsage() {
            if (!confirm('@js(trans('tenant::app.usage.recalculate-confirm'))')) {
                return;
            }

            const button = event.target;
            const originalText = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span>@lang('tenant::app.usage.recalculating')</span>';

            fetch('{{ route('admin.tenant.usage.recalculate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                window.location.reload();
            })
            .catch(error => {
                alert('@js(trans('tenant::app.usage.recalculate-failed'))');
                button.disabled = false;
                button.innerHTML = originalText;
            });
        }
    </script>
</x-admin::layouts>
