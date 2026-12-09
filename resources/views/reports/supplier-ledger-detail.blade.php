@extends('layouts.app')
@section('title', 'Tedarikçi Cari Ekstre - ' . $supplier->name)
@section('content')
@php
    $closing = (float) ($closingBalance ?? (($totalPayments ?? 0) - ($totalPurchases ?? 0)));
    $closingAbs = abs($closing);
    if ($closing < -0.005) {
        $closingTitle = 'Tedarikçiye borcumuz';
        $closingBadge = 'Biz borçluyuz';
        $closingClass = 'text-red-600 dark:text-red-400';
        $closingBadgeClass = 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
    } elseif ($closing > 0.005) {
        $closingTitle = 'Tedarikçiden alacağımız';
        $closingBadge = 'Tedarikçi bize borçlu';
        $closingClass = 'text-emerald-600 dark:text-emerald-400';
        $closingBadgeClass = 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
    } else {
        $closingTitle = 'Hesap dengede';
        $closingBadge = 'Borç yok';
        $closingClass = 'text-slate-900 dark:text-white';
        $closingBadgeClass = 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200';
    }
@endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-neutral-500 text-sm mb-1">
            <a href="{{ route('reports.supplier-ledger') }}" class="hover:text-neutral-900">Tedarikçi Cari</a>
            <span>/</span>
            <span class="text-neutral-700">{{ $supplier->name }}</span>
        </div>
        <h1 class="page-title">Tedarikçi Cari Ekstre</h1>
        <p class="page-desc">{{ $supplier->name }} — Her harekette önceki borç ve kalan borç</p>
    </div>
    @include('reports.partials.toolbar', [
        'printRoute' => 'reports.supplier-ledger-detail.print',
        'printParams' => array_merge(['supplier' => $supplier], request()->query()),
        'extraLinks' => [
            ['url' => route('suppliers.show', $supplier), 'label' => 'Tedarikçi Detay'],
        ],
    ])
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Toplam Alış</p>
        <p class="text-xl font-semibold text-slate-900 dark:text-white mt-1 tracking-tight tabular-nums">{{ number_format($totalPurchases ?? 0, 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 dark:text-slate-400 mt-1">Sipariş alımları (borç)</p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Toplam Ödenen</p>
        <p class="text-xl font-semibold text-emerald-600 dark:text-emerald-400 mt-1 tracking-tight tabular-nums">{{ number_format($totalPayments ?? 0, 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 dark:text-slate-400 mt-1">Yapılan ödemeler</p>
    </div>
    <div class="card p-5">
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">{{ $closingTitle }}</p>
            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $closingBadgeClass }}">{{ $closingBadge }}</span>
        </div>
        <p class="text-xl font-semibold mt-1.5 tracking-tight tabular-nums {{ $closingClass }}">{{ number_format($closingAbs, 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-400 dark:text-slate-500 mt-1 tabular-nums">{{ number_format($totalPurchases ?? 0, 0, ',', '.') }} − {{ number_format($totalPayments ?? 0, 0, ',', '.') }} = {{ number_format($closingAbs, 0, ',', '.') }}</p>
    </div>
</div>

<div class="card p-6 mb-6">
    @include('reports.partials.date-filters', ['showYear' => false])
</div>

<div class="card overflow-hidden">
    <div class="px-5 py-3 border-b border-neutral-100 dark:border-slate-700">
        <p class="text-sm text-neutral-600 dark:text-slate-300">
            <span class="font-medium">Önceki</span> = hareketten önce borç/alacak,
            <span class="font-medium">Kalan</span> = hareketten sonra ne kaldı.
            Alış borç yazar, ödeme düşürür.
        </p>
    </div>
    @include('reports.partials.ledger-detail-table', ['debtIsNegative' => true])
</div>
@endsection
