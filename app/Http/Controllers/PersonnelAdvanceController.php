<?php

namespace App\Http\Controllers;

use App\Models\Kasa;
use App\Models\KasaHareket;
use App\Models\Personnel;
use App\Models\PersonnelAdvance;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PersonnelAdvanceController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function create(Request $request)
    {
        $personnel = Personnel::query()->where('isActive', true)->orderBy('name')->get();
        $kasalar = Kasa::activeForSelect()->get();
        $personnelId = $request->query('personnelId');

        return view('personnel-advances.create', compact('personnel', 'kasalar', 'personnelId'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedAdvance($request);

        if (! \Illuminate\Support\Facades\Schema::hasTable('personnel_advances')) {
            return back()->withInput()->with('error', 'Avans tablosu yok. Sunucuda veritabanı güncellemesi çalıştırılmalı.');
        }

        $validated['period'] = 'gunluk';
        $validated['createdBy'] = auth()->id() ?: null;

        $advance = PersonnelAdvance::create($validated);
        $advance->load('personnel');
        $this->syncKasaHareket($advance);

        $this->auditService->logCreate('personnel_advance', $advance->id, [
            'personnelId' => $advance->personnelId,
            'amount' => (float) $advance->amount,
            'advanceDate' => $advance->advanceDate?->toDateString(),
        ]);

        return redirect()->route('personnel.show', $advance->personnelId)
            ->with('success', 'Personel avansı carisine işlendi.');
    }

    public function edit(PersonnelAdvance $personnelAdvance)
    {
        $personnelAdvance->load('personnel');
        $personnel = Personnel::query()
            ->where(function ($q) use ($personnelAdvance) {
                $q->where('isActive', true)->orWhere('id', $personnelAdvance->personnelId);
            })
            ->orderBy('name')
            ->get();
        $kasalar = Kasa::activeForSelect()->get();

        return view('personnel-advances.edit', compact('personnelAdvance', 'personnel', 'kasalar'));
    }

    public function update(Request $request, PersonnelAdvance $personnelAdvance)
    {
        $validated = $this->validatedAdvance($request);
        $oldData = [
            'personnelId' => $personnelAdvance->personnelId,
            'amount' => (float) $personnelAdvance->amount,
            'advanceDate' => $personnelAdvance->advanceDate?->toDateString(),
            'kasaId' => $personnelAdvance->kasaId,
            'note' => $personnelAdvance->note,
        ];

        $personnelAdvance->update($validated);
        $personnelAdvance->load('personnel');
        $this->syncKasaHareket($personnelAdvance);

        $this->auditService->logUpdate('personnel_advance', $personnelAdvance->id, $oldData, [
            'personnelId' => $personnelAdvance->personnelId,
            'amount' => (float) $personnelAdvance->amount,
            'advanceDate' => $personnelAdvance->advanceDate?->toDateString(),
            'kasaId' => $personnelAdvance->kasaId,
            'note' => $personnelAdvance->note,
        ]);

        return redirect()->route('personnel.show', $personnelAdvance->personnelId)
            ->with('success', 'Personel avansı güncellendi.');
    }

    public function destroy(PersonnelAdvance $personnelAdvance)
    {
        KasaHareket::where('refType', 'personnel_advance')->where('refId', $personnelAdvance->id)->delete();
        $personnelId = $personnelAdvance->personnelId;
        $this->auditService->logDelete('personnel_advance', $personnelAdvance->id, [
            'amount' => (float) $personnelAdvance->amount,
        ]);
        $personnelAdvance->delete();

        return redirect()->back(fallback: route('personnel.show', $personnelId))
            ->with('success', 'Personel avansı silindi.');
    }

    /** @return array{personnelId: string, amount: float, advanceDate: string, kasaId: string, note: ?string} */
    private function validatedAdvance(Request $request): array
    {
        if ($request->filled('amount')) {
            $request->merge(['amount' => money_parse($request->input('amount'))]);
        }

        return $request->validate([
            'personnelId' => 'required|exists:personnel,id',
            'amount' => 'required|numeric|min:0.01',
            'advanceDate' => 'required|date',
            'kasaId' => 'required|exists:kasa,id',
            'note' => 'nullable|string|max:500',
        ]);
    }

    private function syncKasaHareket(PersonnelAdvance $advance): void
    {
        KasaHareket::where('refType', 'personnel_advance')->where('refId', $advance->id)->delete();

        KasaHareket::create([
            'kasaId' => $advance->kasaId,
            'type' => 'cikis',
            'amount' => -(float) $advance->amount,
            'movementDate' => $advance->advanceDate,
            'description' => $advance->cariLabel().($advance->note ? ' · '.$advance->note : ''),
            'createdBy' => auth()->id() ?: null,
            'refType' => 'personnel_advance',
            'refId' => $advance->id,
        ]);
    }
}
