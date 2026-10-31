@props(['campo', 'dinamico' => true])
{{-- app.js utiliza el contenedor dinámico incluso cuando está vacío. --}}
@if ($dinamico || $errors->has($campo))
    <div class="invalid-feedback{{ $dinamico && $errors->has($campo) ? ' d-block' : '' }}" data-error="{{ $campo }}">{{ $errors->first($campo) }}</div>
@endif
