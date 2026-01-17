<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.billing.payment-methods.title')
    </x-slot:title>

    <div class="flex flex-col gap-4">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="tenant.payment-methods" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.billing.payment-methods.title')
                </div>
            </div>

            <button
                type="button"
                onclick="showAddPaymentMethodModal()"
                class="primary-button"
            >
                @lang('tenant::app.billing.payment-methods.add-new')
            </button>
        </div>

        <!-- Payment Methods List -->
        <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            @if($paymentMethods->count() > 0)
                <div class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($paymentMethods as $paymentMethod)
                        <div class="flex items-center justify-between p-6 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <div class="flex items-center gap-4">
                                <!-- Card Icon -->
                                <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900/20">
                                    @if($paymentMethod->type === 'card')
                                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                        </svg>
                                    @elseif($paymentMethod->type === 'paypal_account')
                                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.946 5.05-4.327 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-.013.076-.026.175-.041.254-.93 5.05-4.29 6.797-8.597 6.797H9.781c-.524 0-.968.382-1.05.9l-1.376 8.747H3.213a.641.641 0 0 1-.632-.74L6.266.901C6.348.382 6.796 0 7.32 0h7.46c1.48 0 2.672.322 3.553.899-1.234 2.527-.906 5.972-.11 6.018z"/>
                                        </svg>
                                    @else
                                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                        </svg>
                                    @endif
                                </div>

                                <!-- Payment Method Details -->
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-base font-medium text-gray-900 dark:text-white">
                                            {{ $paymentMethod->getDisplayLabel() }}
                                        </span>
                                        @if($paymentMethod->isDefault())
                                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/20 dark:text-green-300">
                                                @lang('tenant::app.billing.payment-methods.default-badge')
                                            </span>
                                        @endif
                                        @if($paymentMethod->isExpired())
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/20 dark:text-red-300">
                                                @lang('tenant::app.app.expired')
                                            </span>
                                        @endif
                                    </div>
                                    @if($paymentMethod->type === 'card' && $paymentMethod->expiry_month && $paymentMethod->expiry_year)
                                        <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            @lang('tenant::app.billing.payment-methods.expires', [
                                                'month' => str_pad($paymentMethod->expiry_month, 2, '0', STR_PAD_LEFT),
                                                'year' => substr($paymentMethod->expiry_year, -2)
                                            ])
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center gap-3">
                                @if(!$paymentMethod->isDefault())
                                    <button
                                        type="button"
                                        onclick="setDefaultPaymentMethod({{ $paymentMethod->id }})"
                                        class="text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300"
                                    >
                                        @lang('tenant::app.billing.payment-methods.set-default')
                                    </button>
                                    <span class="text-gray-300 dark:text-gray-700">|</span>
                                @endif
                                <button
                                    type="button"
                                    onclick="removePaymentMethod({{ $paymentMethod->id }})"
                                    class="text-sm text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                >
                                    @lang('tenant::app.billing.payment-methods.remove')
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    <div class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        @lang('tenant::app.billing.payment-methods.no-payment-methods')
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Add Payment Method Modal -->
    <div id="addPaymentMethodModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="flex min-h-screen items-center justify-center px-4">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75" onclick="hideAddPaymentMethodModal()"></div>
            <div class="relative z-10 w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-900">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        @lang('tenant::app.billing.payment-methods.add-new')
                    </h3>
                </div>

                <form id="addPaymentMethodForm" onsubmit="addPaymentMethod(event)">
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            @lang('tenant::app.payment-gateway')
                        </label>
                        <select
                            name="gateway_type"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-gray-800"
                            required
                        >
                            <option value="">@lang('tenant::app.app.select')</option>
                            <option value="stripe">@lang('tenant::app.billing.gateway.stripe')</option>
                            <option value="paypal">@lang('tenant::app.billing.gateway.paypal')</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            @lang('tenant::app.billing.payment-methods.card-number')
                        </label>
                        <input
                            type="text"
                            name="card_number"
                            placeholder="4242 4242 4242 4242"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-gray-800"
                            required
                        />
                    </div>

                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            @lang('tenant::app.billing.payment-methods.cardholder-name')
                        </label>
                        <input
                            type="text"
                            name="cardholder_name"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-gray-800"
                            required
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="mb-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                @lang('tenant::app.billing.payment-methods.expiry-date')
                            </label>
                            <input
                                type="text"
                                name="expiry"
                                placeholder="MM/YY"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-gray-800"
                                required
                            />
                        </div>
                        <div class="mb-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                @lang('tenant::app.billing.payment-methods.cvc')
                            </label>
                            <input
                                type="text"
                                name="cvc"
                                placeholder="123"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-gray-800"
                                required
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button
                            type="button"
                            onclick="hideAddPaymentMethodModal()"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            @lang('tenant::app.app.cancel')
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                        >
                            @lang('tenant::app.app.add')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showAddPaymentMethodModal() {
            document.getElementById('addPaymentMethodModal').classList.remove('hidden');
        }

        function hideAddPaymentMethodModal() {
            document.getElementById('addPaymentMethodModal').classList.add('hidden');
        }

        function addPaymentMethod(event) {
            event.preventDefault();

            const form = event.target;
            const formData = new FormData(form);
            const paymentMethodData = {
                card_number: formData.get('card_number'),
                cardholder_name: formData.get('cardholder_name'),
                expiry: formData.get('expiry'),
                cvc: formData.get('cvc')
            };

            fetch('{{ route('admin.billing.payment-methods.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    gateway_type: formData.get('gateway_type'),
                    payment_method_data: paymentMethodData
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

        function setDefaultPaymentMethod(id) {
            if (confirm('@lang('tenant::app.billing.payment-methods.set-default')?')) {
                fetch(`{{ route('admin.billing.payment-methods.set-default', ['id' => '']) }}${id}`, {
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

        function removePaymentMethod(id) {
            if (confirm('@lang('tenant::app.billing.payment-methods.remove-confirm')')) {
                fetch(`{{ route('admin.billing.payment-methods.destroy', ['id' => '']) }}${id}`, {
                    method: 'DELETE',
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
