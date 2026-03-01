@extends('layouts.app')

@section('title', 'Notificaciones')
@section('header', 'Mis Notificaciones')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-glass border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom border-light border-opacity-10 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-white">Central de Notificaciones</h5>
                @if(auth()->user()->unreadNotifications->count() > 0)
                    <button class="btn btn-sm btn-outline-info" onclick="window.markAllNotificationsRead(this)">
                        <i class="fa-solid fa-check-double me-1"></i> Marcar todas leídas
                    </button>
                @endif
            </div>
            
            <div class="card-body p-0">
                <div class="list-group list-group-flush bg-transparent">
                    @forelse(auth()->user()->notifications()->paginate(15) as $notification)
                        @php
                            $data = $notification->data;
                            $icon = $data['icon'] ?? 'fa-bell';
                            $color = $data['color'] ?? 'info';
                            $title = $data['title'] ?? 'Nueva Notificación';
                            $message = $data['message'] ?? '';
                            $actionUrl = '#';
                            
                            if (isset($data['type']) && $data['type'] === 'ticket_transfer') {
                                if (isset($data['repair_id'])) {
                                    $actionUrl = route('repairs.show', $data['repair_id']);
                                }
                            }
                        @endphp
                        
                        <a href="{{ $actionUrl }}" class="list-group-item list-group-item-action bg-transparent border-bottom border-light border-opacity-10 py-3 {{ $notification->unread() ? 'bg-dark bg-opacity-25' : '' }}">
                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-{{ $color }} bg-opacity-10 p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                                    <i class="fa-solid {{ $icon }} text-{{ $color }}"></i>
                                </div>
                                
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                                        <h6 class="mb-0 text-white text-truncate fw-bold {{ $notification->unread() ? '' : 'opacity-75' }}">
                                            {{ $title }}
                                        </h6>
                                        <small class="text-muted ms-2 text-nowrap" style="font-size: 0.75rem;">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </small>
                                    </div>
                                    <p class="mb-0 text-muted-theme small {{ $notification->unread() ? '' : 'opacity-75' }}">
                                        {{ $message }}
                                    </p>
                                    @if(isset($data['type']) && $data['type'] === 'ticket_transfer')
                                        <span class="badge bg-warning text-dark mt-2">Transferencia Intersucursal</span>
                                    @endif
                                </div>
                                
                                @if($notification->unread())
                                    <div class="ms-2 mt-2">
                                        <span class="badge bg-info p-1 border border-info rounded-circle" style="width: 10px; height: 10px; display: inline-block;"></span>
                                    </div>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-5">
                            <i class="fa-regular fa-bell-slash text-muted opacity-50 display-1 mb-3"></i>
                            <h5 class="text-muted">No tienes notificaciones</h5>
                            <p class="text-muted-theme small mb-0">Cuando recibas alertas del sistema aparecerán aquí.</p>
                        </div>
                    @endforelse
                </div>
            </div>
            
            @if(auth()->user()->notifications()->count() > 0)
                <div class="card-footer bg-transparent border-top border-light border-opacity-10 py-3">
                    {{ auth()->user()->notifications()->paginate(15)->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.markAllNotificationsRead = function(btn) {
        if (!btn) return;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Procesando...';
        btn.disabled = true;

        fetch('{{ route('notifications.mark-all-read') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.ok) {
                // Refresh the page to update the list and badges globally
                window.location.reload();
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Error al marcar notificaciones',
                    showConfirmButton: false,
                    timer: 3000
                });
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(err => {
            console.error(err);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    };
</script>
@endpush
