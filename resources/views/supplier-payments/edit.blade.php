@extends('layouts.app')
@section('title', 'Tedarikçi Ödemesi Düzenle')
@push('head')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
@endpush
@section('content')
<div class="mb-6">
    <div class="flex items-center gap-2 text-neutral-500 text-sm mb-1">
        @if($supplierPayment->supplier)
            <a href="{{ route('suppliers.show', $supplierPayment->supplier) }}" class="hover:text-emerald-600 dark:hover:text-emerald-400">{{ $supplierPayment->supplier->name }}</a>
        @else
            <a href="{{ route('suppliers.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400">Tedarikçi</a>
        @endif
        <span>/</span>
        <a href="{{ route('supplier-payments.show', $supplierPayment) }}" class="hover:text-emerald-600 dark:hover:text-emerald-400">Ödeme</a>
        <span>/</span>
        <span class="text-neutral-700 dark:text-slate-300">Düzenle</span>
    </div>
    <h1 class="page-title">Tedarikçi Ödemesi Düzenle</h1>
    <p class="page-desc">
        @if($supplierPayment->supplier)
            <a href="{{ route('suppliers.show', $supplierPayment->supplier) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline font-medium">{{ $supplierPayment->supplier->name }}</a>
        @else
            Tedarikçi
        @endif
        · {{ number_format($supplierPayment->amount ?? 0, 0, ',', '.') }} ₺
    </p>
</div>

@if(session('error'))
<div class="mb-4 p-4 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300">{{ session('error') }}</div>
@endif
<div class="bg-white dark:bg-slate-800 p-6 max-w-2xl rounded-xl shadow-sm border border-neutral-200 dark:border-slate-700">
    <form method="POST" action="{{ route('supplier-payments.update', $supplierPayment) }}" class="space-y-5">
        @csrf
        @method('PUT')
        <div>
            <label class="form-label">Tedarikçi</label>
            @if($supplierPayment->supplier)
                <a href="{{ route('suppliers.show', $supplierPayment->supplier) }}" class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline">{{ $supplierPayment->supplier->name }}</a>
            @else
                <p class="font-medium text-neutral-900 dark:text-white">—</p>
            @endif
        </div>
        @if($openPurchases->isNotEmpty())
        <div>
            <label class="form-label">İlgili Alış (Opsiyonel)</label>
            <select name="purchaseId" class="form-select">
                <option value="">Alışa bağlama</option>
                @foreach($openPurchases as $p)
                @php $kalan = (float)$p->grandTotal - (float)($p->paidAmount ?? 0); @endphp
                <option value="{{ $p->id }}" {{ old('purchaseId', $supplierPayment->purchaseId) == $p->id ? 'selected' : '' }}>{{ $p->purchaseNumber }} — Kalan {{ number_format($kalan, 0, ',', '.') }} ₺</option>
                @endforeach
            </select>
        </div>
        @endif
        <div>
            <label class="form-label">Bağlı satışlar (opsiyonel)</label>
            @php
                $selectedSaleIds = old('saleIds', $supplierPayment->sales->pluck('id')->all());
                if (! is_array($selectedSaleIds)) { $selectedSaleIds = array_filter([(string) $selectedSaleIds]); }
            @endphp
            <select name="saleIds[]" id="supplierPaymentSaleIds" multiple class="form-select" placeholder="Satış ara veya seçin...">
                @foreach($sales ?? [] as $sale)
                <option value="{{ $sale->id }}" @selected(in_array($sale->id, $selectedSaleIds, true))>
                    {{ $sale->saleNumber }} — {{ $sale->customer?->name ?? 'Müşteri' }} ({{ number_format((float) $sale->grandTotal, 0, ',', '.') }} ₺)
                </option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="form-label">Tutar (₺) *</label>
                <input type="text" inputmode="decimal" name="amount" required value="{{ old('amount', money($supplierPayment->amount)) }}" class="form-input money-input" placeholder="0" autocomplete="off">
                @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label">Tarih *</label>
                <input type="date" name="paymentDate" required value="{{ old('paymentDate', $supplierPayment->paymentDate?->format('Y-m-d')) }}" class="form-input">
                @error('paymentDate')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="form-label">Ödeme Tipi</label>
                <select name="paymentType" class="form-select">
                    @foreach(\App\Support\PaymentType::SELECTABLE as $value => $label)
                    <option value="{{ $value }}" {{ old('paymentType', $supplierPayment->paymentType) == $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Kasa</label>
                <select name="kasaId" class="form-select">
                    <option value="">Seçiniz</option>
                    @foreach($kasalar as $k)
                    <option value="{{ $k->id }}" {{ old('kasaId', $supplierPayment->kasaId) == $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-sm text-neutral-500 dark:text-slate-400">Nakit, havale, kredi kartı ödemeleri kasaya çıkış olarak yansır.</p>
            </div>
        </div>
        <div>
            <label class="form-label">Referans / Açıklama</label>
            <input type="text" name="reference" value="{{ old('reference', $supplierPayment->reference) }}" class="form-input" placeholder="Havale dekont no, çek no vb.">
        </div>
        <div>
            <label class="form-label">Notlar</label>
            <textarea name="notes" rows="2" class="form-input">{{ old('notes', $supplierPayment->notes) }}</textarea>
        </div>
        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Kaydet</button>
            <a href="{{ route('supplier-payments.show', $supplierPayment) }}" class="btn-secondary">İptal</a>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function initSaleSelect() {
        const saleSel = document.getElementById('supplierPaymentSaleIds');
        if (!saleSel || typeof TomSelect === 'undefined' || saleSel.tomselect) return;
        new TomSelect(saleSel, { plugins: ['remove_button'], maxOptions: 200, placeholder: 'Satış ara veya seçin...', searchField: ['text'] });
    }
    if (typeof TomSelect === 'undefined') {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js';
        s.onload = initSaleSelect;
        document.head.appendChild(s);
    } else {
        initSaleSelect();
    }
});
</script>
@endsection
