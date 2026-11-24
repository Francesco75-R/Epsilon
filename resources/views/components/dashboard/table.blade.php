@props([
    'headers' => [],
])

<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'shell-table-cards w-full text-left border-collapse text-xs']) }}>
        @if(!empty($headers))
            <thead>
                <tr class="client-text-muted uppercase tracking-wider border-b client-border-divider">
                    @foreach($headers as $h)
                        <th class="py-3 px-2.5 font-bold">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y client-border-divider">
            {{ $slot }}
        </tbody>
    </table>
</div>
