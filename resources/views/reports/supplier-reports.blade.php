@extends('layouts.app')
@section('title', 'Tedarikçi Raporları')
@section('content')
@php $pt = \App\Support\PaymentType::labels(); @endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-neutral-500 text-sm mb-1">
            <a href="{{ route('reports.index') }}" class="hover:text-neutral-900">Raporlar</a>
            <span>/</span>
            <span class="text-neutral-700">Tedarikçi Raporları</span>
        </div>
        <h1 class="page-title">Tedarikçi Raporları</h1>
        <p class="page-desc">Sipariş alımları ve verilen ödemeler</p>
    </div>
    @include('reports.partials.toolbar', [
        'printRoute' => 'reports.supplier-reports.print',
        'printParams' => request()->query(),
    ])
</div>

<div class="card p-6 mb-6">
    @include('reports.partials.date-filters', [
        'showYear' => true,
        'extraFilters' => [[
            'label' => 'Tedarikçi',
            'class' => 'min-w-[200px]',
            'html' => view('reports.partials.supplier-select', ['suppliers' => $suppliers, 'supplierId' => $supplierId])->render(),
        ]],
    ])
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Sipariş Alımları</p>
        <p class="text-2xl font-semibold text-rose-600 mt-1">{{ number_format($purchases->sum('grandTotal'), 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 mt-1">{{ $purchases->count() }} kayıt</p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-medium text-neutral-500 uppercase tracking-wider">Verilen Ödemeler</p>
        <p class="text-2xl font-semibold text-emerald-600 mt-1">{{ number_format($payments->sum('amount'), 0, ',', '.') }} ₺</p>
        <p class="text-xs text-neutral-500 mt-1">{{ $payments->count() }} kayıt</p>
    </div>
</div>

<div class="card overflow-hidden mb-6">
    <div class="card-header">Sipariş Alımları</div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-neutral-100 dark:border-slate-700">
                    <th class="table-th">Tarih</th>
                    <th class="table-th">Tedarikçi</th>
                    <th class="table-th">No</th>
                    <th class="table-th">Açıklama</th>
                    <th class="table-th text-right">Tutar</th>
                    <th class="table-th text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                @php $desc = $p->displayDescription(); @endphp
                <tr class="border-b border-slate-50 dark:border-slate-700/50">
                    <td class="table-td">{{ $p->purchaseDate?->format('d.m.Y') }}</td>
                    <td class="table-td">
                        <a href="{{ route('suppliers.show', $p->supplierId) }}" class="text-emerald-600 hover:underline">{{ $p->supplier?->name ?? '—' }}</a>
                    </td>
                    <td class="table-td font-medium">{{ $p->purchaseNumber }}</td>
                    <td class="table-td text-sm">{{ $desc !== '' ? \Illuminate\Support\Str::limit($desc, 70) : '—' }}</td>
                    <td class="table-td text-right font-medium text-rose-600">{{ number_format($p->grandTotal, 0, ',', '.') }} ₺</td>
                    <td class="table-td text-right">
                        <a href="{{ route('purchases.edit', $p) }}" class="text-sm text-neutral-600 hover:underline">Düzenle</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="table-td text-center text-neutral-500 py-8">Kayıt yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header">Verilen Ödemeler</div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-neutral-100 dark:border-slate-700">
                    <th class="table-th">Tarih</th>
                    <th class="table-th">Tedarikçi</th>
                    <th class="table-th text-right">Tutar</th>
                    <th class="table-th">Tip</th>
                    <th class="table-th">Kaynak</th>
                    <th class="table-th">Açıklama</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $pm)
                @php $desc = $pm->displayDescription(); @endphp
                <tr class="border-b border-slate-50 dark:border-slate-700/50">
                    <td class="table-td">{{ $pm->paymentDate?->format('d.m.Y') }}</td>
                    <td class="table-td">
                        <a href="{{ route('suppliers.show', $pm->supplierId) }}" class="text-emerald-600 hover:underline">{{ $pm->supplier?->name ?? '—' }}</a>
                    </td>
                    <td class="table-td text-right font-medium text-emerald-600">{{ number_format($pm->amount ?? 0, 0, ',', '.') }} ₺</td>
                    <td class="table-td">{{ $pt[$pm->paymentType ?? ''] ?? ucfirst($pm->paymentType ?? '—') }}</td>
                    <td class="table-td">@include('partials.supplier-payment-source', ['payment' => $pm, 'hideDescription' => true])</td>
                    <td class="table-td text-sm">{{ $desc !== '' ? \Illuminate\Support\Str::limit($desc, 70) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="table-td text-center text-neutral-500 py-8">Kayıt yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
