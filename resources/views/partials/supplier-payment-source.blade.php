@php
    /** @var \App\Models\SupplierPayment $payment */
    $customerPayment = $payment->customerPayment;
    $hideDescription = ! empty($hideDescription);
    $payDesc = $payment->displayDescription();
    $linkedSales = $payment->relationLoaded('sales') ? $payment->sales : collect();
@endphp
@if($customerPayment?->sale)
    @php $coverage = \App\Support\CustomerPaymentSaleCoverage::label($customerPayment); @endphp
    <div class="space-y-0.5">
        @if($customerPayment->customer)
            <div class="text-xs text-neutral-500 dark:text-slate-400">{{ $customerPayment->customer->name }}</div>
        @endif
        <div>
            <a href="{{ route('sales.show', $customerPayment->sale) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">{{ $customerPayment->sale->saleNumber }}</a>
            @if($coverage)
                <span class="text-xs text-neutral-500 dark:text-slate-400">· {{ $coverage }}</span>
            @endif
        </div>
        @if(! $hideDescription && $payDesc !== '')
            <div class="text-xs text-neutral-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($payDesc, 60) }}</div>
        @endif
    </div>
@elseif($payment->purchaseId && $payment->purchase)
    <div class="space-y-0.5">
        <a href="{{ route('purchases.show', $payment->purchase) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">{{ $payment->purchase->purchaseNumber }}</a>
        @if($linkedSales->isNotEmpty())
            <div class="text-xs text-neutral-500 dark:text-slate-400">
                @foreach($linkedSales->take(3) as $sale)
                    <a href="{{ route('sales.show', $sale) }}" class="hover:underline text-emerald-600 dark:text-emerald-400">{{ $sale->saleNumber }}</a>@if(! $loop->last), @endif
                @endforeach
                @if($linkedSales->count() > 3) +{{ $linkedSales->count() - 3 }}@endif
            </div>
        @endif
        @if(! $hideDescription && $payDesc !== '')
            <div class="text-xs text-neutral-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($payDesc, 60) }}</div>
        @endif
    </div>
@elseif($linkedSales->isNotEmpty())
    <div class="space-y-0.5">
        @foreach($linkedSales->take(3) as $sale)
            <div>
                <a href="{{ route('sales.show', $sale) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">{{ $sale->saleNumber }}</a>
                @if($sale->customer)
                    <span class="text-xs text-neutral-500 dark:text-slate-400">· {{ $sale->customer->name }}</span>
                @endif
            </div>
        @endforeach
        @if($linkedSales->count() > 3)
            <div class="text-xs text-neutral-500">+{{ $linkedSales->count() - 3 }} satış</div>
        @endif
        @if(! $hideDescription && $payDesc !== '')
            <div class="text-xs text-neutral-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($payDesc, 60) }}</div>
        @endif
    </div>
@else
    {{ (! $hideDescription && $payDesc !== '') ? $payDesc : '—' }}
@endif
