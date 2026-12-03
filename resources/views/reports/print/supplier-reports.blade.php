@extends('layouts.print')
@section('title', 'Tedarikçi Raporları')
@section('content')
@php $pt = \App\Support\PaymentType::labels(); @endphp
<div class="print-document print-document--fit card overflow-hidden print:shadow-none print:border-0">
    <div class="print-fit-target">
        <div class="print-doc-inner">
            @include('partials.print-brand-header', [
                'documentTitle' => 'Tedarikçi Raporları',
                'documentNumber' => ($from?->format('d.m.Y') ?? '') . ' – ' . ($to?->format('d.m.Y') ?? ''),
                'documentDate' => now(),
            ])

            <div class="print-section-lg">
                <p class="print-section-title">Sipariş Alımları ({{ number_format($purchases->sum('grandTotal'), 0, ',', '.') }} ₺)</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Tarih</th>
                            <th class="text-left">Tedarikçi</th>
                            <th class="text-left">No</th>
                            <th class="text-left">Açıklama</th>
                            <th class="text-right">Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                        <tr>
                            <td>{{ $p->purchaseDate?->format('d.m.Y') }}</td>
                            <td>{{ $p->supplier?->name ?? '—' }}</td>
                            <td>{{ $p->purchaseNumber }}</td>
                            <td>{{ $p->displayDescription() ?: '—' }}</td>
                            <td class="text-right font-medium">{{ number_format($p->grandTotal, 0, ',', '.') }} ₺</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center print-muted py-4">Kayıt yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="print-section">
                <p class="print-section-title">Verilen Ödemeler ({{ number_format($payments->sum('amount'), 0, ',', '.') }} ₺)</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Tarih</th>
                            <th class="text-left">Tedarikçi</th>
                            <th class="text-right">Tutar</th>
                            <th class="text-left">Tip</th>
                            <th class="text-left">Açıklama</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pm)
                        <tr>
                            <td>{{ $pm->paymentDate?->format('d.m.Y') }}</td>
                            <td>{{ $pm->supplier?->name ?? '—' }}</td>
                            <td class="text-right font-medium">{{ number_format($pm->amount ?? 0, 0, ',', '.') }} ₺</td>
                            <td>{{ $pt[$pm->paymentType ?? ''] ?? ucfirst($pm->paymentType ?? '—') }}</td>
                            <td>{{ $pm->displayDescription() ?: '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center print-muted py-4">Kayıt yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('partials.print-document-footer', [
                'documentRef' => 'Tedarikçi Raporları',
                'footerNote' => 'Sipariş alımları ve verilen ödemeler dökümü.',
            ])
        </div>
    </div>
</div>
@endsection
