<select name="personnelId" class="form-select">
    <option value="">Tümü</option>
    @foreach($personnelOptions as $p)
    <option value="{{ $p->id }}" @selected((string) ($personnelId ?? '') === (string) $p->id)>{{ $p->name }}</option>
    @endforeach
</select>
