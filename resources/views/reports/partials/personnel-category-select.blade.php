<select name="category" class="form-select">
    <option value="">Tümü</option>
    @foreach($categoryOptions as $value => $label)
    <option value="{{ $value }}" @selected((string) ($category ?? '') === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
