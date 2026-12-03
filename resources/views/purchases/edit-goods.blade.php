@extends('layouts.app')
@section('title', 'Sipariş Alımı Düzenle · ' . $purchase->purchaseNumber)
@section('content')
<div class="mb-6">
    <nav class="flex items-center gap-2 text-sm text-neutral-500 dark:text-slate-400 mb-1">
        <a href="{{ route('suppliers.show', $purchase->supplierId) }}" class="hover:text-emerald-600">Tedarikçi</a>
        <span>/</span>
        <a href="{{ route('purchases.show', $purchase) }}" class="hover:text-emerald-600">{{ $purchase->purchaseNumber }}</a>
        <span>/</span>
        <span class="text-neutral-700 dark:text-slate-300">Düzenle</span>
    </nav>
    <h1 class="page-title">Sipariş Alımı Düzenle</h1>
    <p class="page-desc">{{ $purchase->purchaseNumber }} — tutar, tarih ve açıklama</p>
</div>

@if($errors->any())
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300 text-sm">
    <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<div class="card p-6 max-w-xl">
    <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="quickGoods" value="1">

        <div>
            <label class="form-label">Tedarikçi *</label>
            <select name="supplierId" required class="form-select min-h-[44px]">
                @foreach($suppliers as $s)
                <option value="{{ $s->id }}" @selected(old('supplierId', $purchase->supplierId) == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Tutar (₺) *</label>
                <input type="text" inputmode="decimal" name="amount" required
                    value="{{ old('amount', number_format((float) $purchase->grandTotal, 2, ',', '.')) }}"
                    class="form-input money-input min-h-[44px]" autocomplete="off">
            </div>
            <div>
                <label class="form-label">Tarih *</label>
                <input type="date" name="purchaseDate" required
                    value="{{ old('purchaseDate', $purchase->purchaseDate?->format('Y-m-d')) }}"
                    class="form-input min-h-[44px]" max="{{ date('Y-m-d') }}">
            </div>
        </div>

        <div>
            <label class="form-label">Sipariş açıklaması *</label>
            <textarea name="notes" rows="4" required maxlength="1000" class="form-textarea">{{ old('notes', $purchase->notes) }}</textarea>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Kaydet</button>
            <a href="{{ route('suppliers.show', $purchase->supplierId) }}" class="btn-secondary">İptal</a>
        </div>
    </form>
</div>
@endsection
