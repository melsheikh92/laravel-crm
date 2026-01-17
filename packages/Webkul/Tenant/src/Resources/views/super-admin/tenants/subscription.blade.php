<x-admin::layouts>
    <x-slot:title>
        @lang('tenant::app.super-admin.tenants.subscription-title', ['name' => $tenant->name])
    </x-slot>

    <div class="mb-5 flex items-center justify-between gap-4 max-sm:flex-wrap">
        <div class="grid gap-1.5">
            <p class="text-2xl font-semibold dark:text-white">
                @lang('tenant::app.super-admin.tenants.subscription-title', ['name' => $tenant->name])
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                @lang('tenant::app.super-admin.tenants.subscription-description')
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.super-admin.tenants.show', $tenant->id) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                @lang('tenant::app.super-admin.tenants.back-to-tenant')
            </a>
        </div>
    </div>

    <div class="mx-auto max-w-4xl">
        <!-- Current Subscription Card -->
        @if($subscription)
            <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-6 dark:border-blue-800 dark:bg-blue-900/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-blue-900 dark:text-blue-400">
                            @lang('tenant::app.super-admin.tenants.current-subscription')
                        </h3>
                        <p class="mt-1 text-sm text-blue-700 dark:text-blue-500">
                            {{ $subscription->plan->name }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-bold text-blue-900 dark:text-blue-400">
                            {{ $subscription->plan->getDisplayPrice() }}
                        </p>
                        <p class="text-sm text-blue-700 dark:text-blue-500">
                            / {{ $subscription->plan->getBillingIntervalLabel() }}
                        </p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-blue-600 dark:text-blue-500">
                            @lang('tenant::app.super-admin.tenants.status')
                        </p>
                        <p class="mt-1 text-sm font-semibold text-blue-900 dark:text-blue-400">
                            {{ $subscription->status }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-blue-600 dark:text-blue-500">
                            @lang('tenant::app.super-admin.tenants.started-at')
                        </p>
                        <p class="mt-1 text-sm font-semibold text-blue-900 dark:text-blue-400">
                            {{ $subscription->starts_at ? $subscription->starts_at->format('M d, Y') : '-' }}
                        </p>
                    </div>
                    @if($subscription->trial_ends_at)
                        <div>
                            <p class="text-xs font-medium text-blue-600 dark:text-blue-500">
                                @lang('tenant::app.super-admin.tenants.trial-ends')
                            </p>
                            <p class="mt-1 text-sm font-semibold text-blue-900 dark:text-blue-400">
                                {{ $subscription->trial_ends_at->format('M d, Y') }}
                            </p>
                        </div>
                    @endif
                    @if($subscription->ends_at)
                        <div>
                            <p class="text-xs font-medium text-blue-600 dark:text-blue-500">
                                @lang('tenant::app.super-admin.tenants.ends-at')
                            </p>
                            <p class="mt-1 text-sm font-semibold text-blue-900 dark:text-blue-400">
                                {{ $subscription->ends_at->format('M d, Y') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-6 dark:border-yellow-800 dark:bg-yellow-900/20">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-400">
                            @lang('tenant::app.super-admin.tenants.no-subscription')
                        </h3>
                        <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-500">
                            <p>@lang('tenant::app.super-admin.tenants.no-subscription-description')</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Change Subscription Form -->
        <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <form method="POST" action="{{ route('admin.super-admin.tenants.subscription.update', $tenant->id) }}">
                @csrf
                @method('PUT')

                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        @lang('tenant::app.super-admin.tenants.change-subscription')
                    </h3>
                </div>

                <div class="space-y-6 px-6 py-4">
                    <!-- Plan Selection -->
                    <div>
                        <label class="mb-3 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            @lang('tenant::app.super-admin.tenants.select-plan') <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @forelse($plans as $plan)
                                <label class="relative flex cursor-pointer rounded-lg border p-4 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700 {{ ($subscription && $subscription->plan_id == $plan->id) || (!$subscription && $loop->first) ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-300' }}">
                                    <input type="radio" name="plan_id" value="{{ $plan->id }}" class="sr-only" required {{ ($subscription && $subscription->plan_id == $plan->id) || (!$subscription && $loop->first) ? 'checked' : '' }}>
                                    <div class="flex flex-1 flex-col">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $plan->name }}</span>
                                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $plan->getDisplayPrice() }}</span>
                                        </div>
                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $plan->description }}</p>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            / {{ $plan->getBillingIntervalLabel() }}
                                        </p>
                                        @if($plan->trial_days)
                                            <span class="mt-2 inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800 dark:bg-green-900 dark:text-green-400">
                                                @lang('tenant::app.super-admin.tenants.trial-days', ['days' => $plan->trial_days])
                                            </span>
                                        @endif
                                    </div>
                                </label>
                            @empty
                                <p class="col-span-2 text-sm text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.super-admin.tenants.no-plans')
                                </p>
                            @endforelse
                        </div>
                        @error('plan_id')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status Selection -->
                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            @lang('tenant::app.super-admin.tenants.subscription-status') <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="status"
                            name="status"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                            required
                        >
                            <option value="active" {{ ($subscription && $subscription->status === 'active') || (!$subscription) ? 'selected' : '' }}>
                                @lang('tenant::app.super-admin.tenants.status-active')
                            </option>
                            <option value="trial" {{ $subscription && $subscription->status === 'trial' ? 'selected' : '' }}>
                                @lang('tenant::app.super-admin.tenants.status-trial')
                            </option>
                            <option value="cancelled" {{ $subscription && $subscription->status === 'cancelled' ? 'selected' : '' }}>
                                @lang('tenant::app.super-admin.tenants.status-cancelled')
                            </option>
                            <option value="expired" {{ $subscription && $subscription->status === 'expired' ? 'selected' : '' }}>
                                @lang('tenant::app.super-admin.tenants.status-expired')
                            </option>
                            <option value="past_due" {{ $subscription && $subscription->status === 'past_due' ? 'selected' : '' }}>
                                @lang('tenant::app.super-admin.tenants.status-past-due')
                            </option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Actions -->
                <div class="border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('admin.super-admin.tenants.show', $tenant->id) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                            @lang('tenant::app.super-admin.tenants.cancel')
                        </a>
                        <button
                            type="submit"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800"
                        >
                            @lang('tenant::app.super-admin.tenants.update-subscription')
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Resource Limits Section -->
        @if($subscription && $subscription->plan)
            <div class="mt-6 rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        @lang('tenant::app.super-admin.tenants.plan-limits')
                    </h3>
                </div>
                <div class="px-6 py-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                @lang('tenant::app.super-admin.tenants.max-users')
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $subscription->plan->max_users ?? '∞' }}
                            </p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                @lang('tenant::app.super-admin.tenants.max-contacts')
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $subscription->plan->max_contacts ?? '∞' }}
                            </p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                @lang('tenant::app.super-admin.tenants.max-leads')
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $subscription->plan->max_leads ?? '∞' }}
                            </p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                @lang('tenant::app.super-admin.tenants.max-storage')
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $subscription->plan->max_storage_mb ?? '∞' }} MB
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-admin::layouts>
