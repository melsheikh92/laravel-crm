<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ $invoice->invoice_number }}
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.invoice" />

                <div class="text-xl font-bold dark:text-white">
                    {{ $invoice->invoice_number }}
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <a href="{{ route('admin.billing.invoices.download', $invoice->id) }}" class="secondary-button">
                    @lang('tenant::app.billing.invoices.download')
                </a>
                <a href="{{ route('admin.billing.invoices.index') }}" class="secondary-button">
                    @lang('tenant::app.app.back')
                </a>
            </div>
        </div>

        <!-- Invoice Details -->
        <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            <!-- Invoice Header -->
            <div class="mb-6 flex items-center justify-between border-b border-gray-200 pb-6 dark:border-gray-800">
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.billing.invoices.invoice-number')
                    </div>
                    <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $invoice->invoice_number }}
                    </div>
                </div>
                <div class="text-right">
                    <span class="rounded-full px-4 py-2 text-sm font-medium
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
                </div>
            </div>

            <!-- Invoice Info Grid -->
            <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.billing.invoices.date')
                    </div>
                    <div class="mt-1 text-base text-gray-900 dark:text-white">
                        {{ $invoice->created_at->format('M d, Y') }}
                    </div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.billing.invoices.due-date')
                    </div>
                    <div class="mt-1 text-base text-gray-900 dark:text-white">
                        @if($invoice->due_date)
                            {{ $invoice->due_date->format('M d, Y') }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                @if($invoice->subscription && $invoice->subscription->plan)
                    <div>
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.billing.subscription')
                        </div>
                        <div class="mt-1 text-base text-gray-900 dark:text-white">
                            {{ $invoice->subscription->plan->name }}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Line Items -->
            <div class="mb-8">
                <h3 class="mb-4 text-sm font-medium text-gray-900 dark:text-white">
                    @lang('tenant::app.billing.invoices.items')
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.app.description')
                                </th>
                                <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.app.quantity')
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.app.unit-price')
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.tax')
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                                    @lang('tenant::app.billing.invoices.amount')
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($invoice->items as $item)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $item->description }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-sm text-gray-900 dark:text-white">
                                        {{ $item->quantity }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 dark:text-white">
                                        {{ number_format($item->unit_price, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 dark:text-white">
                                        {{ number_format($item->tax, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-medium text-gray-900 dark:text-white">
                                        {{ number_format($item->total, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Invoice Totals -->
            <div class="flex justify-end">
                <div class="w-full max-w-xs">
                    <div class="flex justify-between border-b border-gray-200 pb-2 dark:border-gray-800">
                        <span class="text-sm text-gray-600 dark:text-gray-400">
                            @lang('tenant::app.billing.invoices.subtotal')
                        </span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">
                            {{ number_format($invoice->subtotal, 2) }} {{ $invoice->currency }}
                        </span>
                    </div>
                    @if($invoice->tax_amount > 0)
                        <div class="mt-2 flex justify-between border-b border-gray-200 pb-2 dark:border-gray-800">
                            <span class="text-sm text-gray-600 dark:text-gray-400">
                                @lang('tenant::app.billing.invoices.tax')
                            </span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">
                                {{ number_format($invoice->tax_amount, 2) }} {{ $invoice->currency }}
                            </span>
                        </div>
                    @endif
                    <div class="mt-4 flex justify-between">
                        <span class="text-base font-semibold text-gray-900 dark:text-white">
                            @lang('tenant::app.billing.invoices.total')
                        </span>
                        <span class="text-base font-bold text-gray-900 dark:text-white">
                            {{ number_format($invoice->total, 2) }} {{ $invoice->currency }}
                        </span>
                    </div>
                </div>
            </div>

            @if($invoice->notes)
                <div class="mt-8 border-t border-gray-200 pt-6 dark:border-gray-800">
                    <h3 class="mb-2 text-sm font-medium text-gray-900 dark:text-white">
                        @lang('tenant::app.app.notes')
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ $invoice->notes }}
                    </p>
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
