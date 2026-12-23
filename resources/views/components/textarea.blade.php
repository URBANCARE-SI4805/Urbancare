@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
    'required' => false,
    'hint' => null,
])

@php
    $textareaId = $id ?? $name;
    $hasError = $errors->has($name);
    $fieldValue = old($name, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $textareaId }}" class="mb-1.5 block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $textareaId }}-error" @endif
        {{ $attributes->merge([
            'class' => 'min-h-[44px] w-full rounded-xl border bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20 disabled:bg-slate-100 disabled:text-slate-500 '.($hasError ? 'border-rose-400' : 'border-slate-300'),
        ]) }}
    >{{ $fieldValue }}</textarea>

    @if ($hint && !$hasError)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $textareaId }}-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>
    @enderror
</div>
