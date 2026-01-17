<x-admin::layouts>
    <x-slot:title>
        @lang('tenant::app.super-admin.tenants.title')
    </x-slot>

    <div class="mb-5 flex items-center justify-between gap-4 max-sm:flex-wrap">
        <div class="grid gap-1.5">
            <p class="text-2xl font-semibold dark:text-white">
                @lang('tenant::app.super-admin.tenants.title')
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.super-admin.tenants.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800">
                @lang('tenant::app.super-admin.tenants.create-tenant')
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="mb-6 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
        <form method="GET" action="{{ route('admin.super-admin.tenants.index') }}" class="flex flex-wrap items-end gap-4">
            <!-- Search Input -->
            <div class="flex-1 min-w-[200px]">
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    @lang('tenant::app.super-admin.tenants.search-label')
                </label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="@lang('tenant::app.super-admin.tenants.search-placeholder')"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                >
            </div>

            <!-- Status Filter -->
            <div class="w-full sm:w-auto">
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    @lang('tenant::app.super-admin.tenants.status-filter-label')
                </label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                >
                    <option value="">@lang('tenant::app.super-admin.tenants.status-all')</option>
                    <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>
                        @lang('tenant::app.super-admin.tenants.active')
                    </option>
                    <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>
                        @lang('tenant::app.super-admin.tenants.inactive')
                    </option>
                </select>
            </div>

            <!-- Sort By -->
            <div class="w-full sm:w-auto">
                <label for="order_by" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    @lang('tenant::app.super-admin.tenants.sort-by-label')
                </label>
                <select
                    id="order_by"
                    name="order_by"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                >
                    <option value="created_at" {{ ($filters['order_by'] ?? 'created_at') === 'created_at' ? 'selected' : '' }}>
                        @lang('tenant::app.super-admin.tenants.sort-created')
                    </option>
                    <option value="name" {{ ($filters['order_by'] ?? '') === 'name' ? 'selected' : '' }}>
                        @lang('tenant::app.super-admin.tenants.name')
                    </option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex gap-2">
                <button
                    type="submit"
                    class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:bg-blue-700 dark:hover:bg-blue-800"
                >
                    @lang('tenant::app.super-admin.tenants.filter-btn')
                </button>

                @if(!empty($filters['search']) || !empty($filters['status']))
                    <a
                        href="{{ route('admin.super-admin.tenants.index') }}"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        @lang('tenant::app.super-admin.tenants.clear-btn')
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Active Filters Display -->
    @if(!empty($filters['search']) || !empty($filters['status']))
        <div class="mb-4 flex flex-wrap gap-2">
            @if(!empty($filters['search']))
                <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-sm text-blue-800 dark:bg-blue-900 dark:text-blue-400">
                    @lang('tenant::app.super-admin.tenants.search-label'): {{ $filters['search'] }}
                    <a href="{{ request()->fullUrlWithQuery(['search' => null, 'page' => null]) }}" class="hover:text-blue-600 dark:hover:text-blue-300">&times;</a>
                </span>
            @endif

            @if(!empty($filters['status']))
                <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-sm text-blue-800 dark:bg-blue-900 dark:text-blue-400">
                    @lang('tenant::app.super-admin.tenants.status-filter-label'):
                    @if($filters['status'] === 'active')
                        @lang('tenant::app.super-admin.tenants.active')
                    @else
                        @lang('tenant::app.super-admin.tenants.inactive')
                    @endif
                    <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="hover:text-blue-600 dark:hover:text-blue-300">&times;</a>
                </span>
            @endif
        </div>
    @endif

    <!-- Results Count -->
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        @lang('tenant::app.super-admin.tenants.showing-results', ['from' => $tenants->firstItem(), 'to' => $tenants->lastItem(), 'total' => $tenants->total()])
    </div>

    <!-- Tenants Table -->
    <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.super-admin.tenants.name')
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.super-admin.tenants.domain')
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.super-admin.tenants.status')
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.super-admin.tenants.created-at')
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.super-admin.tenants.actions')
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                    @forelse($tenants as $tenant)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $tenant->name }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    ID: {{ $tenant->id }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white">
                                    {{ $tenant->domain ?? $tenant->subdomain }}
                                </div>
                                @if($tenant->domain && $tenant->subdomain)
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $tenant->subdomain }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if($tenant->is_active)
                                    <span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-semibold leading-5 text-green-800 dark:bg-green-900 dark:text-green-400">
                                        @lang('tenant::app.super-admin.tenants.active')
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-100 px-2 py-1 text-xs font-semibold leading-5 text-red-800 dark:bg-red-900 dark:text-red-400">
                                        @lang('tenant::app.super-admin.tenants.inactive')
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                <div>{{ $tenant->created_at->format('M d, Y') }}</div>
                                <div class="text-xs">{{ $tenant->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- View Button -->
                                    <a
                                        href="{{ route('admin.super-admin.tenants.show', $tenant->id) }}"
                                        class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300"
                                        title="@lang('tenant::app.super-admin.tenants.view')"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    <!-- Activate/Deactivate Button -->
                                    @if($tenant->is_active)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.super-admin.tenants.deactivate', $tenant->id) }}"
                                            class="inline"
                                            onsubmit="return confirm('@lang('tenant::app.super-admin.tenants.confirm-deactivate')');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="text-orange-600 hover:text-orange-900 dark:text-orange-400 dark:hover:text-orange-300"
                                                title="@lang('tenant::app.super-admin.tenants.deactivate')"
                                            >
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <form
                                            method="POST"
                                            action="{{ route('admin.super-admin.tenants.activate', $tenant->id) }}"
                                            class="inline"
                                            onsubmit="return confirm('@lang('tenant::app.super-admin.tenants.confirm-activate')');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300"
                                                title="@lang('tenant::app.super-admin.tenants.activate')"
                                            >
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Switch to Tenant Button -->
                                    <a
                                        href="{{ request()->fullUrlWithQuery(['switch_tenant' => $tenant->id]) }}"
                                        class="text-purple-600 hover:text-purple-900 dark:text-purple-400 dark:hover:text-purple-300"
                                        title="@lang('tenant::app.super-admin.tenants.switch-to-tenant')"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.super-admin.tenants.no-tenants')
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
            <div class="border-t border-gray-200 bg-white px-6 py-4 dark:border-gray-700 dark:bg-gray-800">
                {{ $tenants->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</x-admin::layouts>
