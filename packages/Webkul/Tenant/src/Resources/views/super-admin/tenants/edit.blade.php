<x-admin::layouts>
    <x-slot:title>
        @lang('tenant::app.super-admin.tenants.edit-title', ['name' => $tenant->name])
    </x-slot>

    <div class="mb-5 flex items-center justify-between gap-4 max-sm:flex-wrap">
        <div class="grid gap-1.5">
            <p class="text-2xl font-semibold dark:text-white">
                @lang('tenant::app.super-admin.tenants.edit-title', ['name' => $tenant->name])
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                @lang('tenant::app.super-admin.tenants.edit-description')
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.super-admin.tenants.show', $tenant->id) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                @lang('tenant::app.super-admin.tenants.view-tenant')
            </a>
        </div>
    </div>

    <div class="mx-auto max-w-3xl rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <form method="POST" action="{{ route('admin.super-admin.tenants.update', $tenant->id) }}">
            @csrf
            @method('PUT')

            <!-- Tenant Information Section -->
            <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    @lang('tenant::app.super-admin.tenants.tenant-information')
                </h3>
            </div>

            <div class="space-y-6 px-6 py-4">
                <!-- Tenant ID (Read Only) -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.id')
                    </label>
                    <input
                        type="text"
                        value="{{ $tenant->id }}"
                        disabled
                        class="w-full rounded-md border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-400"
                    >
                </div>

                <!-- Tenant Name -->
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.name') <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $tenant->name) }}"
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
                            value="{{ old('subdomain', $tenant->subdomain) }}"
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

                <!-- Custom Domain -->
                <div>
                    <label for="domain" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        @lang('tenant::app.super-admin.tenants.domain')
                    </label>
                    <input
                        type="text"
                        id="domain"
                        name="domain"
                        value="{{ old('domain', $tenant->domain) }}"
                        placeholder="@lang('tenant::app.super-admin.tenants.domain-placeholder')"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    >
                    @error('domain')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        id="is_active"
                        name="is_active"
                        value="1"
                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700"
                        {{ old('is_active', $tenant->is_active) ? 'checked' : '' }}
                    >
                    <label for="is_active" class="ml-2 block text-sm text-gray-900 dark:text-white">
                        @lang('tenant::app.super-admin.tenants.is-active-label')
                    </label>
                </div>
                @error('is_active')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Warning Section -->
            @if(!$tenant->is_active)
                <div class="bg-yellow-50 px-6 py-4 dark:bg-yellow-900/20">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-400">
                                @lang('tenant::app.super-admin.tenants.inactive-warning-title')
                            </h3>
                            <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-500">
                                <p>@lang('tenant::app.super-admin.tenants.inactive-warning-description')</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Actions -->
            <div class="border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex justify-between">
                    <form method="POST" action="{{ route('admin.super-admin.tenants.destroy', $tenant->id) }}" onsubmit="return confirm('@lang('tenant::app.super-admin.tenants.confirm-delete')');">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-800 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-900/20"
                        >
                            @lang('tenant::app.super-admin.tenants.delete-tenant')
                        </button>
                    </form>
                    <div class="flex gap-3">
                        <a href="{{ route('admin.super-admin.tenants.show', $tenant->id) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                            @lang('tenant::app.super-admin.tenants.cancel')
                        </a>
                        <button
                            type="submit"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800"
                        >
                            @lang('tenant::app.super-admin.tenants.save-changes')
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-admin::layouts>
