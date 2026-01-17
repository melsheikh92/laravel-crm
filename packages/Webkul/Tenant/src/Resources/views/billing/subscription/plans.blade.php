<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.billing.subscription.change-plan')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.subscription.plans" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.billing.subscription.change-plan')
                </div>
            </div>

            <a href="{{ route('admin.billing.subscription.index') }}" class="secondary-button">
                @lang('tenant::app.app.back')
            </a>
        </div>

        <!-- Current Plan Info -->
        @if($currentSubscription)
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-900/20">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-blue-900 dark:text-blue-300">
                            @lang('tenant::app.billing.subscription.current-plan')
                        </div>
                        <div class="mt-1 text-lg font-semibold text-blue-900 dark:text-blue-200">
                            {{ $currentSubscription->plan->name }}
                            <span class="ml-2 text-base font-normal text-blue-700 dark:text-blue-400">
                                ({{ $currentSubscription->plan->getDisplayPrice() }})
                            </span>
                        </div>
                    </div>
                    <div class="text-sm text-blue-700 dark:text-blue-400">
                        @if($currentSubscription->isOnTrial())
                            @lang('tenant::app.billing.subscription.trial-ends-on', ['date' => $currentSubscription->trial_ends_at->format('M d, Y')])
                        @elseif($currentSubscription->ends_at)
                            @lang('tenant::app.billing.subscription.renews-on', ['date' => $currentSubscription->ends_at->format('M d, Y')])
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-800 dark:bg-yellow-900/20">
                <div class="text-sm font-medium text-yellow-900 dark:text-yellow-300">
                    @lang('tenant::app.usage.no-plan-title')
                </div>
                <div class="mt-1 text-sm text-yellow-700 dark:text-yellow-400">
                    @lang('tenant::app.usage.no-plan-description')
                </div>
            </div>
        @endif

        <!-- Plans Grid -->
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($plans as $plan)
                <div class="relative flex flex-col rounded-lg border @if($currentSubscription && $currentSubscription->plan_id === $plan->id) border-blue-500 bg-blue-50 dark:bg-blue-900/10 @else border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900 @endif p-6 shadow-sm transition-shadow hover:shadow-md">
                    @if($currentSubscription && $currentSubscription->plan_id === $plan->id)
                        <div class="absolute -top-3 right-4 rounded-full bg-blue-500 px-3 py-1 text-xs font-semibold text-white">
                            @lang('tenant::app.app.current')
                        </div>
                    @endif

                    <div class="mb-4">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                            {{ $plan->name }}
                        </h3>
                        @if($plan->description)
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                {{ $plan->description }}
                            </p>
                        @endif
                    </div>

                    <div class="mb-6">
                        <div class="flex items-baseline gap-1">
                            <span class="text-3xl font-bold text-gray-900 dark:text-white">
                                {{ number_format($plan->price, 2) }}
                            </span>
                            <span class="text-gray-500 dark:text-gray-400">
                                {{ $plan->currency }}
                            </span>
                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                / {{ $plan->getBillingIntervalLabel() }}
                            </span>
                        </div>
                        @if($plan->trial_days)
                            <div class="mt-2 text-sm text-blue-600 dark:text-blue-400">
                                @lang('tenant::app.usage.trial-period') : {{ $plan->trial_days }} @lang('tenant::app.app.days')
                            </div>
                        @endif
                    </div>

                    <!-- Plan Limits -->
                    <div class="mb-6 space-y-3">
                        @if(!is_null($plan->max_users))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">@lang('tenant::app.usage.users'):</span>
                                <span class="font-medium text-gray-900 dark:text-white">
                                    {{ $plan->max_users ?: 'Unlimited' }}
                                </span>
                            </div>
                        @endif
                        @if(!is_null($plan->max_contacts))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">@lang('tenant::app.usage.contacts'):</span>
                                <span class="font-medium text-gray-900 dark:text-white">
                                    {{ $plan->max_contacts ?: 'Unlimited' }}
                                </span>
                            </div>
                        @endif
                        @if(!is_null($plan->max_leads))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">@lang('tenant::app.usage.leads'):</span>
                                <span class="font-medium text-gray-900 dark:text-white">
                                    {{ $plan->max_leads ?: 'Unlimited' }}
                                </span>
                            </div>
                        @endif
                        @if(!is_null($plan->max_storage_mb))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">@lang('tenant::app.usage.storage'):</span>
                                <span class="font-medium text-gray-900 dark:text-white">
                                    {{ $plan->max_storage_mb ? number_format($plan->max_storage_mb) . ' MB' : 'Unlimited' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Features -->
                    @if($plan->features && is_array($plan->features) && count($plan->features) > 0)
                        <div class="mb-6 flex-1">
                            <div class="text-sm font-medium text-gray-900 dark:text-white mb-3">
                                @lang('tenant::app.usage.features'):
                            </div>
                            <div class="space-y-2">
                                @foreach($plan->features as $feature)
                                    <div class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                                        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        {{ $feature }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Action Button -->
                    <div class="mt-auto">
                        @if(!$currentSubscription || $currentSubscription->plan_id !== $plan->id)
                            <button
                                type="button"
                                onclick="changePlan({{ $plan->id }}, '{{ $plan->name }}')"
                                class="w-full rounded-lg @if($currentSubscription && $plan->price > $currentSubscription->plan->price) primary-button @else secondary-button @endif"
                            >
                                @if($currentSubscription)
                                    @if($plan->price > $currentSubscription->plan->price)
                                        @lang('tenant::app.billing.subscription.upgrade-plan')
                                    @elseif($plan->price < $currentSubscription->plan->price)
                                        @lang('tenant::app.billing.subscription.downgrade-plan')
                                    @else
                                        @lang('tenant::app.billing.subscription.change-plan')
                                    @endif
                                @else
                                    @lang('tenant::app.usage.choose-plan-btn')
                                @endif
                            </button>
                        @else
                            <button
                                type="button"
                                disabled
                                class="w-full rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                            >
                                @lang('tenant::app.app.current')
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        function changePlan(planId, planName) {
            let action = 'upgrade';
            const currentPrice = {{ $currentSubscription ? $currentSubscription->plan->price : 0 }};
            const plans = @json($plans);
            const newPlan = plans.find(p => p.id === planId);

            if (currentPrice > 0 && newPlan.price < currentPrice) {
                action = 'downgrade';
            }

            const confirmMessage = action === 'upgrade'
                ? `Are you sure you want to upgrade to ${planName}?`
                : `Are you sure you want to downgrade to ${planName}?`;

            if (confirm(confirmMessage)) {
                const route = action === 'upgrade'
                    ? '{{ route('admin.billing.subscription.upgrade') }}'
                    : '{{ route('admin.billing.subscription.downgrade') }}';

                fetch(route, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        plan_id: planId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        alert(data.message);
                        window.location.href = '{{ route('admin.billing.subscription.index') }}';
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
    </script>
</x-admin::layouts>
