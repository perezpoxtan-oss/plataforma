{{-- Sede del diálogo «Prestar Llave» (arriba si hay varias; en «Más datos» si es una sola). --}}
<select id="prestamo_sede" name="sede_id" class="campo" required data-sede-prestamo>
    @if ($sedesPrestar->count() > 1)
        <option value="">-- Seleccionar --</option>
    @endif
    @foreach ($sedesPrestar as $s)
        <option value="{{ $s->id }}" @selected((string) old('sede_id', $llavePrestar?->sede_id ?? $sedeSugerida) === (string) $s->id) @if ($sedeSugerida === $s->id) data-por-defecto @endif>{{ $s->nombre }}</option>
    @endforeach
</select>
