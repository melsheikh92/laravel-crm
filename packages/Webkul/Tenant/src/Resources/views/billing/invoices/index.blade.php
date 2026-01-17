<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.billing.invoices.title')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.invoices" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.billing.invoices.title')
                </div>
            </div>
        </div>

        <!-- Invoices Table -->
        <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            @if($invoices->count() > 0)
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
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.app.actions')
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($invoices as $invoice)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <a href="{{ route('admin.billing.invoices.show', $invoice->id) }}" class="font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                            {{ $invoice->invoice_number }}
                                        </a>
                                        @if($invoice->subscription && $invoice->subscription->plan)
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ $invoice->subscription->plan->name }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $invoice->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        @if($invoice->due_date)
                                            {{ $invoice->due_date->format('M d, Y') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ number_format($invoice->total, 2) }} {{ $invoice->currency }}
                                        </div>
                                        @if($invoice->tax_amount > 0)
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                @lang('tenant::app.billing.invoices.tax') : {{ number_format($invoice->tax_amount, 2) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="rounded-full px-3 py-1 text-xs font-medium
                                            @if($invoice->status === 'paid') bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-300
                                            @elseif($invoice->status === 'pending') bg-yellow-100 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-300
                                            @elseif($invoice->status === 'failed') bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-300
                                            @elseif($invoice->status === 'draft') bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300
                                            @else bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif">
                                            @if($invoice->status === 'paid' && $invoice->paid_at)
                                                @lang('tenant::app.billing.invoices.paid-on', ['date' => $invoice->paid_at->format('M d, Y')])
                                            @else
                                                @lang('tenant::app.billing.invoices.' . $invoice->status)
                                            @endif
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.billing.invoices.show', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                                @lang('tenant::app.billing.invoices.view')
                                            </a>
                                            <span class="text-gray-300 dark:text-gray-700">|</span>
                                            <a href="{{ route('admin.billing.invoices.download', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                                @lang('tenant::app.billing.invoices.download')
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($invoices->hasPages())
                    <div class="border-t border-gray-200 bg-gray-50 px-6 py-3 dark:border-gray-800 dark:bg-gray-800">
                        {{ $invoices->appends(request()->query())->links() }}
                    </div>
                @endif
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
