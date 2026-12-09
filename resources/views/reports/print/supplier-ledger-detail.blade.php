@extends('layouts.print')
@section('title', 'Tedarikçi Cari Ekstre - Yazdır')
@section('content')
<div class="print-document print-document--fit card overflow-hidden print:shadow-none print:border-0">
    <div class="print-fit-target">
        <div class="print-doc-inner">
        @include('partials.print-brand-header', [
            'documentTitle' => 'TEDARİKÇİ CARİ EKSTRE',
            'documentNumber' => $supplier->name,
            'documentDate' => now(),
            'documentSubtitle' => ($from || $to) ? (($from?->format('d.m.Y') ?? '…') . ' – ' . ($to?->format('d.m.Y') ?? '…')) : 'Tüm hareketler',
        ])
        @php
            $printClosing = (float) ($closingBalance ?? 0);
            $printClosingAbs = abs($printClosing);
            $printClosingLabel = abs($printClosing) < 0.005
                ? 'Dengede'
                : (($printClosing < 0 ? 'Borç ' : 'Alacak ') . number_format($printClosingAbs, 0, ',', '.') . ' ₺');
        @endphp
        <div class="print-meta-grid print-section-lg mb-4">
            <div class="print-card print-card--meta">
                <p class="print-label">Özet</p>
                <div class="print-totals-row"><span>Toplam Alış</span><span>{{ number_format($totalPurchases ?? 0, 0, ',', '.') }} ₺</span></div>
                <div class="print-totals-row"><span>Toplam Ödenen</span><span>{{ number_format($totalPayments ?? 0, 0, ',', '.') }} ₺</span></div>
                <div class="print-totals-grand"><span>Güncel</span><span class="{{ $printClosing < 0 ? 'text-red-600' : ($printClosing > 0 ? 'text-green-600' : '') }}">{{ $printClosingLabel }}</span></div>
            </div>
        </div>
        @include('reports.partials.ledger-detail-table', ['print' => true, 'debtIsNegative' => true])
        @include('partials.print-document-footer', [
            'documentRef' => 'Tedarikçi Ekstre · ' . $supplier->name,
            'footerNote' => 'Önceki = hareketten önce, Kalan = hareketten sonra. Alış borç yazar, ödeme düşürür.',
        ])
        </div>
    </div>
</div>
@endsection
