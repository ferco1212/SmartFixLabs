@extends('layouts.public')

@section('title', 'Marketplace de Talleres')
@section('meta_description', 'Explora catalogos publicos de talleres en SmartFixLabs.')

@push('styles')
<style>
    .marketplace-hero {
        background: linear-gradient(135deg, rgba(16,24,39,0.95), rgba(31,41,55,0.95)), url('{{ asset("images/patterns/topography.svg") }}');
        background-size: cover;
        background-position: center;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .store-card {
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .store-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.2) !important;
    }
</style>
@endpush

@section('content')
<div class="marketplace-hero py-5 mt-5">
    <div class="container text-center py-4">
        <h1 class="display-4 fw-bold text-white mb-3">Marketplace de Talleres</h1>
        <p class="lead text-muted-theme mb-0 mx-auto" style="max-width: 700px;">
            Vista previa de catalogos publicos. Entra a cada tienda para ver su catalogo completo sin sobrecargar esta pagina.
        </p>
    </div>
</div>

<div class="container py-5">
    @if($stores->count() > 0)
        <div class="row g-4">
            @foreach($stores as $store)
                <div class="col-md-6 col-lg-4">
                    <article class="card-glass p-0 overflow-hidden d-flex flex-column h-100 store-card">
                        <div class="p-4 border-bottom border-light border-opacity-10 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                @if($store->profile_image_url)
                                    <img src="{{ $store->profile_image_url }}" alt="Logo {{ $store->display_store_name }}" class="rounded-circle border border-info" style="width: 50px; height: 50px; object-fit: cover;">
                                @else
                                    <div class="user-avatar shadow-sm d-flex align-items-center justify-content-center text-white fw-bold" style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(to bottom right, var(--bs-primary), var(--bs-info));">
                                        {{ strtoupper(substr($store->display_store_name, 0, 2)) }}
                                    </div>
                                @endif
                                <div>
                                    <h3 class="h5 fw-bold mb-0 text-white">{{ $store->display_store_name }}</h3>
                                    <span class="text-muted small"><i class="fa-solid fa-store text-info me-1"></i> Taller Verificado</span>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 flex-grow-1">
                            <p class="text-light opacity-75 small">
                                {{ Str::limit($store->public_bio ?? 'Gran variedad de repuestos y accesorios en inventario. Calidad garantizada en todos nuestros productos.', 120) }}
                            </p>
                            <p class="text-primary small fw-bold mb-0 text-center bg-dark rounded py-2 border border-primary border-opacity-25">
                                <i class="fa-solid fa-box-open me-1"></i> {{ $store->public_products_count }} productos disponibles
                            </p>
                        </div>
                        <div class="p-3 mt-auto border-top border-light border-opacity-10 bg-dark bg-opacity-25">
                            <a href="{{ route('store.show', $store->store_slug) }}" class="btn btn-outline-info w-100">
                                Visitar Tienda <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center mt-5">
            {{ $stores->links() }}
        </div>
    @else
        <div class="text-center py-5 my-5">
            <div class="display-1 text-muted mb-4 opacity-50"><i class="fa-solid fa-store-slash"></i></div>
            <h2 class="text-white">Aun no hay tiendas disponibles</h2>
            <p class="text-muted">Aun no hay tiendas con catalogo publico disponibles para mostrar en este momento.</p>
        </div>
    @endif
</div>
@endsection

