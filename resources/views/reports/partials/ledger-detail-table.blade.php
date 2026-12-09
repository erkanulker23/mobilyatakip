@php
    $print = $print ?? false;
    // Tedarikçi: eksi = borç. Müşteri: artı = borç.
    $debtIsNegative = (bool) ($debtIsNegative ?? false);
    $balanceClass = function (float $amount) use ($debtIsNegative): string {
        if (abs($amount) < 0.005) {
            return '';
        }
        $isDebt = $debtIsNegative ? $amount < 0 : $amount > 0;

        return $isDebt
            ? 'text-red-600 dark:text-red-400'
            : 'text-emerald-600 dark:text-emerald-400';
    };
    $balanceLabel = function (float $amount) use ($debtIsNegative): string {
        if (abs($amount) < 0.005) {
            return 'Dengede';
        }
        $isDebt = $debtIsNegative ? $amount < 0 : $amount > 0;
        $formatted = number_format(abs($amount), 0, ',', '.') . ' ₺';

        return $isDebt ? ('Borç ' . $formatted) : ('Alacak ' . $formatted);
    };
@endphp
<table class="print-table min-w-full {{ $print ? '' : 'w-full' }}">
    <thead class="{{ $print ? '' : 'bg-slate-50 border-b border-neutral-200' }}">
        <tr>
            <th class="table-th">Tarih</th>
            <th class="table-th">Açıklama</th>
            <th class="table-th text-right">Borç</th>
            <th class="table-th text-right">Alacak</th>
            @if($debtIsNegative)
            <th class="table-th text-right">Önceki</th>
            <th class="table-th text-right">Kalan</th>
            @else
            <th class="table-th text-right">Bakiye</th>
            @endif
        </tr>
    </thead>
    <tbody class="divide-y divide-slate-200">
        @if(($from || $to) && abs((float) $openingBalance) >= 0.005)
        <tr class="{{ $print ? '' : 'bg-amber-50 dark:bg-amber-950/20' }}">
            <td class="table-td">—</td>
            <td class="table-td font-medium">Dönem başı bakiye</td>
            <td class="table-td text-right">—</td>
            <td class="table-td text-right">—</td>
            @if($debtIsNegative)
            <td class="table-td text-right">—</td>
            <td class="table-td text-right font-medium tabular-nums {{ $balanceClass((float) $openingBalance) }}">{{ $balanceLabel((float) $openingBalance) }}</td>
            @else
            <td class="table-td text-right font-medium tabular-nums {{ $balanceClass((float) $openingBalance) }}">{{ number_format($openingBalance, 0, ',', '.') }} ₺</td>
            @endif
        </tr>
        @endif
        @forelse($filteredRows as $r)
        @php
            $isHighlighted = ($highlightRefId ?? null) && ($highlightType ?? null)
                && ($r->refId ?? null) === $highlightRefId
                && ($r->type ?? null) === $highlightType;
            $onceki = (float) ($r->oncekiBakiye ?? (($r->bakiye ?? 0) - (($r->alacak ?? 0) - ($r->borc ?? 0))));
            $kalan = (float) ($r->bakiye ?? 0);
        @endphp
        <tr class="{{ $isHighlighted ? 'bg-emerald-50 dark:bg-emerald-950/20' : '' }}">
            <td class="table-td whitespace-nowrap">{{ $r->date->format('d.m.Y') }}</td>
            <td class="table-td">
                @if(!$print && !empty($r->refRoute) && !empty($r->refId))
                <a href="{{ route($r->refRoute, $r->refId) }}" class="font-medium text-emerald-600 hover:text-emerald-700 hover:underline dark:text-emerald-400 dark:hover:text-emerald-300">
                    {{ $r->aciklama }}
                </a>
                @else
                {{ $r->aciklama }}
                @endif
            </td>
            <td class="table-td text-right tabular-nums {{ $r->borc > 0 ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">{{ $r->borc > 0 ? number_format($r->borc, 0, ',', '.') . ' ₺' : '—' }}</td>
            <td class="table-td text-right tabular-nums {{ $r->alacak > 0 ? 'text-emerald-600 dark:text-emerald-400 font-medium' : '' }}">{{ $r->alacak > 0 ? number_format($r->alacak, 0, ',', '.') . ' ₺' : '—' }}</td>
            @if($debtIsNegative)
            <td class="table-td text-right text-sm tabular-nums {{ $balanceClass($onceki) }}">
                <span class="block">{{ $balanceLabel($onceki) }}</span>
                <span class="block text-xs text-neutral-400 dark:text-slate-500 font-normal">vardı</span>
            </td>
            <td class="table-td text-right font-semibold tabular-nums {{ $balanceClass($kalan) }}">
                <span class="block">{{ $balanceLabel($kalan) }}</span>
                <span class="block text-xs text-neutral-400 dark:text-slate-500 font-normal">kaldı</span>
            </td>
            @else
            <td class="table-td text-right font-medium tabular-nums {{ $balanceClass($kalan) }}">{{ number_format($kalan, 0, ',', '.') }} ₺</td>
            @endif
        </tr>
        @empty
        <tr><td colspan="{{ $debtIsNegative ? 6 : 5 }}" class="px-6 py-8 text-center text-neutral-500">Bu tarih aralığında hareket yok.</td></tr>
        @endforelse
    </tbody>
    @if($debtIsNegative && $filteredRows->isNotEmpty())
    <tfoot>
        <tr class="{{ $print ? '' : 'bg-slate-50 dark:bg-slate-800/50 border-t border-neutral-200 dark:border-slate-700' }}">
            <td class="table-td font-semibold" colspan="2">Toplam / Güncel</td>
            <td class="table-td text-right font-semibold tabular-nums text-red-600">{{ number_format((float) ($periodDebt ?? $filteredRows->sum('borc')), 0, ',', '.') }} ₺</td>
            <td class="table-td text-right font-semibold tabular-nums text-emerald-600">{{ number_format((float) ($periodCredit ?? $filteredRows->sum('alacak')), 0, ',', '.') }} ₺</td>
            <td class="table-td text-right text-sm text-neutral-500">—</td>
            <td class="table-td text-right font-semibold tabular-nums {{ $balanceClass((float) ($closingBalance ?? $filteredRows->last()->bakiye ?? 0)) }}">
                {{ $balanceLabel((float) ($closingBalance ?? $filteredRows->last()->bakiye ?? 0)) }}
            </td>
        </tr>
    </tfoot>
    @endif
</table>
