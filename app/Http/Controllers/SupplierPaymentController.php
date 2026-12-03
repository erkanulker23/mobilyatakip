<?php

namespace App\Http\Controllers;

use App\Models\Kasa;
use App\Models\KasaHareket;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\AuditService;
use App\Support\PaymentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierPaymentController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function show(SupplierPayment $supplierPayment)
    {
        $supplierPayment->load([
            'supplier',
            'kasa',
            'purchase',
            'sales.customer',
            'customerPayment.customer',
            'customerPayment.sale',
        ]);

        return view('supplier-payments.show', compact('supplierPayment'));
    }

    public function edit(SupplierPayment $supplierPayment)
    {
        $supplierPayment->load(['supplier', 'purchase', 'sales']);
        $kasalar = Kasa::activeForSelect()->get();
        $openPurchases = Purchase::with('supplier')
            ->where('supplierId', $supplierPayment->supplierId)
            ->where('isCancelled', false)
            ->whereRaw('(grandTotal - COALESCE(paidAmount, 0)) > 0')
            ->orderBy('purchaseDate', 'desc')
            ->get();
        if ($supplierPayment->purchaseId && ! $openPurchases->contains('id', $supplierPayment->purchaseId)) {
            $openPurchases = $openPurchases->prepend($supplierPayment->purchase)->values();
        }
        $sales = $this->linkableSales($supplierPayment->sales->pluck('id')->all());

        return view('supplier-payments.edit', compact('supplierPayment', 'kasalar', 'openPurchases', 'sales'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('isActive', true)->orderBy('name')->get();
        $kasalar = Kasa::activeForSelect()->get();
        $supplierId = $request->get('supplierId');
        $openPurchases = Purchase::with('supplier')
            ->when($supplierId, fn ($q) => $q->where('supplierId', $supplierId))
            ->where('isCancelled', false)
            ->whereRaw('(grandTotal - COALESCE(paidAmount, 0)) > 0')
            ->orderBy('purchaseDate', 'desc')
            ->get();

        $supplierBalance = null;
        if ($supplierId) {
            $supplier = Supplier::with(['purchases', 'payments'])->find($supplierId);
            if ($supplier) {
                $borc = (float) $supplier->purchases->where('isCancelled', false)->sum('grandTotal');
                $alacak = (float) $supplier->payments->sum('amount');
                $supplierBalance = (object) [
                    'borc' => $borc,
                    'alacak' => $alacak,
                    'bakiye' => $alacak - $borc,
                ];
            }
        }

        $preselectedSaleIds = $this->normalizeIdList($request->input('saleIds', []));
        $sales = $this->linkableSales($preselectedSaleIds);

        return view('supplier-payments.create', compact(
            'suppliers',
            'kasalar',
            'openPurchases',
            'supplierId',
            'supplierBalance',
            'sales',
            'preselectedSaleIds'
        ));
    }

    public function store(Request $request)
    {
        if ($request->filled('amount')) {
            $request->merge(['amount' => money_parse($request->input('amount'))]);
        }

        $validated = $request->validate([
            'supplierId' => 'required|exists:suppliers,id',
            'purchaseId' => 'nullable|exists:purchases,id',
            'amount' => 'required|numeric|min:0.01',
            'paymentDate' => 'required|date',
            'paymentType' => PaymentType::validationRule(),
            'kasaId' => 'nullable|exists:kasa,id',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'saleIds' => 'nullable|array',
            'saleIds.*' => 'uuid|exists:sales,id',
        ]);
        $saleIds = $this->normalizeIdList($validated['saleIds'] ?? []);
        unset($validated['saleIds']);

        $validated['paymentType'] = $validated['paymentType'] ?? 'nakit';
        if (! empty($validated['kasaId'])) {
            $kasa = Kasa::find($validated['kasaId']);
            if ($kasa) {
                $validated['paymentType'] = PaymentType::syncPaymentTypeWithKasa($validated['paymentType'], $kasa);
            }
        }
        $kasaError = PaymentType::validateKasaSelection(
            $validated['kasaId'] ?? null,
            $validated['paymentType'],
            PaymentType::requiresKasa($validated['paymentType'])
        );
        if ($kasaError) {
            return back()->withInput()->withErrors(['kasaId' => $kasaError]);
        }

        if (! empty($validated['purchaseId'])) {
            $purchase = Purchase::findOrFail($validated['purchaseId']);
            if ($purchase->supplierId !== $validated['supplierId']) {
                return back()->withInput()->with('error', 'Seçilen alış bu tedarikçiye ait değil.');
            }
            $remaining = (float) $purchase->grandTotal - (float) ($purchase->paidAmount ?? 0);
            if ($validated['amount'] > $remaining) {
                return back()->withInput()->with('error', 'Alış kalan tutar '.number_format($remaining, 2).' ₺. Girilen tutar daha fazla olamaz.');
            }
        }

        DB::transaction(function () use ($validated, $saleIds) {
            $payment = SupplierPayment::create($validated);
            $payment->sales()->sync($saleIds);
            $this->auditService->logCreate('supplier_payment', $payment->id, [
                'amount' => $validated['amount'],
                'supplierId' => $validated['supplierId'],
                'saleIds' => $saleIds,
            ]);
            if (! empty($validated['purchaseId'])) {
                Purchase::where('id', $validated['purchaseId'])->increment('paidAmount', $validated['amount']);
            }
            if (! empty($validated['kasaId'])) {
                KasaHareket::create([
                    'kasaId' => $validated['kasaId'],
                    'type' => 'cikis',
                    'amount' => -(float) $validated['amount'],
                    'movementDate' => $validated['paymentDate'],
                    'description' => $this->kasaDescription($validated, $saleIds),
                    'createdBy' => auth()->id() ?: null,
                    'refType' => 'supplier_payment',
                    'refId' => $payment->id,
                ]);
            }
        });

        return redirect()->route('suppliers.show', $validated['supplierId'])->with('success', 'Tedarikçi ödemesi kaydedildi.');
    }

    public function update(Request $request, SupplierPayment $supplierPayment)
    {
        if ($request->filled('amount')) {
            $request->merge(['amount' => money_parse($request->input('amount'))]);
        }

        $validated = $request->validate([
            'purchaseId' => 'nullable|exists:purchases,id',
            'amount' => 'required|numeric|min:0.01',
            'paymentDate' => 'required|date',
            'paymentType' => PaymentType::validationRule(),
            'kasaId' => 'nullable|exists:kasa,id',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'saleIds' => 'nullable|array',
            'saleIds.*' => 'uuid|exists:sales,id',
        ]);
        $saleIds = $this->normalizeIdList($validated['saleIds'] ?? []);
        unset($validated['saleIds']);

        $validated['paymentType'] = $validated['paymentType'] ?? 'nakit';
        if (! empty($validated['kasaId'])) {
            $kasa = Kasa::find($validated['kasaId']);
            if ($kasa) {
                $validated['paymentType'] = PaymentType::syncPaymentTypeWithKasa($validated['paymentType'], $kasa);
            }
        }
        $kasaError = PaymentType::validateKasaSelection(
            $validated['kasaId'] ?? null,
            $validated['paymentType'],
            PaymentType::requiresKasa($validated['paymentType'])
        );
        if ($kasaError) {
            return back()->withInput()->withErrors(['kasaId' => $kasaError]);
        }

        if (! empty($validated['purchaseId'])) {
            $purchase = Purchase::findOrFail($validated['purchaseId']);
            if ($purchase->supplierId !== $supplierPayment->supplierId) {
                return back()->withInput()->with('error', 'Seçilen alış bu tedarikçiye ait değil.');
            }
            $currentPaid = (float) ($purchase->paidAmount ?? 0);
            $adjust = ($supplierPayment->purchaseId === $validated['purchaseId']) ? (float) $supplierPayment->amount : 0;
            $maxAllowed = (float) $purchase->grandTotal - $currentPaid + $adjust;
            if ($validated['amount'] > $maxAllowed) {
                return back()->withInput()->with('error', 'Tutar alış kalanından fazla olamaz. İzin verilen: '.number_format($maxAllowed, 2, ',', '.').' ₺');
            }
        }

        $oldAmount = (float) $supplierPayment->amount;
        $oldPurchaseId = $supplierPayment->purchaseId;
        $newAmount = (float) $validated['amount'];
        $newPurchaseId = $validated['purchaseId'] ?? null;
        $newKasaId = $validated['kasaId'] ?? null;

        DB::transaction(function () use ($validated, $supplierPayment, $oldAmount, $oldPurchaseId, $newAmount, $newPurchaseId, $newKasaId, $saleIds) {
            $oldData = ['amount' => $supplierPayment->amount, 'purchaseId' => $supplierPayment->purchaseId, 'kasaId' => $supplierPayment->kasaId];
            $supplierPayment->update($validated);
            $supplierPayment->sales()->sync($saleIds);
            $this->auditService->logUpdate('supplier_payment', $supplierPayment->id, $oldData, [
                'amount' => $validated['amount'],
                'purchaseId' => $validated['purchaseId'] ?? null,
                'kasaId' => $validated['kasaId'] ?? null,
                'saleIds' => $saleIds,
            ]);

            if ($oldPurchaseId) {
                Purchase::where('id', $oldPurchaseId)->decrement('paidAmount', $oldAmount);
            }
            if (! empty($newPurchaseId)) {
                Purchase::where('id', $newPurchaseId)->increment('paidAmount', $newAmount);
            }

            $oldHareket = KasaHareket::where('refType', 'supplier_payment')->where('refId', $supplierPayment->id)->first();
            if ($oldHareket) {
                $oldHareket->delete();
            }

            if (! empty($newKasaId)) {
                $payload = array_merge($validated, ['supplierId' => $supplierPayment->supplierId]);
                KasaHareket::create([
                    'kasaId' => $newKasaId,
                    'type' => 'cikis',
                    'amount' => -(float) $newAmount,
                    'movementDate' => $validated['paymentDate'],
                    'description' => $this->kasaDescription($payload, $saleIds),
                    'createdBy' => auth()->id() ?: null,
                    'refType' => 'supplier_payment',
                    'refId' => $supplierPayment->id,
                ]);
            }
        });

        return redirect()->route('supplier-payments.show', $supplierPayment)->with('success', 'Tedarikçi ödemesi güncellendi.');
    }

    public function destroy(SupplierPayment $supplierPayment)
    {
        $supplierId = $supplierPayment->supplierId;
        DB::transaction(function () use ($supplierPayment) {
            if ($supplierPayment->purchaseId) {
                Purchase::where('id', $supplierPayment->purchaseId)->decrement('paidAmount', (float) $supplierPayment->amount);
            }
            $hareket = KasaHareket::where('refType', 'supplier_payment')->where('refId', $supplierPayment->id)->first();
            if ($hareket) {
                $hareket->delete();
            }
            $supplierPayment->sales()->detach();
            $this->auditService->logDelete('supplier_payment', $supplierPayment->id, [
                'amount' => (float) $supplierPayment->amount,
                'supplierId' => $supplierPayment->supplierId,
            ]);
            $supplierPayment->delete();
        });

        return redirect()->route('suppliers.show', $supplierId)->with('success', 'Tedarikçi ödemesi silindi.');
    }

    /** @param  list<string>  $keepIds */
    private function linkableSales(array $keepIds = [])
    {
        return Sale::with('customer')
            ->where(function ($q) use ($keepIds) {
                $q->where('isCancelled', false)
                    ->whereRaw('(grandTotal - COALESCE(paidAmount, 0)) > 0.005');
                if ($keepIds !== []) {
                    $q->orWhereIn('id', $keepIds);
                }
            })
            ->orderByDesc('saleDate')
            ->limit(200)
            ->get();
    }

    /** @return list<string> */
    private function normalizeIdList(mixed $raw): array
    {
        if (! is_array($raw)) {
            $raw = $raw ? [$raw] : [];
        }

        return array_values(array_unique(array_filter(array_map('strval', $raw))));
    }

    /** @param  list<string>  $saleIds */
    private function kasaDescription(array $validated, array $saleIds = []): string
    {
        $supplier = Supplier::find($validated['supplierId'] ?? null);
        $purchase = ! empty($validated['purchaseId']) ? Purchase::find($validated['purchaseId']) : null;
        $paymentTypeLabel = PaymentType::labels()[$validated['paymentType'] ?? ''] ?? '';
        $desc = 'Tedarikçi ödemesi - '.($supplier?->name ?? 'Tedarikçi');
        if ($paymentTypeLabel) {
            $desc .= ' ('.$paymentTypeLabel.')';
        }
        if ($purchase) {
            $desc .= ' - Fatura: '.$purchase->purchaseNumber;
        }
        if ($saleIds !== []) {
            $numbers = Sale::whereIn('id', $saleIds)->pluck('saleNumber')->all();
            if ($numbers !== []) {
                $desc .= ' - Satış: '.implode(', ', $numbers);
            }
        }
        $ref = trim((string) ($validated['reference'] ?? ''));
        $notes = trim((string) ($validated['notes'] ?? ''));
        $extra = ($ref !== '' && $notes !== '' && strcasecmp($ref, $notes) !== 0)
            ? $ref.' · '.$notes
            : ($ref !== '' ? $ref : $notes);
        if ($extra !== '') {
            $desc .= ' - '.$extra;
        }

        return $desc;
    }
}
