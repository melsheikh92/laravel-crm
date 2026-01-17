<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.billing.subscription')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.subscription" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.billing.subscription')
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <a href="{{ route('admin.billing.subscription.plans') }}" class="primary-button">
                    @lang('tenant::app.billing.subscription.change-plan')
                </a>
            </div>
        </div>

        @if($subscription)
            <!-- Subscription Details -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-6 flex items-center justify-between border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div>
                        <div class="text-lg font-semibold dark:text-white">
                            {{ $subscription->plan->name }}
                        </div>
                        <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ $subscription->plan->description }}
                        </div>
                    </div>
                    <span class="rounded-full px-4 py-2 text-sm font-medium
                        @if($subscription->status === 'active') bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-300
                        @elseif($subscription->status === 'trial') bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300
                        @elseif($subscription->status === 'cancelled') bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-300
                        @elseif($subscription->status === 'expired') bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300
                        @else bg-yellow-100 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-300 @endif">
                        @lang('tenant::app.billing.subscription.' . $subscription->status)
                    </span>
                </div>

                <!-- Plan Details -->
                <div class="mb-6">
                    <h3 class="mb-4 text-sm font-medium text-gray-900 dark:text-white">
                        @lang('tenant::app.usage.current-plan')
                    </h3>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                @lang('tenant::app.usage.plan-price')
                            </div>
                            <div class="text-lg font-semibold dark:text-white">
                                {{ $subscription->plan->getDisplayPrice() }}
                            </div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                @lang('tenant::app.usage.billing-interval')
                            </div>
                            <div class="text-lg font-semibold dark:text-white">
                                {{ $subscription->plan->getBillingIntervalLabel() }}
                            </div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                @lang('tenant::app.billing.subscription.status')
                            </div>
                            <div class="text-lg font-semibold dark:text-white">
                                @lang('tenant::app.billing.subscription.' . $subscription->status)
                            </div>
                        </div>
                        @if($subscription->plan->trial_days)
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.usage.trial-period')
                                </div>
                                <div class="text-lg font-semibold dark:text-white">
                                    {{ $subscription->plan->trial_days }} @lang('tenant::app.app.days')
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Dates -->
                <div class="mb-6">
                    <h3 class="mb-4 text-sm font-medium text-gray-900 dark:text-white">
                        @lang('tenant::app.dates')
                    </h3>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @if($subscription->starts_at)
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.subscription.starts-at')
                                </div>
                                <div class="text-base font-medium dark:text-white">
                                    {{ $subscription->starts_at->format('M d, Y') }}
                                </div>
                            </div>
                        @endif
                        @if($subscription->trial_ends_at && $subscription->isOnTrial())
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.subscription.trial-ends-on')
                                </div>
                                <div class="text-base font-medium dark:text-white">
                                    {{ $subscription->trial_ends_at->format('M d, Y') }}
                                </div>
                            </div>
                        @endif
                        @if($subscription->ends_at)
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    @if($subscription->status === 'cancelled')
                                        @lang('tenant::app.billing.subscription.cancelled-on')
                                    @else
                                        @lang('tenant::app.billing.subscription.renews-on')
                                    @endif
                                </div>
                                <div class="text-base font-medium dark:text-white">
                                    {{ $subscription->ends_at->format('M d, Y') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Plan Limits -->
                @if($subscription->plan->max_users || $subscription->plan->max_contacts || $subscription->plan->max_leads || $subscription->plan->max_storage_mb)
                    <div class="mb-6">
                        <h3 class="mb-4 text-sm font-medium text-gray-900 dark:text-white">
                            @lang('tenant::app.usage.resource-limits')
                        </h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                            @if($subscription->plan->max_users)
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        @lang('tenant::app.usage.users')
                                    </div>
                                    <div class="text-base font-medium dark:text-white">
                                        {{ $subscription->plan->max_users }} @lang('tenant::app.app.users')
                                    </div>
                                </div>
                            @endif
                            @if($subscription->plan->max_contacts)
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        @lang('tenant::app.usage.contacts')
                                    </div>
                                    <div class="text-base font-medium dark:text-white">
                                        {{ $subscription->plan->max_contacts }} @lang('tenant::app.app.contacts')
                                    </div>
                                </div>
                            @endif
                            @if($subscription->plan->max_leads)
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        @lang('tenant::app.usage.leads')
                                    </div>
                                    <div class="text-base font-medium dark:text-white">
                                        {{ $subscription->plan->max_leads }} @lang('tenant::app.app.leads')
                                    </div>
                                </div>
                            @endif
                            @if($subscription->plan->max_storage_mb)
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        @lang('tenant::app.usage.storage')
                                    </div>
                                    <div class="text-base font-medium dark:text-white">
                                        {{ number_format($subscription->plan->max_storage_mb) }} MB
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Plan Features -->
                @if($subscription->plan->features && is_array($subscription->plan->features) && count($subscription->plan->features) > 0)
                    <div class="mb-6">
                        <h3 class="mb-4 text-sm font-medium text-gray-900 dark:text-white">
                            @lang('tenant::app.usage.features')
                        </h3>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach($subscription->plan->features as $feature)
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <svg class="h-5 w-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    {{ $feature }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Actions -->
                <div class="flex gap-3 border-t border-gray-200 pt-6 dark:border-gray-800">
                    @if($subscription->status === 'active' || $subscription->status === 'trial')
                        <button
                            type="button"
                            onclick="cancelSubscription()"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20"
                        >
                            @lang('tenant::app.billing.subscription.cancel-subscription')
                        </button>
                    @elseif($subscription->status === 'cancelled')
                        <button
                            type="button"
                            onclick="resumeSubscription()"
                            class="primary-button"
                        >
                            @lang('tenant::app.billing.subscription.resume-subscription')
                        </button>
                    @endif
                </div>
            </div>

            <!-- Cancel Subscription Modal -->
            <div id="cancelSubscriptionModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="flex min-h-screen items-center justify-center px-4">
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75" onclick="closeCancelModal()"></div>
                    <div class="relative z-10 w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-900">
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                @lang('tenant::app.billing.subscription.cancel-confirm')
                            </h3>
                        </div>
                        <div class="mb-6">
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" id="cancelAtPeriodEnd" checked class="rounded border-gray-300">
                                @lang('tenant::app.billing.subscription.cancel-at-period-end')
                            </label>
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeCancelModal()" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                                @lang('tenant::app.app.cancel')
                            </button>
                            <button type="button" onclick="confirmCancel()" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                                @lang('tenant::app.billing.subscription.cancel-subscription')
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- No Subscription -->
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-12 text-center dark:border-yellow-800 dark:bg-yellow-900/20">
                <svg class="mx-auto h-12 w-12 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <div class="mt-4 text-lg font-semibold text-yellow-800 dark:text-yellow-300">
                    @lang('tenant::app.usage.no-plan-title')
                </div>
                <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-400">
                    @lang('tenant::app.usage.no-plan-description')
                </div>
                <a href="{{ route('admin.billing.subscription.plans') }}" class="mt-6 inline-block primary-button">
                    @lang('tenant::app.usage.choose-plan-btn')
                </a>
            </div>
        @endif
    </div>

    <script>
        function cancelSubscription() {
            document.getElementById('cancelSubscriptionModal').classList.remove('hidden');
        }

        function closeCancelModal() {
            document.getElementById('cancelSubscriptionModal').classList.add('hidden');
        }

        function confirmCancel() {
            const atPeriodEnd = document.getElementById('cancelAtPeriodEnd').checked;

            fetch('{{ route('admin.billing.subscription.cancel') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    at_period_end: atPeriodEnd
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    window.location.reload();
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        function resumeSubscription() {
            if (confirm('@lang('tenant::app.billing.subscription.resume-subscription')?')) {
                fetch('{{ route('admin.billing.subscription.resume') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        alert(data.message);
                        window.location.reload();
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
    </script>
</x-admin::layouts>
