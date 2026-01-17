<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.billing.title')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.billing" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.billing.title')
                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">
                    @lang('tenant::app.billing.title')
                </div>
            </div>
        </div>

        <!-- Subscription Summary -->
        @if($subscription)
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between">
                    <div class="text-lg font-semibold dark:text-white">
                        @lang('tenant::app.billing.subscription.current-plan')
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-3 py-1 text-xs font-medium
                            @if($subscription->status === 'active') bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-300
                            @elseif($subscription->status === 'trial') bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300
                            @elseif($subscription->status === 'cancelled') bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-300
                            @elseif($subscription->status === 'expired') bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300
                            @else bg-yellow-100 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-300 @endif">
                            @lang('tenant::app.billing.subscription.' . $subscription->status)
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.usage.plan-name')
                        </div>
                        <div class="text-lg font-semibold dark:text-white">
                            {{ $subscription->plan->name }}
                        </div>
                    </div>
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
                </div>

                @if($subscription->isOnTrial())
                    <div class="mt-4 rounded-md bg-blue-50 p-3 text-sm text-blue-700 dark:bg-blue-900/20 dark:text-blue-300">
                        @lang('tenant::app.billing.subscription.trial-ends-on', ['date' => $subscription->trial_ends_at->format('M d, Y')])
                    </div>
                @elseif($subscription->status === 'active' && $subscription->ends_at)
                    <div class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                        @lang('tenant::app.billing.subscription.renews-on', ['date' => $subscription->ends_at->format('M d, Y')])
                    </div>
                @endif

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('admin.billing.subscription.plans') }}" class="primary-button">
                        @lang('tenant::app.billing.subscription.change-plan')
                    </a>
                </div>
            </div>
        @else
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-6 dark:border-yellow-800 dark:bg-yellow-900/20">
                <div class="font-semibold text-yellow-800 dark:text-yellow-300">
                    @lang('tenant::app.usage.no-plan-title')
                </div>
                <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-400">
                    @lang('tenant::app.usage.no-plan-description')
                </div>
                <a href="{{ route('admin.billing.subscription.plans') }}" class="mt-4 inline-block primary-button">
                    @lang('tenant::app.usage.choose-plan-btn')
                </a>
            </div>
        @endif

        <!-- Billing Summary Stats -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.billing.invoices.paid')
                        </div>
                        <div class="mt-2 text-2xl font-bold dark:text-white">
                            {{ number_format($totalPaid, 2) }}
                        </div>
                    </div>
                    <div class="rounded-full bg-green-100 p-3 dark:bg-green-900/20">
                        <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.billing.invoices.payment-pending')
                        </div>
                        <div class="mt-2 text-2xl font-bold dark:text-white">
                            {{ number_format($pendingAmount, 2) }}
                        </div>
                    </div>
                    <div class="rounded-full bg-yellow-100 p-3 dark:bg-yellow-900/20">
                        <svg class="h-6 w-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.billing.payment-methods.title')
                        </div>
                        <div class="mt-2 text-2xl font-bold dark:text-white">
                            {{ $paymentMethods->count() }}
                        </div>
                    </div>
                    <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900/20">
                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <a href="{{ route('admin.billing.invoices.index') }}" class="rounded-lg border border-gray-200 bg-white p-6 transition hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-4">
                    <div class="rounded-full bg-purple-100 p-3 dark:bg-purple-900/20">
                        <svg class="h-6 w-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="font-semibold dark:text-white">
                            @lang('tenant::app.billing.invoices.title')
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $recentInvoices->count() }} @lang('tenant::app.billing.invoices.title')
                        </div>
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.billing.payment-methods.index') }}" class="rounded-lg border border-gray-200 bg-white p-6 transition hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-4">
                    <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900/20">
                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                    <div>
                        <div class="font-semibold dark:text-white">
                            @lang('tenant::app.billing.payment-methods.title')
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $paymentMethods->count() }} @lang('tenant::app.billing.payment-methods.title')
                        </div>
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.billing.subscription.index') }}" class="rounded-lg border border-gray-200 bg-white p-6 transition hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-4">
                    <div class="rounded-full bg-green-100 p-3 dark:bg-green-900/20">
                        <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <div>
                        <div class="font-semibold dark:text-white">
                            @lang('tenant::app.billing.subscription')
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            @if($subscription)
                                {{ $subscription->plan->name }}
                            @else
                                @lang('tenant::app.usage.no-plan-title')
                            @endif
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Recent Invoices -->
        <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                <div class="text-lg font-semibold dark:text-white">
                    @lang('tenant::app.billing.invoices.title')
                </div>
                <a href="{{ route('admin.billing.invoices.index') }}" class="text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                    @lang('tenant::app.usage.view-all')
                </a>
            </div>

            @if($recentInvoices->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.invoice-number')
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.date')
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.due-date')
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.amount')
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.status')
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.view')
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($recentInvoices as $invoice)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $invoice->invoice_number }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $invoice->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                        {{ number_format($invoice->total, 2) }} {{ $invoice->currency }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="rounded-full px-3 py-1 text-xs font-medium
                                            @if($invoice->status === 'paid') bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-300
                                            @elseif($invoice->status === 'pending') bg-yellow-100 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-300
                                            @elseif($invoice->status === 'failed') bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-300
                                            @else bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif">
                                            @lang('tenant::app.billing.invoices.' . $invoice->status)
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <a href="{{ route('admin.billing.invoices.show', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                            @lang('tenant::app.billing.invoices.view')
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <div class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.billing.invoices.no-invoices')
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
