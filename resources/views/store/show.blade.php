@extends('layouts.public')

@section('title', $store->display_store_name . ' - Catalogo')
@section('meta_description', 'Catalogo publico de ' . $store->display_store_name . ' en SmartFixLabs.')

@push('styles')
<style>
    .store-hero {
        background: linear-gradient(135deg, rgba(16,24,39,0.95), rgba(31,41,55,0.95)), url('{{ asset("images/patterns/circuit-board.svg") }}');
        background-size: cover;
        background-position: center;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .store-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        background: var(--bs-primary);
        color: white;
        border: 4px solid var(--bs-dark);
        box-shadow: 0 0 20px rgba(0,0,0,0.5);
    }
    .product-card {
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.2) !important;
    }
    .product-img-wrapper {
        height: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,0.02);
        border-bottom: 1px solid rgba(255,255,255,0.05);
        overflow: hidden;
    }
    .product-img-wrapper img {
        max-height: 100%;
        object-fit: contain;
    }
    .product-img-wrapper i {
        font-size: 4rem;
        color: rgba(255,255,255,0.1);
    }
</style>
@endpush

@section('content')
<div
    class="store-hero py-5 mt-5"
    @if($store->cover_image_url)
        style="background: linear-gradient(135deg, rgba(16,24,39,0.82), rgba(31,41,55,0.90)), url('{{ $store->cover_image_url }}'); background-size: cover; background-position: center;"
    @endif
>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8 d-flex align-items-center gap-4">
                @if($store->profile_image_url)
                    <img src="{{ $store->profile_image_url }}" alt="Logo {{ $store->display_store_name }}" class="store-avatar" style="object-fit: cover;">
                @else
                    <div class="store-avatar">
                        {{ strtoupper(substr($store->display_store_name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <h1 class="text-white fw-bold mb-1">{{ $store->display_store_name }}</h1>
                    <p class="text-muted mb-2"><i class="fa-solid fa-store me-1 text-info"></i> Tienda Oficial Autorizada</p>
                    @if($store->public_bio)
                        <p class="text-light opacity-75 small mb-0">{{ $store->public_bio }}</p>
                    @else
                        <p class="text-light opacity-75 small mb-0">Ofrecemos repuestos y accesorios de la mejor calidad. Contacta con nosotros para cualquier informacion.</p>
                    @endif
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-4 mt-md-0">
                @php
                    $waTarget = preg_replace('/\D+/', '', $store->whatsapp_phone ?? '');
                    $waMessage = urlencode('Hola estoy viendo el catalogo de ' . $store->display_store_name);
                    $waUrl = $waTarget !== '' ? "https://wa.me/{$waTarget}?text={$waMessage}" : "https://wa.me/?text={$waMessage}";
                @endphp
                <a href="{{ route('store.index') }}" class="btn btn-outline-info mb-2 w-100 w-md-auto"><i class="fa-solid fa-arrow-left me-2"></i>Volver al Marketplace</a>
                <br>
                <a href="{{ route('profile.public', $store->id) }}" class="btn btn-outline-light mb-2 w-100 w-md-auto"><i class="fa-solid fa-id-card me-2"></i>Ver Perfil Profesional</a>
                <br>
                <button class="btn btn-primary-glow w-100 w-md-auto" onclick="window.open('{{ $waUrl }}', '_blank')">
                    <i class="fa-brands fa-whatsapp me-2"></i>Contactar Taller
                </button>
                @if($store->website_url)
                    <br>
                    <a href="{{ $store->website_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-info mt-2 w-100 w-md-auto">
                        <i class="fa-solid fa-globe me-2"></i>Web
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@if($store->contact_phone || $store->contact_email || $store->business_address || $store->business_hours || $store->facebook_url || $store->instagram_url || $store->tiktok_url || $store->youtube_url)
    <div class="container mt-4">
        <div class="card-glass p-3">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap gap-2 small">
                        @if($store->contact_phone)
                            <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-phone me-1"></i>{{ $store->contact_phone }}</span>
                        @endif
                        @if($store->contact_email)
                            <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-envelope me-1"></i>{{ $store->contact_email }}</span>
                        @endif
                        @if($store->business_address)
                            <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-location-dot me-1"></i>{{ $store->business_address }}</span>
                        @endif
                        @if($store->business_hours)
                            <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-clock me-1"></i>{{ $store->business_hours }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex gap-2">
                        @if($store->facebook_url)<a href="{{ $store->facebook_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-facebook-f"></i></a>@endif
                        @if($store->instagram_url)<a href="{{ $store->instagram_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-instagram"></i></a>@endif
                        @if($store->tiktok_url)<a href="{{ $store->tiktok_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-tiktok"></i></a>@endif
                        @if($store->youtube_url)<a href="{{ $store->youtube_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-youtube"></i></a>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-white h3 mb-0">Catalogo de Productos</h2>
        <span class="badge bg-dark border border-secondary text-light px-3 py-2">{{ $products->total() }} Articulos</span>
    </div>

    @if($products->count() > 0)
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card card-glass product-card">
                        <div class="product-img-wrapper">
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                            @else
                                <i class="fa-solid fa-box-open"></i>
                            @endif
                        </div>
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-primary bg-opacity-25 text-primary mb-2 align-self-start">{{ $product->category ?? 'General' }}</span>
                            <h3 class="h6 text-white fw-bold mb-1">{{ $product->name }}</h3>
                            @if($product->sku)
                                <small class="text-muted mb-3 d-block">SKU: {{ $product->sku }}</small>
                            @else
                                <div class="mb-3"></div>
                            @endif
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="fs-5 fw-bold text-success">${{ number_format($product->price, 2) }}</span>
                                @if($product->stock > 0)
                                    <span class="small text-info"><i class="fa-solid fa-check-circle me-1"></i>En Stock</span>
                                @else
                                    <span class="small text-danger"><i class="fa-solid fa-times-circle me-1"></i>Agotado</span>
                                @endif
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top border-light border-opacity-10 p-3">
                            <button class="btn btn-sm btn-outline-info w-100" onclick="window.open('https://wa.me/?text=Hola,%20me%20interesa%20el%20producto%20{{ urlencode($product->name) }}%20del%20catalogo.', '_blank')">
                                <i class="fa-brands fa-whatsapp me-1"></i> Consultar
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center mt-5">
            {{ $products->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <div class="display-1 text-muted mb-4 opacity-50"><i class="fa-solid fa-store-slash"></i></div>
            <h3 class="text-white">Este taller aun no ha publicado productos</h3>
            <p class="text-muted">El catalogo publico esta vacio en este momento. Vuelve mas tarde.</p>
        </div>
    @endif
</div>
@endsection

