<select name="supplierId" class="form-select">
    <option value="">Tümü</option>
    @foreach($suppliers as $s)
    <option value="{{ $s->id }}" @selected((string) ($supplierId ?? '') === (string) $s->id)>{{ $s->name }}</option>
    @endforeach
</select>
