<x-admin::layouts>
    <x-slot:title>
        @lang('tenant::app.super-admin.tenants.create-title')
    </x-slot>

    <div class="mb-5 flex items-center justify-between gap-4 max-sm:flex-wrap">
        <div class="grid gap-1.5">
            <p class="text-2xl font-semibold dark:text-white">
                @lang('tenant::app.super-admin.tenants.create-title')
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                @lang('tenant::app.super-admin.tenants.create-description')
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.super-admin.tenants.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                @lang('tenant::app.super-admin.tenants.back-to-list')
            </a>
        </div>
    </div>

    <div class="mx-auto max-w-3xl rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <form method="POST" action="{{ route('admin.super-admin.tenants.store') }}">
            @csrf

            <!-- Tenant Information Section -->
            <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    @lang('tenant::app.super-admin.tenants.tenant-information')
                </h3>
            </div>

            <div class="space-y-6 px-6 py-4">
                <!-- Tenant Name -->
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.name') <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="@lang('tenant::app.super-admin.tenants.name-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Subdomain -->
                <div>
                    <label for="subdomain" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.subdomain') <span class="text-red-500">*</span>
                    </label>
                    <div class="flex rounded-md shadow-sm">
                        <input
                            type="text"
                            id="subdomain"
                            name="subdomain"
                            value="{{ old('subdomain') }}"
                            required
                            placeholder="@lang('tenant::app.super-admin.tenants.subdomain-placeholder')"
                            class="block w-full rounded-l-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                        >
                        <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-600 dark:text-gray-300">
                            .{{ config('tenant.central_domain') ?? request()->getHost() }}
                        </span>
                    </div>
                    @error('subdomain')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Custom Domain (Optional) -->
                <div>
                    <label for="domain" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.domain')
                    </label>
                    <input
                        type="text"
                        id="domain"
                        name="domain"
                        value="{{ old('domain') }}"
                        placeholder="@lang('tenant::app.super-admin.tenants.domain-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('domain')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Admin User Section -->
            <div class="border-b border-t border-gray-200 px-6 py-4 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    @lang('tenant::app.super-admin.tenants.admin-user')
                </h3>
            </div>

            <div class="space-y-6 px-6 py-4">
                <!-- Admin Email -->
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.email') <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="@lang('tenant::app.super-admin.tenants.email-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Admin Name -->
                <div>
                    <label for="admin_name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.admin-name')
                    </label>
                    <input
                        type="text"
                        id="admin_name"
                        name="admin_name"
                        value="{{ old('admin_name') }}"
                        placeholder="@lang('tenant::app.super-admin.tenants.admin-name-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('admin_name')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.password') <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="@lang('tenant::app.super-admin.tenants.password-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.confirm-password') <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        placeholder="@lang('tenant::app.super-admin.tenants.confirm-password-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('password_confirmation')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Subscription Plan Section -->
            <div class="border-b border-t border-gray-200 px-6 py-4 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    @lang('tenant::app.super-admin.tenants.subscription-plan')
                </h3>
            </div>

            <div class="space-y-4 px-6 py-4">
                @forelse($plans as $plan)
                    <label class="relative flex cursor-pointer rounded-lg border border-gray-300 p-4 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">
                        <input type="radio" name="plan_id" value="{{ $plan->id }}" class="sr-only" required {{ old('plan_id') == $plan->id ? 'checked' : '' }}>
                        <div class="flex flex-1 items-center justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $plan->name }}</span>
                                    @if($plan->trial_days)
                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800 dark:bg-blue-900 dark:text-blue-400">
                                            @lang('tenant::app.super-admin.tenants.trial-days', ['days' => $plan->trial_days])
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $plan->description }}</p>
                                <div class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                                    <span class="font-semibold">{{ $plan->getDisplayPrice() }}</span>
                                    <span class="text-gray-500">/ {{ $plan->getBillingIntervalLabel() }}</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <svg class="h-5 w-5 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                    </label>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.super-admin.tenants.no-plans')
                    </p>
                @endforelse
                @error('plan_id')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.super-admin.tenants.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        @lang('tenant::app.super-admin.tenants.cancel')
                    </a>
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800"
                    >
                        @lang('tenant::app.super-admin.tenants.create-tenant')
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-admin::layouts>
