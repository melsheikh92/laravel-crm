<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('tenant::app.branding.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="settings.branding" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('tenant::app.branding.title')
                </div>

                <div class="text-sm text-gray-600 dark:text-gray-400">
                    @lang('tenant::app.branding.description')
                </div>
            </div>
        </div>

        <!-- Branding Settings Form -->
        <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            <form
                id="branding-form"
                method="POST"
                action="{{ route('admin.tenant.branding.update') }}"
                enctype="multipart/form-data"
            >
                @method('PUT')
                @csrf

                <div class="space-y-6">
                    <!-- Logo Section -->
                    <div class="border-b border-gray-200 pb-6 dark:border-gray-700">
                        <h3 class="text-lg font-semibold dark:text-white">
                            @lang('tenant::app.branding.logo')
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.branding.logo-help')
                        </p>

                        <div class="mt-4">
                            @if($branding['logo'])
                                <div class="flex items-center gap-4">
                                    <div class="h-16 w-32 overflow-hidden rounded border border-gray-200 dark:border-gray-700">
                                        <img
                                            src="{{ Storage::url($branding['logo']) }}"
                                            alt="@lang('tenant::app.branding.current-logo')"
                                            class="h-full w-full object-contain"
                                        >
                                    </div>
                                    <div>
                                        <label class="inline-flex cursor-pointer items-center gap-2">
                                            <input
                                                type="checkbox"
                                                name="remove_logo"
                                                value="1"
                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800"
                                            >
                                            <span class="text-sm text-gray-700 dark:text-gray-300">
                                                @lang('tenant::app.branding.remove-logo')
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-4">
                                    <div class="flex h-16 w-32 items-center justify-center rounded border border-dashed border-gray-300 bg-gray-50 dark:border-gray-600 dark:bg-gray-800">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            @lang('tenant::app.branding.no-logo')
                                        </span>
                                    </div>
                                </div>
                            @endif

                            <div class="mt-4">
                                <label class="primary-button cursor-pointer">
                                    <span>@lang('tenant::app.branding.upload-logo')</span>
                                    <input
                                        type="file"
                                        name="logo"
                                        accept="image/jpeg,image/jpg,image/png,image/webp,image/svg+xml"
                                        class="hidden"
                                        onchange="previewLogo(this)"
                                    >
                                </label>
                                <div id="logo-preview" class="mt-2 hidden">
                                    <img src="" alt="Logo Preview" class="h-16 w-32 object-contain">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Favicon Section -->
                    <div class="border-b border-gray-200 pb-6 dark:border-gray-700">
                        <h3 class="text-lg font-semibold dark:text-white">
                            @lang('tenant::app.branding.favicon')
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.branding.favicon-help')
                        </p>

                        <div class="mt-4">
                            @if($branding['favicon'])
                                <div class="flex items-center gap-4">
                                    <div class="h-8 w-8 overflow-hidden rounded border border-gray-200 dark:border-gray-700">
                                        <img
                                            src="{{ Storage::url($branding['favicon']) }}"
                                            alt="@lang('tenant::app.branding.current-favicon')"
                                            class="h-full w-full object-contain"
                                        >
                                    </div>
                                    <div>
                                        <label class="inline-flex cursor-pointer items-center gap-2">
                                            <input
                                                type="checkbox"
                                                name="remove_favicon"
                                                value="1"
                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800"
                                            >
                                            <span class="text-sm text-gray-700 dark:text-gray-300">
                                                @lang('tenant::app.branding.remove-favicon')
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-4">
                                    <div class="flex h-8 w-8 items-center justify-center rounded border border-dashed border-gray-300 bg-gray-50 dark:border-gray-600 dark:bg-gray-800">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            @lang('tenant::app.branding.no-favicon')
                                        </span>
                                    </div>
                                </div>
                            @endif

                            <div class="mt-4">
                                <label class="primary-button cursor-pointer">
                                    <span>@lang('tenant::app.branding.upload-favicon')</span>
                                    <input
                                        type="file"
                                        name="favicon"
                                        accept="image/vnd.microsoft.icon,image/png,image/jpeg,image/jpg,image/webp"
                                        class="hidden"
                                        onchange="previewFavicon(this)"
                                    >
                                </label>
                                <div id="favicon-preview" class="mt-2 hidden">
                                    <img src="" alt="Favicon Preview" class="h-8 w-8 object-contain">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Company Information Section -->
                    <div class="border-b border-gray-200 pb-6 dark:border-gray-700">
                        <h3 class="text-lg font-semibold dark:text-white">
                            @lang('tenant::app.branding.company-name')
                        </h3>

                        <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Company Name -->
                            <div>
                                <label
                                    for="name"
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    @lang('tenant::app.branding.company-name')
                                </label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    value="{{ old('name', $branding['name'] ?? '') }}"
                                    placeholder="@lang('tenant::app.branding.company-name-placeholder')"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                >
                            </div>

                            <!-- Tagline -->
                            <div>
                                <label
                                    for="tagline"
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    @lang('tenant::app.branding.tagline')
                                </label>
                                <input
                                    type="text"
                                    id="tagline"
                                    name="tagline"
                                    value="{{ old('tagline', $branding['tagline'] ?? '') }}"
                                    placeholder="@lang('tenant::app.branding.tagline-placeholder')"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Color Scheme Section -->
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">
                            @lang('tenant::app.branding.primary-color')
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @lang('tenant::app.branding.primary-color-help')
                        </p>

                        <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Primary Color -->
                            <div>
                                <label
                                    for="primary_color"
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    @lang('tenant::app.branding.primary-color')
                                </label>
                                <div class="flex items-center gap-3">
                                    <input
                                        type="color"
                                        id="primary_color_picker"
                                        value="{{ old('primary_color', $branding['primary_color'] ?? '#4F46E5') }}"
                                        class="h-10 w-16 rounded border border-gray-300 dark:border-gray-600"
                                        onchange="updateColorInput('primary_color', this.value)"
                                    >
                                    <input
                                        type="text"
                                        id="primary_color"
                                        name="primary_color"
                                        value="{{ old('primary_color', $branding['primary_color'] ?? '#4F46E5') }}"
                                        placeholder="#4F46E5"
                                        pattern="^#[0-9A-Fa-f]{6}$"
                                        class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                        onchange="updateColorPicker('primary_color_picker', this.value)"
                                    >
                                </div>
                            </div>

                            <!-- Secondary Color -->
                            <div>
                                <label
                                    for="secondary_color"
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    @lang('tenant::app.branding.secondary-color')
                                </label>
                                <div class="flex items-center gap-3">
                                    <input
                                        type="color"
                                        id="secondary_color_picker"
                                        value="{{ old('secondary_color', $branding['secondary_color'] ?? '#10B981') }}"
                                        class="h-10 w-16 rounded border border-gray-300 dark:border-gray-600"
                                        onchange="updateColorInput('secondary_color', this.value)"
                                    >
                                    <input
                                        type="text"
                                        id="secondary_color"
                                        name="secondary_color"
                                        value="{{ old('secondary_color', $branding['secondary_color'] ?? '#10B981') }}"
                                        placeholder="#10B981"
                                        pattern="^#[0-9A-Fa-f]{6}$"
                                        class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                        onchange="updateColorPicker('secondary_color_picker', this.value)"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="mt-8 flex justify-end gap-3 border-t border-gray-200 pt-6 dark:border-gray-700">
                    <a
                        href="{{ route('admin.settings.index') }}"
                        class="secondary-button"
                    >
                        @lang('tenant::app.branding.cancel')
                    </a>
                    <button
                        type="submit"
                        class="primary-button"
                        onclick="submitBrandingForm(event)"
                    >
                        @lang('tenant::app.branding.save')
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewLogo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('logo-preview');
                    preview.querySelector('img').src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewFavicon(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('favicon-preview');
                    preview.querySelector('img').src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function updateColorInput(inputId, color) {
            document.getElementById(inputId).value = color;
        }

        function updateColorPicker(pickerId, color) {
            if (/^#[0-9A-Fa-f]{6}$/.test(color)) {
                document.getElementById(pickerId).value = color;
            }
        }

        function submitBrandingForm(event) {
            event.preventDefault();
            const form = document.getElementById('branding-form');
            const formData = new FormData(form);

            // Remove logo checkbox logic
            if (formData.get('remove_logo')) {
                // Keep the remove_logo field
            } else {
                formData.delete('remove_logo');
            }

            // Remove favicon checkbox logic
            if (formData.get('remove_favicon')) {
                // Keep the remove_favicon field
            } else {
                formData.delete('remove_favicon');
            }

            fetch(form.action, {
                method: 'PUT',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    window.addFlashMessage('success', data.message);
                    setTimeout(() => {
                        window.location.href = "{{ route('admin.settings.index') }}";
                    }, 1500);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                window.addFlashMessage('error', '@lang('tenant::app.branding.update-failed')');
            });
        }
    </script>
</x-admin::layouts>
