{{-- Sede de «Prestar llave»: píldora junto al título (con una sola sede viene elegida y no se cambia). --}}
<select id="prestamo_sede" name="sede_id" class="campo" required aria-label="Sede" data-sede-prestamo @if ($sedesPrestar->count() === 1) tabindex="-1" @endif>
    @if ($sedesPrestar->count() > 1)
        <option value="">Elige la sede</option>
    @endif
    @foreach ($sedesPrestar as $s)
        <option value="{{ $s->id }}" @selected((string) old('sede_id', $llavePrestar?->sede_id ?? $sedeSugerida) === (string) $s->id) @if ($sedeSugerida === $s->id) data-por-defecto @endif>{{ $s->nombre }}</option>
    @endforeach
</select>
