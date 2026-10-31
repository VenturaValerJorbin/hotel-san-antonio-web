@props(['reserva'])
@if ($reserva->estado === 'confirmada' && auth()->user()?->can('reservas.checkin'))
    <a class="btn btn-sm btn-danger" href="{{ url('admin/checkin') }}?id={{ $reserva->id }}">Check-in</a>
@elseif ($reserva->estado === 'checkin' && auth()->user()?->can('reservas.checkout'))
    <form action="{{ route('admin.checkout.store') }}" method="post" class="d-inline" data-confirmar="¿Registrar el check-out y cobrar el saldo?">
        @csrf
        <input type="hidden" name="id" value="{{ $reserva->id }}">
        <button class="btn btn-sm btn-outline-danger">Check-out</button>
    </form>
@else
    <span class="text-muted">—</span>
@endif
