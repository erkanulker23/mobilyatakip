@extends('layouts.app')
@section('title', 'Avans Düzenle')
@section('content')
<div class="mb-6">
    <div class="flex items-center gap-2 text-sm text-neutral-500 mb-1">
        <a href="{{ route('personnel.show', $personnelAdvance->personnelId) }}" class="hover:text-neutral-900">{{ $personnelAdvance->personnel?->name ?? 'Personel' }}</a>
        <span>/</span>
        <span class="text-neutral-700">Avans düzenle</span>
    </div>
    <h1 class="page-title">Avans Düzenle</h1>
    <p class="page-desc">Tutar, tarih, kasa veya notu güncelleyin. Kasa hareketi otomatik düzeltilir.</p>
</div>

@if($errors->any())
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300 text-sm">
    <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('personnel-advances.update', $personnelAdvance) }}" class="card p-6 max-w-xl space-y-4">
    @csrf
    @method('PUT')
    <div>
        <label class="form-label">Personel</label>
        <select name="personnelId" class="form-select" required>
            <option value="">Seçin</option>
            @foreach($personnel as $p)
            <option value="{{ $p->id }}" @selected((string) old('personnelId', $personnelAdvance->personnelId) === (string) $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
        @error('personnelId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Tutar</label>
        <input type="text" name="amount" value="{{ old('amount', money($personnelAdvance->amount)) }}" class="form-input money-input" inputmode="decimal" placeholder="0" required autocomplete="off">
        @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Tarih</label>
        <input type="date" name="advanceDate" value="{{ old('advanceDate', $personnelAdvance->advanceDate?->format('Y-m-d')) }}" class="form-input" required>
        @error('advanceDate')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Kasa</label>
        <select name="kasaId" class="form-select" required>
            <option value="">Seçin</option>
            @foreach($kasalar as $k)
            <option value="{{ $k->id }}" @selected((string) old('kasaId', $personnelAdvance->kasaId) === (string) $k->id)>{{ $k->name }}@if($k->isDefault) (varsayılan)@endif</option>
            @endforeach
        </select>
        @error('kasaId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Not</label>
        <input type="text" name="note" value="{{ old('note', $personnelAdvance->note) }}" class="form-input" maxlength="500" placeholder="İsteğe bağlı">
        @error('note')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="flex gap-3 pt-1">
        <button type="submit" class="btn-primary">Kaydet</button>
        <a href="{{ route('personnel.show', $personnelAdvance->personnelId) }}" class="btn-secondary">İptal</a>
    </div>
</form>
@endsection
