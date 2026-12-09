@extends('layouts.print')
@section('title', 'Tedarikçi Ekstre - ' . $supplier->name)
@section('content')
<div class="print-document print-document--fit card overflow-hidden print:shadow-none print:border-0">
    <div class="print-fit-target">
        <div class="print-doc-inner">
            @include('partials.print-brand-header', [
                'documentTitle' => 'Tedarikçi Ekstre',
                'documentNumber' => $supplier->name,
                'documentDate' => now(),
            ])

            @php
                $purchases = $supplier->purchases->where('isCancelled', false)->values();
                $totalPurchases = $purchases->sum('grandTotal');
                $totalPayments = $supplier->payments->sum('amount');
                $balance = $totalPayments - $totalPurchases;
                $pt = \App\Support\PaymentType::labels();

                $movements = collect();
                foreach ($purchases as $p) {
                    $movements->push((object) [
                        'date' => $p->purchaseDate,
                        'sort' => ($p->purchaseDate?->format('Y-m-d') ?? '0000-00-00').'|'.($p->createdAt?->format('Y-m-d H:i:s') ?? ''),
                        'kind' => 'purchase',
                        'kindLabel' => 'Sipariş alımı',
                        'typeLabel' => $p->purchaseNumber ?: 'Sipariş alımı',
                        'desc' => $p->displayDescription(),
                        'signedAmount' => -1 * (float) $p->grandTotal,
                        'source' => null,
                        'payment' => null,
                    ]);
                }
                foreach ($supplier->payments as $pm) {
                    $movements->push((object) [
                        'date' => $pm->paymentDate,
                        'sort' => ($pm->paymentDate?->format('Y-m-d') ?? '0000-00-00').'|'.($pm->createdAt?->format('Y-m-d H:i:s') ?? ''),
                        'kind' => 'payment',
                        'kindLabel' => 'Ödeme',
                        'typeLabel' => $pt[$pm->paymentType ?? ''] ?? ucfirst($pm->paymentType ?? '—'),
                        'desc' => $pm->displayDescription(),
                        'signedAmount' => (float) ($pm->amount ?? 0),
                        'source' => true,
                        'payment' => $pm,
                    ]);
                }
                $running = 0.0;
                $movements = $movements
                    ->sortBy('sort')
                    ->values()
                    ->map(function ($row) use (&$running) {
                        $running += (float) $row->signedAmount;
                        $row->runningBalance = $running;

                        return $row;
                    })
                    ->sortByDesc('sort')
                    ->values();
            @endphp
            <div class="print-meta-grid print-section-lg">
                <div class="print-card">
                    <p class="print-label">Tedarikçi</p>
                    <p class="print-party-name">{{ $supplier->name }}</p>
                    @if($supplier->full_address)<p class="print-muted mt-1 whitespace-pre-wrap">{{ $supplier->full_address }}</p>@endif
                    @if($supplier->phone)<p class="print-muted">{{ $supplier->phone }}</p>@endif
                    @if($supplier->email)<p class="print-muted">{{ $supplier->email }}</p>@endif
                    @if($supplier->taxNumber)<p class="print-muted">Vergi: {{ $supplier->taxNumber }} @if($supplier->taxOffice)/ {{ $supplier->taxOffice }}@endif</p>@endif
                </div>
                <div class="print-card print-card--meta">
                    <p class="print-label">Bakiye Özeti</p>
                    <div class="print-totals-row"><span>Toplam Alış</span><span>{{ number_format($totalPurchases, 0, ',', '.') }} ₺</span></div>
                    <div class="print-totals-row"><span>Toplam Ödenen</span><span>{{ number_format($totalPayments, 0, ',', '.') }} ₺</span></div>
                    @php
                        $balanceAbs = abs($balance);
                        if ($balance < -0.005) {
                            $balanceTitle = 'Tedarikçiye borcumuz';
                            $balanceBadge = 'Biz borçluyuz';
                        } elseif ($balance > 0.005) {
                            $balanceTitle = 'Tedarikçiden alacağımız';
                            $balanceBadge = 'Tedarikçi bize borçlu';
                        } else {
                            $balanceTitle = 'Bakiye';
                            $balanceBadge = 'Hesap dengede';
                        }
                    @endphp
                    <div class="print-totals-grand"><span>{{ $balanceTitle }}</span><span class="{{ $balance < 0 ? 'text-red-600' : ($balance > 0 ? 'text-green-600' : '') }}">{{ number_format($balanceAbs, 0, ',', '.') }} ₺</span></div>
                    <p class="print-muted mt-1">{{ $balanceBadge }}</p>
                </div>
            </div>

            <div class="print-section-lg">
                <p class="print-section-title">Hareketler (tarihe göre)</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Tarih</th>
                            <th class="text-left">Tür</th>
                            <th class="text-left">Tip / No</th>
                            <th class="text-left">Kaynak</th>
                            <th class="text-left">Açıklama</th>
                            <th class="text-right">Tutar</th>
                            <th class="text-right">Kalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $row)
                        @php
                            $rb = (float) ($row->runningBalance ?? 0);
                            if ($rb < -0.005) {
                                $rbLabel = 'Borç ' . number_format(abs($rb), 0, ',', '.') . ' ₺';
                                $rbClass = 'text-red-600';
                            } elseif ($rb > 0.005) {
                                $rbLabel = 'Alacak ' . number_format(abs($rb), 0, ',', '.') . ' ₺';
                                $rbClass = 'text-green-600';
                            } else {
                                $rbLabel = 'Dengede';
                                $rbClass = '';
                            }
                        @endphp
                        <tr>
                            <td class="print-muted">{{ $row->date?->format('d.m.Y') ?? '—' }}</td>
                            <td>{{ $row->kindLabel }}</td>
                            <td>{{ $row->typeLabel }}</td>
                            <td class="print-muted">
                                @if($row->kind === 'payment' && $row->payment)
                                    @include('partials.supplier-payment-source', ['payment' => $row->payment, 'hideDescription' => true])
                                @else
                                    —
                                @endif
                            </td>
                            <td class="print-muted whitespace-pre-wrap">{{ $row->desc !== '' ? $row->desc : '—' }}</td>
                            <td class="text-right font-medium {{ $row->signedAmount < 0 ? 'text-red-600' : ($row->signedAmount > 0 ? 'text-green-600' : '') }}">
                                {{ number_format($row->signedAmount, 0, ',', '.') }} ₺
                            </td>
                            <td class="text-right font-medium {{ $rbClass }}">{{ $rbLabel }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center print-muted py-4">Hareket kaydı yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('partials.print-document-footer', [
                'documentRef' => 'Tedarikçi Ekstre · ' . $supplier->name,
                'footerNote' => 'Sipariş alımları (−) borç artırır, ödemeler (+) borç düşürür. Kalan: o satırdan sonraki bakiye.',
            ])
        </div>
    </div>
</div>
@endsection
