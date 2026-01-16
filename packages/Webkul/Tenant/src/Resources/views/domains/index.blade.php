@extends('admin::layouts.master')

@section('page_title')
    {{ trans('tenant::app.domain.title') }}
@stop

@section('content')
    <div class="content full-page" id="custom-domains-page">
        <div class="page-header">
            <div class="title">
                <h1>{{ trans('tenant::app.domain.title') }}</h1>
                <p>{{ trans('tenant::app.domain.description') }}</p>
            </div>
            <button class="btn btn-primary" @click="showAddDomainModal = true">
                <i class="icon plus-icon"></i>
                {{ trans('tenant::app.domain.add-domain') }}
            </button>
        </div>

        <!-- Domains List -->
        <div class="page-content">
            @if ($domains->isEmpty())
                <div class="empty-state">
                    <i class="icon globe-icon"></i>
                    <h3>{{ trans('tenant::app.domain.no-domains') }}</h3>
                    <p>{{ trans('tenant::app.domain.add-first-domain') }}</p>
                    <button class="btn btn-primary" @click="showAddDomainModal = true">
                        {{ trans('tenant::app.domain.add-domain') }}
                    </button>
                </div>
            @else
                <div class="table">
                    <table>
                        <thead>
                            <tr>
                                <th>{{ trans('tenant::app.domain.domain') }}</th>
                                <th>{{ trans('tenant::app.domain.status') }}</th>
                                <th>{{ trans('tenant::app.domain.ssl-status') }}</th>
                                <th>{{ trans('tenant::app.domain.created-at') }}</th>
                                <th>{{ trans('tenant::app.domain.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($domains as $domain)
                                <tr>
                                    <td>
                                        <div class="domain-info">
                                            <span class="domain-name">{{ $domain->domain }}</span>
                                            @if ($domain->is_primary)
                                                <span class="badge badge-primary">{{ trans('tenant::app.domain.primary-domain-badge') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if ($domain->is_verified)
                                            <span class="badge badge-success">
                                                <i class="icon check-icon"></i>
                                                {{ trans('tenant::app.domain.verification-badge') }}
                                            </span>
                                        @else
                                            <span class="badge badge-warning">
                                                <i class="icon alert-icon"></i>
                                                {{ trans('tenant::app.domain.unverified-badge') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($domain->ssl_enabled)
                                            @if ($domain->isSslValid())
                                                <span class="badge badge-success">{{ trans('tenant::app.domain.ssl-valid') }}</span>
                                            @else
                                                <span class="badge badge-error">{{ trans('tenant::app.domain.ssl-expired') }}</span>
                                            @endif
                                        @else
                                            <span class="badge">{{ trans('tenant::app.domain.ssl-none') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $domain->created_at->diffForHumans() }}</td>
                                    <td>
                                        <div class="actions">
                                            @if (!$domain->is_verified)
                                                <button class="btn btn-sm btn-primary"
                                                        @click="verifyDomain({{ $domain->id }})"
                                                        :disabled="verifying === {{ $domain->id }}">
                                                    <i class="icon refresh-icon" :class="{ spinning: verifying === {{ $domain->id }} }"></i>
                                                    {{ trans('tenant::app.domain.verify') }}
                                                </button>
                                            @endif

                                            @if ($domain->is_verified && !$domain->is_primary)
                                                <button class="btn btn-sm"
                                                        @click="setPrimary({{ $domain->id }})">
                                                    {{ trans('tenant::app.domain.set-primary') }}
                                                </button>
                                            @endif

                                            <button class="btn btn-sm btn-secondary"
                                                    @click="checkSsl({{ $domain->id }})">
                                                <i class="icon lock-icon"></i>
                                                {{ trans('tenant::app.domain.check-ssl') }}
                                            </button>

                                            @if (!$domain->is_primary || $domains->count() > 1)
                                                <button class="btn btn-sm btn-danger"
                                                        @click="confirmDelete({{ $domain->id }})">
                                                    <i class="icon trash-icon"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Add Domain Modal -->
        <x-modal :show="showAddDomainModal" @close="showAddDomainModal = false">
            <x-modal-header>{{ trans('tenant::app.domain.add-domain') }}</x-modal-header>

            <x-modal-body>
                <div class="form-group">
                    <label>{{ trans('tenant::app.domain.domain') }}</label>
                    <input type="text"
                           v-model="newDomain.domain"
                           :placeholder="trans('tenant::app.domain.domain-placeholder')"
                           class="control"
                           @keyup.enter="addDomain">
                </div>

                <div class="form-group">
                    <label>{{ trans('tenant::app.domain.verification-method') }}</label>
                    <select v-model="newDomain.verification_method" class="control">
                        <option value="dns">{{ trans('tenant::app.domain.verification-method-dns') }}</option>
                        <option value="http">{{ trans('tenant::app.domain.verification-method-http') }}</option>
                    </select>
                </div>

                <div class="alert alert-info">
                    <i class="icon info-icon"></i>
                    <strong>{{ trans('tenant::app.domain.ssl-requirements-title') }}</strong>
                    <ul>
                        <li>{{ trans('tenant::app.domain.ssl-req-1') }}</li>
                        <li>{{ trans('tenant::app.domain.ssl-req-2') }}</li>
                        <li>{{ trans('tenant::app.domain.ssl-req-3') }}</li>
                        <li>{{ trans('tenant::app.domain.ssl-req-4') }}</li>
                    </ul>
                    <p>{{ trans('tenant::app.domain.ssl-help') }}</p>
                </div>
            </x-modal-body>

            <x-modal-footer>
                <button class="btn btn-secondary" @click="showAddDomainModal = false">
                    {{ trans('tenant::app.branding.cancel') }}
                </button>
                <button class="btn btn-primary" @click="addDomain" :disabled="adding">
                    <span v-if="adding">{{ trans('tenant::app.domain.verifying') }}</span>
                    <span v-else>{{ trans('tenant::app.domain.add-domain') }}</span>
                </button>
            </x-modal-footer>
        </x-modal>

        <!-- Verification Instructions Modal -->
        <x-modal :show="showVerificationModal" @close="showVerificationModal = false">
            <x-modal-header>{{ trans('tenant::app.domain.verification-instructions') }}</x-modal-header>

            <x-modal-body>
                <div class="domain-verification-details">
                    <div class="verification-domain">
                        <strong>{{ trans('tenant::app.domain.domain') }}:</strong>
                        <span>{{ verificationDetails.domain }}</span>
                    </div>

                    <div class="verification-token">
                        <strong>{{ trans('tenant::app.domain.verification-token') }}:</strong>
                        <code>{{ verificationDetails.token }}</code>
                        <button class="btn btn-sm" @click="copyToken">
                            <i class="icon clipboard-icon"></i>
                            {{ copied ? trans('tenant::app.domain.dns-record-copied') : 'Copy' }}
                        </button>
                    </div>

                    @if ($verificationDetails.method === 'dns')
                        <div class="dns-instructions">
                            <h4>{{ trans('tenant::app.domain.dns-instructions') }}</h4>
                            <div class="dns-record">
                                <div class="dns-field">
                                    <strong>{{ trans('tenant::app.domain.dns-verification-name') }}:</strong>
                                    <code>@</code>
                                </div>
                                <div class="dns-field">
                                    <strong>{{ trans('tenant::app.domain.dns-verification-type') }}:</strong>
                                    <code>TXT</code>
                                </div>
                                <div class="dns-field">
                                    <strong>{{ trans('tenant::app.domain.dns-verification-value') }}:</strong>
                                    <code class="token-code">{{ verificationDetails.token }}</code>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="http-instructions">
                            <h4>{{ trans('tenant::app.domain.http-instructions') }}</h4>
                            <div class="http-verification">
                                <div class="http-field">
                                    <strong>{{ trans('tenant::app.domain.http-verification-url') }}:</strong>
                                    <code>{{ verificationDetails.url }}</code>
                                </div>
                                <div class="http-field">
                                    <strong>{{ trans('tenant::app.domain.http-verification-content') }}:</strong>
                                    <code>{{ verificationDetails.token }}</code>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="alert alert-warning">
                        <i class="icon alert-icon"></i>
                        <strong>{{ trans('tenant::app.domain.verification-instructions') }}</strong>
                        <p>@if ($verificationDetails.method === 'dns')
                            {{ trans('tenant::app.domain.dns-instructions') }}
                        @else
                            {{ trans('tenant::app.domain.http-instructions') }}
                        @endif</p>
                    </div>
                </div>
            </x-modal-body>

            <x-modal-footer>
                <button class="btn btn-secondary" @click="showVerificationModal = false">
                    {{ trans('tenant::app.branding.cancel') }}
                </button>
                <button class="btn btn-primary" @click="verifyNow">
                    <i class="icon check-icon"></i>
                    {{ trans('tenant::app.domain.verify') }}
                </button>
            </x-modal-footer>
        </x-modal>
    </div>

    <style>
        .domain-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .domain-name {
            font-weight: 600;
        }
        .domain-verification-details {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .verification-domain,
        .verification-token {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .verification-token {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }
        .verification-token code {
            flex: 1;
            padding: 0.5rem;
            background: #f5f5f5;
            border-radius: 4px;
            word-break: break-all;
        }
        .dns-instructions,
        .http-instructions {
            margin-top: 1rem;
        }
        .dns-record,
        .http-verification {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1rem;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .dns-field,
        .http-field {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .token-code {
            word-break: break-all;
            font-size: 0.875rem;
        }
        .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        .empty-state i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        .spinning {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
@stop

@push('scripts')
    <script>
        const { createApp, ref, reactive } = Vue;

        createApp({
            setup() {
                const showAddDomainModal = ref(false);
                const showVerificationModal = ref(false);
                const adding = ref(false);
                const verifying = ref(null);
                const copied = ref(false);

                const newDomain = reactive({
                    domain: '',
                    verification_method: 'dns'
                });

                const verificationDetails = reactive({
                    domain: '',
                    token: '',
                    method: 'dns',
                    url: '',
                    id: null
                });

                const addDomain = async () => {
                    if (!newDomain.domain) {
                        alert('{{ trans('tenant::app.domain.validation-failed') }}');
                        return;
                    }

                    adding.value = true;

                    try {
                        const response = await fetch('{{ route('admin.tenant.domains.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(newDomain)
                        });

                        const data = await response.json();

                        if (response.ok) {
                            verificationDetails.domain = data.data.domain;
                            verificationDetails.token = data.data.verification_token;
                            verificationDetails.method = data.data.verification_method;
                            verificationDetails.id = data.data.id;
                            verificationDetails.url = data.data.http_url;

                            showAddDomainModal.value = false;
                            showVerificationModal.value = true;

                            newDomain.domain = '';
                            newDomain.verification_method = 'dns';

                            window.location.reload();
                        } else {
                            alert(data.message || '{{ trans('tenant::app.domain.validation-failed') }}');
                        }
                    } catch (error) {
                        console.error(error);
                        alert('{{ trans('tenant::app.domain.validation-failed') }}');
                    } finally {
                        adding.value = false;
                    }
                };

                const verifyDomain = async (id) => {
                    verifying.value = id;

                    try {
                        const response = await fetch(`{{ route('admin.tenant.domains.verify', ['id' => '']) }}${id}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();

                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert(data.message || '{{ trans('tenant::app.domain.verification-failed') }}');
                        }
                    } catch (error) {
                        console.error(error);
                        alert('{{ trans('tenant::app.domain.verification-failed') }}');
                    } finally {
                        verifying.value = null;
                    }
                };

                const verifyNow = async () => {
                    if (verificationDetails.id) {
                        await verifyDomain(verificationDetails.id);
                        showVerificationModal.value = false;
                    }
                };

                const setPrimary = async (id) => {
                    if (!confirm('{{ trans('tenant::app.domain.set-primary') }}?')) {
                        return;
                    }

                    try {
                        const response = await fetch(`{{ route('admin.tenant.domains.set-primary', ['id' => '']) }}${id}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();

                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert(data.message || '{{ trans('tenant::app.domain.set-primary') }} failed');
                        }
                    } catch (error) {
                        console.error(error);
                        alert('Failed to set primary domain');
                    }
                };

                const checkSsl = async (id) => {
                    try {
                        const response = await fetch(`{{ route('admin.tenant.domains.check-ssl', ['id' => '']) }}${id}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();

                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert(data.message || 'SSL check failed');
                        }
                    } catch (error) {
                        console.error(error);
                        alert('SSL check failed');
                    }
                };

                const confirmDelete = async (id) => {
                    if (!confirm('{{ trans('tenant::app.domain.confirm-delete') }}')) {
                        return;
                    }

                    try {
                        const response = await fetch(`{{ route('admin.tenant.domains.destroy', ['id' => '']) }}${id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();

                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert(data.message || '{{ trans('tenant::app.domain.delete-success') }} failed');
                        }
                    } catch (error) {
                        console.error(error);
                        alert('{{ trans('tenant::app.domain.delete-success') }} failed');
                    }
                };

                const copyToken = () => {
                    navigator.clipboard.writeText(verificationDetails.token);
                    copied.value = true;
                    setTimeout(() => {
                        copied.value = false;
                    }, 2000);
                };

                return {
                    showAddDomainModal,
                    showVerificationModal,
                    adding,
                    verifying,
                    copied,
                    newDomain,
                    verificationDetails,
                    addDomain,
                    verifyDomain,
                    verifyNow,
                    setPrimary,
                    checkSsl,
                    confirmDelete,
                    copyToken
                };
            }
        }).mount('#custom-domains-page');
    </script>
@endpush
