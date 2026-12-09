@extends('layouts.app')
@include('partials.page-seo', \App\Support\PageSeo::supplier($supplier))
@section('content')
@php
    $totalPurchases = $supplier->purchases->where('isCancelled', false)->sum('grandTotal');
    $totalPayments = $supplier->payments->sum('amount');
    // Negatif = tedarikçiye borç, pozitif = tedarikçiden alacak
    $balance = $totalPayments - $totalPurchases;
    $balanceAbs = abs($balance);
    if ($balance < -0.005) {
        $balanceStatus = [
            'key' => 'biz_borclu',
            'badge' => 'Biz borçluyuz',
            'title' => 'Tedarikçiye borcumuz',
            'hint' => 'Bu tutarı tedarikçiye ödemeniz gerekiyor.',
            'amountClass' => 'text-red-600 dark:text-red-400',
            'badgeClass' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'iconBg' => 'bg-red-50 dark:bg-red-900/20',
            'iconClass' => 'text-red-600 dark:text-red-400',
            'cardRing' => 'ring-1 ring-red-200 dark:ring-red-800/50',
        ];
    } elseif ($balance > 0.005) {
        $balanceStatus = [
            'key' => 'tedarikci_borclu',
            'badge' => 'Tedarikçi bize borçlu',
            'title' => 'Tedarikçiden alacağımız',
            'hint' => 'Fazla ödeme yaptınız; tedarikçi size borçlu.',
            'amountClass' => 'text-emerald-600 dark:text-emerald-400',
            'badgeClass' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
            'iconBg' => 'bg-emerald-50 dark:bg-emerald-900/30',
            'iconClass' => 'text-emerald-600 dark:text-emerald-400',
            'cardRing' => 'ring-1 ring-emerald-200 dark:ring-emerald-800/50',
        ];
    } else {
        $balanceStatus = [
            'key' => 'dengede',
            'badge' => 'Borç yok',
            'title' => 'Hesap dengede',
            'hint' => 'Alış ve ödemeler eşit.',
            'amountClass' => 'text-slate-900 dark:text-white',
            'badgeClass' => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
            'iconBg' => 'bg-slate-100 dark:bg-slate-700',
            'iconClass' => 'text-neutral-500 dark:text-slate-400',
            'cardRing' => '',
        ];
    }
@endphp

@php
    $ptLabels = \App\Support\PaymentType::labels();
    $movementRows = collect();
    $purchaseIdsWithPayments = $supplier->payments
        ->pluck('purchaseId')
        ->filter()
        ->unique()
        ->all();
    foreach ($supplier->purchases->where('isCancelled', false) as $p) {
        $canDeletePurchase = (float) ($p->paidAmount ?? 0) <= 0
            && ! in_array($p->id, $purchaseIdsWithPayments, true);
        $movementRows->push([
            'id' => 'p-'.$p->id,
            'kind' => 'purchase',
            'kindLabel' => 'Sipariş alımı',
            'date' => $p->purchaseDate?->format('Y-m-d') ?? '',
            'dateLabel' => $p->purchaseDate?->format('d.m.Y') ?? '—',
            'sort' => ($p->purchaseDate?->format('Y-m-d') ?? '0000-00-00').'|'.$p->createdAt?->format('Y-m-d H:i:s'),
            'signedAmount' => -1 * (float) $p->grandTotal,
            'type' => '',
            'typeLabel' => $p->purchaseNumber ?: 'Sipariş alımı',
            'desc' => $p->displayDescription(),
            'showUrl' => route('purchases.show', $p),
            'editUrl' => route('purchases.edit', $p),
            'printUrl' => route('purchases.print', $p),
            'deleteUrl' => $canDeletePurchase ? route('purchases.destroy', $p) : '',
            'deleteConfirm' => 'Bu sipariş alımını silmek istediğinize emin misiniz?',
            'sourceHtml' => '',
        ]);
    }
    foreach ($supplier->payments as $pm) {
        $movementRows->push([
            'id' => 'm-'.$pm->id,
            'kind' => 'payment',
            'kindLabel' => 'Ödeme',
            'date' => $pm->paymentDate?->format('Y-m-d') ?? '',
            'dateLabel' => $pm->paymentDate?->format('d.m.Y') ?? '—',
            'sort' => ($pm->paymentDate?->format('Y-m-d') ?? '0000-00-00').'|'.$pm->createdAt?->format('Y-m-d H:i:s'),
            'signedAmount' => (float) ($pm->amount ?? 0),
            'type' => (string) ($pm->paymentType ?? ''),
            'typeLabel' => $ptLabels[$pm->paymentType ?? ''] ?? ucfirst($pm->paymentType ?? '—'),
            'desc' => $pm->displayDescription(),
            'showUrl' => route('supplier-payments.show', $pm),
            'editUrl' => route('supplier-payments.edit', $pm),
            'printUrl' => '',
            'deleteUrl' => route('supplier-payments.destroy', $pm),
            'deleteConfirm' => 'Bu ödemeyi silmek istediğinize emin misiniz? Kasa hareketi geri alınır.',
            'sourceHtml' => view('partials.supplier-payment-source', ['payment' => $pm, 'hideDescription' => true])->render(),
        ]);
    }
    // Kronolojik çalışan bakiye: negatif = tedarikçiye borç, pozitif = alacak
    $running = 0.0;
    $movementRows = $movementRows
        ->sortBy('sort')
        ->values()
        ->map(function (array $row) use (&$running) {
            $running += (float) $row['signedAmount'];
            $row['runningBalance'] = $running;

            return $row;
        })
        ->sortByDesc('sort')
        ->values();
@endphp
<div
    x-data="{
        showGoodsModal: @json($errors->any() && old('_form') === 'goods_received'),
        showPaymentModal: false,
        q: '',
        from: '',
        to: '',
        kind: '',
        payType: '',
        movements: @js($movementRows),
        get filteredMovements() {
            const q = (this.q || '').toLocaleLowerCase('tr');
            return this.movements.filter((row) => {
                if (this.kind && row.kind !== this.kind) return false;
                if (this.from && row.date && row.date < this.from) return false;
                if (this.to && row.date && row.date > this.to) return false;
                if (this.payType && (row.kind !== 'payment' || row.type !== this.payType)) return false;
                if (!q) return true;
                return (row.desc + ' ' + row.typeLabel + ' ' + row.kindLabel + ' ' + row.signedAmount).toLocaleLowerCase('tr').includes(q);
            });
        },
        money(n) {
            return new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 0 }).format(n || 0) + ' ₺';
        },
        balanceLabel(n) {
            const v = Number(n) || 0;
            const abs = Math.abs(v);
            const formatted = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 0 }).format(abs) + ' ₺';
            if (v < -0.005) return 'Borç ' + formatted;
            if (v > 0.005) return 'Alacak ' + formatted;
            return 'Dengede';
        }
    }"
>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-sm text-neutral-500 dark:text-slate-400 mb-1" aria-label="Breadcrumb">
            <a href="{{ route('suppliers.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400">Tedarikçiler</a>
            <span>/</span>
            <span class="text-neutral-700 dark:text-slate-300 font-medium">{{ $supplier->name }}</span>
        </nav>
        <h1 class="page-title">{{ $supplier->name }}</h1>
        <p class="page-desc">@if($supplier->code)<span class="font-mono text-neutral-500 dark:text-slate-400">{{ $supplier->code }}</span> · @endif Tedarikçi detayları ve bakiye özeti</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @include('partials.action-buttons', ['edit' => route('suppliers.edit', $supplier), 'print' => route('suppliers.print', $supplier)])
        <button type="button" @click="showGoodsModal = true" class="btn-secondary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            Sipariş Alındı
        </button>
        <a href="{{ route('supplier-payments.create', ['supplierId' => $supplier->id]) }}" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
            Tedarikçi Ödeme Yap
        </a>
    </div>
</div>

@if(session('success'))
<div class="mb-4 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-800 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

{{-- Özet kartları --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
    <div class="card p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Toplam Alış</p>
                <p class="text-xl font-semibold text-slate-900 dark:text-white mt-1 tracking-tight">{{ number_format($totalPurchases ?? 0, 0, ',', '.') }} ₺</p>
                <p class="text-xs text-neutral-500 dark:text-slate-400 mt-1">Sipariş alımları (borç)</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-700">
                <svg class="w-6 h-6 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </div>
        </div>
    </div>
    <div class="card p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">Toplam Ödenen</p>
                <p class="text-xl font-semibold text-emerald-600 dark:text-emerald-400 mt-1 tracking-tight">{{ number_format($totalPayments ?? 0, 0, ',', '.') }} ₺</p>
                <p class="text-xs text-neutral-500 dark:text-slate-400 mt-1">Yapılan ödemeler</p>
            </div>
            <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30">
                <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
        </div>
    </div>
    <div class="card p-5 {{ $balanceStatus['cardRing'] }}">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-medium text-neutral-500 dark:text-slate-400 uppercase tracking-wider">{{ $balanceStatus['title'] }}</p>
                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $balanceStatus['badgeClass'] }}">{{ $balanceStatus['badge'] }}</span>
                </div>
                <p class="text-xl font-semibold mt-1.5 tracking-tight tabular-nums {{ $balanceStatus['amountClass'] }}">
                    {{ number_format($balanceAbs, 0, ',', '.') }} ₺
                </p>
                <p class="text-xs text-neutral-500 dark:text-slate-400 mt-1 leading-relaxed">{{ $balanceStatus['hint'] }}</p>
                <p class="text-xs text-neutral-400 dark:text-slate-500 mt-1 tabular-nums">{{ number_format($totalPurchases ?? 0, 0, ',', '.') }} − {{ number_format($totalPayments ?? 0, 0, ',', '.') }} = {{ number_format($balanceAbs, 0, ',', '.') }}</p>
            </div>
            <div class="p-3 rounded-xl shrink-0 {{ $balanceStatus['iconBg'] }}">
                <svg class="w-6 h-6 {{ $balanceStatus['iconClass'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75m15.75 0h.75.75v-.75c0-.414-.336-.75-.75-.75h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"></path></svg>
            </div>
        </div>
    </div>
</div>

<div class="space-y-6">
        <div class="card overflow-hidden">
            <div class="card-header">İletişim Bilgileri</div>
            <div class="p-5">
                <dl class="space-y-3 text-sm">
                    <div><dt class="form-label">E-posta</dt><dd class="font-medium text-slate-800 dark:text-slate-200">{{ $supplier->email ?: '—' }}</dd></div>
                    <div><dt class="form-label">Telefon</dt><dd class="font-medium text-slate-800 dark:text-slate-200">{{ $supplier->phone ?: '—' }}</dd></div>
                    <div><dt class="form-label">Adres</dt><dd class="font-medium text-slate-800 dark:text-slate-200 whitespace-pre-wrap">{{ $supplier->full_address ?: '—' }}</dd></div>
                    <div><dt class="form-label">Vergi No</dt><dd class="font-medium text-slate-800 dark:text-slate-200">{{ $supplier->taxNumber ?: '—' }}</dd></div>
                    <div><dt class="form-label">Vergi Dairesi</dt><dd class="font-medium text-slate-800 dark:text-slate-200">{{ $supplier->taxOffice ?: '—' }}</dd></div>
                    <div><dt class="form-label">Durum</dt><dd><span class="inline-flex px-2.5 py-1 text-xs font-medium rounded-full {{ $supplier->isActive ? 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-700 text-neutral-500' }}">{{ $supplier->isActive ? 'Aktif' : 'Pasif' }}</span></dd></div>
                </dl>
            </div>
        </div>
        <div class="card overflow-hidden">
            <div class="card-header flex items-center justify-between">
                <span>Tedarikçinin Ürünleri</span>
                <span class="text-xs font-normal text-neutral-500 dark:text-slate-400">{{ $supplier->products->count() }} ürün</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead><tr class="border-b border-neutral-100 dark:border-slate-700"><th class="table-th">Ürün</th><th class="table-th">SKU</th><th class="table-th text-right">Fiyat</th><th class="table-th text-right">İşlem</th></tr></thead>
                    <tbody>
                        @forelse($supplier->products as $p)
                        <tr class="border-b border-slate-50 dark:border-slate-700/50 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 transition-colors">
                            <td class="table-td"><a href="{{ route('products.show', $p) }}" class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline">{{ $p->name }}</a></td>
                            <td class="table-td font-mono text-sm">{{ $p->sku ?? '—' }}</td>
                            <td class="table-td text-right font-medium">{{ number_format($p->unitPrice ?? 0, 0, ',', '.') }} ₺</td>
                            <td class="table-td text-right">@include('partials.action-buttons', ['show' => route('products.show', $p), 'edit' => route('products.edit', $p)])</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="table-td text-center text-neutral-500 dark:text-slate-400 py-8">Bu tedarikçiye ait ürün yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card overflow-hidden">
            <div class="card-header flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span>Hareketler · Sipariş alımları & ödemeler</span>
                    <p class="text-xs font-normal text-neutral-500 dark:text-slate-400 mt-0.5">Alış (−) borç yazar, ödeme (+) düşer. <span class="font-medium">Kalan</span> sütunu o tarihteki bakiyeyi gösterir.</p>
                </div>
                <span class="text-xs font-normal text-neutral-500 dark:text-slate-400" x-text="filteredMovements.length + ' / ' + movements.length + ' kayıt'"></span>
            </div>
            <div class="px-4 py-3 border-b border-neutral-100 dark:border-slate-700 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="search" x-model.debounce.200ms="q" class="form-input min-h-[40px] lg:col-span-2" placeholder="Açıklama / tip / no ara...">
                <input type="date" x-model="from" class="form-input min-h-[40px]" title="Başlangıç">
                <input type="date" x-model="to" class="form-input min-h-[40px]" title="Bitiş">
                <select x-model="kind" class="form-select min-h-[40px]">
                    <option value="">Tümü</option>
                    <option value="purchase">Sipariş alımları</option>
                    <option value="payment">Ödemeler</option>
                </select>
                <select x-model="payType" class="form-select min-h-[40px]" :disabled="kind === 'purchase'">
                    <option value="">Ödeme tipi (tümü)</option>
                    @foreach($ptLabels as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="px-4 py-2 border-b border-neutral-100 dark:border-slate-700 flex justify-end">
                <button type="button" class="btn-secondary min-h-[36px] text-sm" @click="q=''; from=''; to=''; kind=''; payType=''">Filtreyi temizle</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-neutral-100 dark:border-slate-700">
                            <th class="table-th">Tarih</th>
                            <th class="table-th">Tür</th>
                            <th class="table-th">Tip / No</th>
                            <th class="table-th">Kaynak</th>
                            <th class="table-th">Açıklama</th>
                            <th class="table-th text-right">Tutar</th>
                            <th class="table-th text-right" title="Bu hareketten sonra kalan bakiye">Kalan</th>
                            <th class="table-th text-right w-44">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in filteredMovements" :key="row.id">
                            <tr class="border-b border-slate-50 dark:border-slate-700/50 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 transition-colors">
                                <td class="table-td whitespace-nowrap" x-text="row.dateLabel"></td>
                                <td class="table-td">
                                    <span
                                        class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full"
                                        :class="row.kind === 'purchase' ? 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'"
                                        x-text="row.kindLabel"
                                    ></span>
                                </td>
                                <td class="table-td text-sm" x-text="row.typeLabel"></td>
                                <td class="table-td" x-html="row.sourceHtml || '—'"></td>
                                <td class="table-td text-sm text-neutral-600 dark:text-slate-300" x-text="row.desc || '—'"></td>
                                <td
                                    class="table-td text-right font-medium tabular-nums"
                                    :class="row.signedAmount < 0 ? 'text-red-600' : (row.signedAmount > 0 ? 'text-emerald-600' : 'text-neutral-500')"
                                    x-text="money(row.signedAmount)"
                                ></td>
                                <td
                                    class="table-td text-right text-sm font-medium tabular-nums whitespace-nowrap"
                                    :class="row.runningBalance < -0.005 ? 'text-red-600' : (row.runningBalance > 0.005 ? 'text-emerald-600' : 'text-neutral-500')"
                                    x-text="balanceLabel(row.runningBalance)"
                                ></td>
                                <td class="table-td text-right whitespace-nowrap">
                                    <a :href="row.showUrl" class="text-sm text-emerald-600 hover:underline mr-2">Görüntüle</a>
                                    <a :href="row.editUrl" class="text-sm font-medium text-neutral-900 dark:text-white hover:underline mr-2">Düzenle</a>
                                    <a x-show="row.printUrl" :href="row.printUrl" class="text-sm text-neutral-600 dark:text-slate-300 hover:underline mr-2" target="_blank">Yazdır</a>
                                    <form
                                        x-show="row.deleteUrl"
                                        method="POST"
                                        :action="row.deleteUrl"
                                        class="inline"
                                        @submit="if (!confirm(row.deleteConfirm || 'Bu kaydı silmek istediğinize emin misiniz?')) $event.preventDefault()"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="movements.length === 0">
                            <td colspan="8" class="table-td text-center text-neutral-500 dark:text-slate-400 py-8">Henüz hareket yok. «Sipariş Alındı» veya «Tedarikçi Ödeme Yap» ile kayıt ekleyin.</td>
                        </tr>
                        <tr x-show="movements.length > 0 && filteredMovements.length === 0">
                            <td colspan="8" class="table-td text-center text-neutral-500 dark:text-slate-400 py-8">Filtreye uyan hareket yok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
</div>

{{-- Sipariş alındı modal --}}
<div x-show="showGoodsModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="goods-received-title">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showGoodsModal = false"></div>
    <div class="relative w-full max-w-lg rounded-2xl bg-white dark:bg-slate-800 shadow-xl border border-neutral-200 dark:border-slate-700 overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="px-5 pt-5 pb-1">
            <h2 id="goods-received-title" class="text-lg font-semibold text-neutral-900 dark:text-neutral-100">Tedarikçiden sipariş alındı</h2>
            <p class="mt-1 text-sm text-neutral-500 dark:text-slate-400">{{ $supplier->name }} — tutar borç olarak işlenir</p>
        </div>
        <form method="POST" action="{{ route('suppliers.goods-received', $supplier) }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_form" value="goods_received">

            <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-sm text-amber-900 dark:text-amber-200">
                Sipariş alındığında tedarikçiye borç yazılır. Ödeme yaptığınızda «Tedarikçi Ödeme Yap» ile borç düşer.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="goodsAmount">Tutar (₺) *</label>
                    <input type="text" inputmode="decimal" name="amount" id="goodsAmount" required
                        value="{{ old('_form') === 'goods_received' ? old('amount') : '' }}"
                        class="form-input money-input min-h-[44px]" placeholder="0" autocomplete="off">
                    @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="goodsDate">Tarih *</label>
                    <input type="date" name="purchaseDate" id="goodsDate" required
                        value="{{ old('_form') === 'goods_received' ? old('purchaseDate', date('Y-m-d')) : date('Y-m-d') }}"
                        class="form-input min-h-[44px]" max="{{ date('Y-m-d') }}">
                    @error('purchaseDate')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="form-label" for="goodsNotes">Sipariş açıklaması *</label>
                <textarea name="notes" id="goodsNotes" rows="3" required maxlength="1000"
                    class="form-textarea"
                    placeholder="Örn: Kapı menteşesi ve vida seti, 12 adet panel...">{{ old('_form') === 'goods_received' ? old('notes') : '' }}</textarea>
                @error('notes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3 justify-end pt-2">
                <button type="button" @click="showGoodsModal = false" class="btn-secondary min-h-[44px]">İptal</button>
                <button type="submit" class="btn-primary min-h-[44px]">Borç olarak kaydet</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
