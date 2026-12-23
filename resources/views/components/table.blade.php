@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]']) }}>
    <table class="min-w-full divide-y divide-gray-200/80 text-left text-sm">
        @if (count($headers) > 0)
            <thead class="sticky top-0 z-10 bg-slate-50/95 text-xs font-semibold text-slate-500 backdrop-blur-xs">
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap {{ $header === 'Aksi' ? 'text-right' : '' }}">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @elseif (isset($head))
            <thead class="sticky top-0 z-10 bg-slate-50/95 text-xs font-semibold text-slate-500 backdrop-blur-xs">
                {{ $head }}
            </thead>
        @endif

        <tbody class="divide-y divide-gray-100 bg-white">
            {{ $slot }}
        </tbody>
    </table>
</div>
