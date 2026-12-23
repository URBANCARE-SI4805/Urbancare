@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => null,
    'required' => false,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $fieldValue = $type === 'password' ? '' : old($name, $value);
    $isPassword = $type === 'password';
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="{{ $isPassword ? 'relative' : '' }}">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if (!$isPassword) value="{{ $fieldValue }}" @endif
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
            {{ $attributes->merge([
                'class' => 'min-h-[44px] w-full rounded-xl border bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20 disabled:bg-slate-100 disabled:text-slate-500 '.($isPassword ? 'pr-11 ' : '').($hasError ? 'border-rose-400' : 'border-slate-300'),
            ]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                data-toggle-password="{{ $inputId }}"
                aria-label="Tampilkan kata sandi"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587A3 3 0 0 0 13.413 13.416M9.88 5.09A10.45 10.45 0 0 1 12 4.875c6 0 9.75 7.125 9.75 7.125a18.2 18.2 0 0 1-3.162 4.19M6.228 6.228A18.3 18.3 0 0 0 2.25 12s3.75 7.125 9.75 7.125a10.3 10.3 0 0 0 3.772-.703" />
                </svg>
            </button>
        @endif
    </div>

    @if ($hint && !$hasError)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $inputId }}-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>
    @enderror
</div>

@if ($isPassword)
    @once
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const input = document.getElementById(btn.dataset.togglePassword);
                        if (!input) return;

                        const showing = input.type === 'text';
                        input.type = showing ? 'password' : 'text';
                        btn.setAttribute('aria-pressed', String(!showing));
                        btn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');

                        btn.querySelector('[data-icon-show]')?.classList.toggle('hidden', !showing);
                        btn.querySelector('[data-icon-hide]')?.classList.toggle('hidden', showing);
                    });
                });
            });
        </script>
    @endonce
@endif
