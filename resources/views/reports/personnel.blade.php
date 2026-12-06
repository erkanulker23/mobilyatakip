@extends('layouts.app')
@section('title', 'Personel Raporu')
@section('content')
@php
    $periodLabel = \App\Support\ReportFilters::periodLabel($from, $to, $year ?? null);
    $totalAdvancePeriod = $rows->sum('advancePeriod');
    $totalAdvancePrev = $rows->sum('advancePrevMonth');
    $totalSales = $rows->sum('salesTotal');
    $totalCommission = $rows->sum('commission');
    $totalCollected = $rows->sum('collected');
@endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-neutral-500 text-sm mb-1">
            <a href="{{ route('reports.index') }}" class="hover:text-neutral-900">Raporlar</a>
            <span>/</span>
            <span class="text-neutral-700">Personel Raporu</span>
        </div>
        <h1 class="page-title">Personel Raporu</h1>
        <p class="page-desc">Avans, satış, tahsilat ve prim — {{ $periodLabel }}</p>
    </div>
    @include('reports.partials.toolbar', [
        'printRoute' => 'reports.personnel.print',
        'printParams' => request()->query(),
    ])
</div>

<div class="card p-6 mb-6">
    @include('reports.partials.date-filters', [
        'showYear' => true,
        'extraFilters' => [
            [
                'label' => 'Personel',
                'class' => 'min-w-[200px]',
                'html' => view('reports.partials.personnel-select', compact('personnelOptions', 'personnelId'))->render(),
            ],
            [
                'label' => 'Kategori',
                'class' => 'min-w-[160px]',
                'html' => view('reports.partials.personnel-category-select', compact('categoryOptions', 'category'))->render(),
            ],
        ],
    ])
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Dönem avansı</p>
        <p class="text-2xl font-semibold text-rose-600 mt-1 tabular-nums">{{ number_format($totalAdvancePeriod, 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 mt-1">{{ $advancesPeriod->count() }} kayıt</p>
    </div>
    <div class="card p-5 ring-1 ring-amber-200 dark:ring-amber-800/40">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Önceki ay avansı</p>
        <p class="text-2xl font-semibold text-amber-700 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($totalAdvancePrev, 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 mt-1">{{ $prevMonthLabel }}</p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Satış cirosu</p>
        <p class="text-2xl font-semibold text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($totalSales, 0, ',', '.') }} ₺</p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Tahsilat</p>
        <p class="text-2xl font-semibold text-emerald-600 mt-1 tabular-nums">{{ number_format($totalCollected, 0, ',', '.') }} ₺</p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Prim</p>
        <p class="text-2xl font-semibold text-violet-600 mt-1 tabular-nums">{{ number_format($totalCommission, 0, ',', '.') }} ₺</p>
    </div>
</div>

<div class="card overflow-hidden mb-6">
    <div class="card-header">Personel özeti</div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-neutral-100 dark:border-slate-700">
                    <th class="table-th">Personel</th>
                    <th class="table-th">Kategori</th>
                    <th class="table-th">Durum</th>
                    <th class="table-th text-right">Satış</th>
                    <th class="table-th text-right">Ciro</th>
                    <th class="table-th text-right">Tahsilat</th>
                    <th class="table-th text-right">Prim</th>
                    <th class="table-th text-right">Dönem avansı</th>
                    <th class="table-th text-right">Önceki ay avansı</th>
                    <th class="table-th text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                <tr class="border-b border-slate-50 dark:border-slate-700/50">
                    <td class="table-td">
                        <a href="{{ route('personnel.show', $r->personnel) }}" class="font-medium text-emerald-600 hover:underline">{{ $r->personnel->name }}</a>
                        @if($r->personnel->branch)
                            <div class="text-xs text-neutral-500">{{ $r->personnel->branch->name }}</div>
                        @endif
                    </td>
                    <td class="table-td">{{ $r->categoryLabel }}</td>
                    <td class="table-td">
                        <span class="text-xs font-medium {{ $r->personnel->hasLeft() ? 'text-neutral-500' : 'text-emerald-700 dark:text-emerald-400' }}">{{ $r->statusLabel }}</span>
                    </td>
                    <td class="table-td text-right tabular-nums">{{ $r->salesCount }}</td>
                    <td class="table-td text-right tabular-nums font-medium">{{ number_format($r->salesTotal, 0, ',', '.') }} ₺</td>
                    <td class="table-td text-right tabular-nums text-emerald-600">{{ number_format($r->collected, 0, ',', '.') }} ₺</td>
                    <td class="table-td text-right tabular-nums text-violet-600">{{ number_format($r->commission, 0, ',', '.') }} ₺</td>
                    <td class="table-td text-right">
                        <div class="tabular-nums font-medium text-rose-600">{{ number_format($r->advancePeriod, 0, ',', '.') }} ₺</div>
                        @if($r->advancePeriodCount > 0)
                            <div class="text-xs text-neutral-500">{{ $r->advancePeriodCount }} kayıt</div>
                        @endif
                    </td>
                    <td class="table-td text-right">
                        <div class="tabular-nums font-medium text-amber-700 dark:text-amber-400">{{ number_format($r->advancePrevMonth, 0, ',', '.') }} ₺</div>
                        <div class="text-xs text-neutral-500">{{ $prevMonthLabel }}</div>
                    </td>
                    <td class="table-td text-right">
                        <a href="{{ route('personnel.show', $r->personnel) }}" class="text-sm text-emerald-600 hover:underline">Detay</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="table-td text-center text-neutral-500 py-8">Personel kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header flex flex-wrap items-center justify-between gap-2">
        <span>Dönem avans hareketleri</span>
        <span class="text-xs font-normal text-neutral-500">{{ $advancesPeriod->count() }} kayıt · {{ number_format($totalAdvancePeriod, 0, ',', '.') }} ₺</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-neutral-100 dark:border-slate-700">
                    <th class="table-th">Tarih</th>
                    <th class="table-th">Personel</th>
                    <th class="table-th">Kasa</th>
                    <th class="table-th">Not</th>
                    <th class="table-th text-right">Tutar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($advancesPeriod as $a)
                <tr class="border-b border-slate-50 dark:border-slate-700/50">
                    <td class="table-td">{{ $a->advanceDate?->format('d.m.Y') ?? '—' }}</td>
                    <td class="table-td">
                        @if($a->personnel)
                            <a href="{{ route('personnel.show', $a->personnel) }}" class="text-emerald-600 hover:underline">{{ $a->personnel->name }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td class="table-td">{{ $a->kasa?->name ?? '—' }}</td>
                    <td class="table-td text-sm text-neutral-600 dark:text-slate-300">{{ $a->note ?: '—' }}</td>
                    <td class="table-td text-right font-medium text-rose-600 tabular-nums">{{ number_format((float) $a->amount, 0, ',', '.') }} ₺</td>
                </tr>
                @empty
                <tr><td colspan="5" class="table-td text-center text-neutral-500 py-8">Bu dönemde avans kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
