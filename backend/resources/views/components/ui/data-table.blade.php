@props(['columns', 'rows' => [], 'caption'])
{{-- Lisan v2 data table (teacher / embassy portals, flat). Props: columns = ['Student', 'Level', ...] (header cells, uppercase 12px, scope=col), rows = [['Amina K.', '4', ...]] (plain text cells),
     caption (REQUIRED, screen-reader name). The slot may add extra <tr><td class="border-b border-line p-3">..</td></tr> rows (e.g. with chips).
     Scrolls sideways inside its own focusable wrapper on narrow screens, so the page never scrolls horizontally. --}}
<div role="region" tabindex="0" aria-label="{{ $caption }}" {{ $attributes->class('overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper') }}>
    <table class="w-full border-collapse text-[14px]">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th scope="col" class="whitespace-nowrap border-b border-line p-3 text-start text-[12px] leading-[1.2] font-semibold tracking-[0.05em] text-ink2 uppercase">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="[&>tr:last-child>td]:border-b-0">
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td class="border-b border-line p-3 align-middle">{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
            {{ $slot }}
        </tbody>
    </table>
</div>
