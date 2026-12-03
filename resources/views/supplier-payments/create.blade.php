@extends('layouts.app')
@section('title', 'Tedarikçi Ödeme Yap')
@push('head')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
@endpush
@section('content')
<div class="mb-6">
    <div class="flex items-center gap-2 text-neutral-500 text-sm mb-1">
        <a href="{{ route('suppliers.index') }}" class="hover:text-neutral-900">Tedarikçiler</a>
        <span>/</span>
        <span class="text-neutral-700">Tedarikçi Ödeme Yap</span>
    </div>
    <h1 class="page-title">Tedarikçi Ödeme Yap</h1>
    <p class="page-desc">Tedarikçiye ödeme kaydı oluşturun</p>
</div>

@if(session('error'))
<div class="mb-4 p-4 bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300">{{ session('error') }}</div>
@endif

<div class="bg-white dark:bg-slate-800 p-6 max-w-2xl">
    <form method="POST" action="{{ route('supplier-payments.store') }}" class="space-y-5">
        @csrf
        <div>
            <label class="form-label">Tedarikçi *</label>
            <select name="supplierId" required class="form-select" id="supplierSelect" placeholder="Tedarikçi ara veya seçin..." data-create-url="{{ route('supplier-payments.create') }}">
                <option value="">Seçiniz</option>
                @foreach($suppliers as $s)
                <option value="{{ $s->id }}" {{ old('supplierId', $supplierId ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
            @error('supplierId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        @if($supplierBalance !== null)
        <div class="grid grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-neutral-200 dark:border-slate-600">
            <div>
                <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Borç (toplam alış)</p>
                <p class="text-lg font-semibold text-slate-900 dark:text-white mt-0.5">{{ number_format($supplierBalance->borc, 0, ',', '.') }} ₺</p>
            </div>
            <div>
                <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Alacak (ödenen)</p>
                <p class="text-lg font-semibold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($supplierBalance->alacak, 0, ',', '.') }} ₺</p>
            </div>
            <div>
                @php
                    $sb = (float) $supplierBalance->bakiye;
                    $sbAbs = abs($sb);
                    if ($sb < -0.005) {
                        $sbTitle = 'Biz borçluyuz';
                        $sbHint = 'Tedarikçiye borcumuz';
                        $sbClass = 'text-red-600 dark:text-red-400';
                    } elseif ($sb > 0.005) {
                        $sbTitle = 'Tedarikçi bize borçlu';
                        $sbHint = 'Tedarikçiden alacağımız';
                        $sbClass = 'text-emerald-600 dark:text-emerald-400';
                    } else {
                        $sbTitle = 'Borç yok';
                        $sbHint = 'Hesap dengede';
                        $sbClass = 'text-slate-900 dark:text-white';
                    }
                @endphp
                <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">{{ $sbHint }}</p>
                <p class="text-lg font-semibold mt-0.5 tabular-nums {{ $sbClass }}">{{ number_format($sbAbs, 0, ',', '.') }} ₺</p>
                <p class="text-xs font-medium mt-0.5 {{ $sbClass }}">{{ $sbTitle }}</p>
            </div>
        </div>
        @endif
        <div>
            <label class="form-label">Alış faturası (opsiyonel)</label>
            <p class="text-xs text-neutral-500 mb-1">Fatura seçilmezse sipariş alımı açılmaz. Tutar yine seçilen kasadan bir kez düşer. Alış faturası kasaya ayrıca yazılmaz; yalnız tedarikçi borç hesabına bakar.</p>
            <select name="purchaseId" class="form-select">
                <option value="">— Genel ödeme —</option>
                @foreach($openPurchases as $p)
                @php $kalan = (float)$p->grandTotal - (float)($p->paidAmount ?? 0); @endphp
                <option value="{{ $p->id }}" {{ old('purchaseId') == $p->id ? 'selected' : '' }}>
                    {{ $p->purchaseNumber }} — {{ $p->supplier?->name }} (Kalan: {{ number_format($kalan, 0, ',', '.') }} ₺)
                </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Bağlı satışlar (opsiyonel)</label>
            <p class="text-xs text-neutral-500 mb-1">Bu ödemenin hangi satış / siparişlerle ilgili olduğunu işaretleyin. Birden fazla seçebilirsiniz.</p>
            @php
                $selectedSaleIds = old('saleIds', $preselectedSaleIds ?? []);
                if (! is_array($selectedSaleIds)) { $selectedSaleIds = array_filter([(string) $selectedSaleIds]); }
            @endphp
            <select name="saleIds[]" id="supplierPaymentSaleIds" multiple class="form-select" placeholder="Satış ara veya seçin...">
                @foreach($sales ?? [] as $sale)
                <option value="{{ $sale->id }}" @selected(in_array($sale->id, $selectedSaleIds, true))>
                    {{ $sale->saleNumber }} — {{ $sale->customer?->name ?? 'Müşteri' }} ({{ number_format((float) $sale->grandTotal, 0, ',', '.') }} ₺)
                </option>
                @endforeach
            </select>
            @error('saleIds')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('saleIds.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="form-label">Tutar (₺) *</label>
                <input type="text" inputmode="decimal" name="amount" required value="{{ old('amount') }}" class="form-input money-input" placeholder="0" autocomplete="off">
                @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label">Tarih *</label>
                <input type="date" name="paymentDate" required value="{{ old('paymentDate', date('Y-m-d')) }}" class="form-input">
                @error('paymentDate')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="form-label">Ödeme Tipi</label>
                <select name="paymentType" class="form-select">
                    @foreach(\App\Support\PaymentType::SELECTABLE as $value => $label)
                    <option value="{{ $value }}" {{ old('paymentType', 'nakit') == $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Kasa <span class="text-neutral-400 font-normal text-xs">(nakit/havale/KK zorunlu)</span></label>
                <select name="kasaId" class="form-select @error('kasaId') border-red-500 @enderror">
                    <option value="">Seçiniz</option>
                    @foreach($kasalar as $k)
                    <option value="{{ $k->id }}" {{ (string) old('kasaId', \App\Models\Kasa::defaultId()) === (string) $k->id ? 'selected' : '' }}>{{ $k->name }}@if($k->isDefault) (varsayılan)@endif</option>
                    @endforeach
                </select>
                @error('kasaId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label class="form-label">Referans / Açıklama</label>
            <input type="text" name="reference" value="{{ old('reference') }}" class="form-input" placeholder="Havale dekont no, çek no vb.">
        </div>
        <div>
            <label class="form-label">Not</label>
            <textarea name="notes" rows="2" class="form-input">{{ old('notes') }}</textarea>
        </div>
        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Ödeme Kaydet</button>
            <a href="{{ request()->get('supplierId') ? route('suppliers.show', request('supplierId')) : route('suppliers.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-200 text-neutral-700 rounded-lg hover:bg-slate-300 font-medium">İptal</a>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof TomSelect === 'undefined') {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js';
        s.onload = initSupplierSelect;
        document.head.appendChild(s);
    } else initSupplierSelect();
});
function initSupplierSelect() {
    const sel = document.getElementById('supplierSelect');
    if (!sel || typeof TomSelect === 'undefined') return;
    const createUrl = sel.getAttribute('data-create-url') || (window.location.pathname + '');
    new TomSelect(sel, {
        maxOptions: 100,
        placeholder: 'Tedarikçi ara veya seçin...',
        searchField: ['text'],
        onChange: function(value) {
            if (value) {
                var url = createUrl + (createUrl.indexOf('?') >= 0 ? '&' : '?') + 'supplierId=' + encodeURIComponent(value);
                window.location = url;
            } else {
                window.location = createUrl;
            }
        }
    });
    const saleSel = document.getElementById('supplierPaymentSaleIds');
    if (saleSel && !saleSel.tomselect) {
        new TomSelect(saleSel, {
            plugins: ['remove_button'],
            maxOptions: 200,
            placeholder: 'Satış ara veya seçin...',
            searchField: ['text'],
        });
    }
}
</script>
@endsection
