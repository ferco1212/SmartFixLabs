@extends('layouts.public')

@section('title', 'Perfil publico - ' . $user->display_store_name)
@section('meta_description', 'Perfil profesional de ' . $user->display_store_name . ' en SmartFixLabs.')

@section('content')
<div
    class="py-5 mt-5 border-bottom border-light border-opacity-10"
    @if($user->cover_image_url)
        style="background: linear-gradient(135deg, rgba(16,24,39,0.82), rgba(31,41,55,0.90)), url('{{ $user->cover_image_url }}'); background-size: cover; background-position: center;"
    @endif
>
    <div class="container py-4">
        <div class="card-glass p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row gap-4 align-items-md-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    @if($user->profile_image_url)
                        <img src="{{ $user->profile_image_url }}" alt="Foto de {{ $user->display_store_name }}" class="rounded-circle border border-info" style="width: 90px; height: 90px; object-fit: cover;">
                    @else
                        <div class="user-avatar" style="width: 90px; height: 90px; font-size: 1.8rem;">{{ strtoupper(substr($user->display_store_name, 0, 2)) }}</div>
                    @endif
                    <div>
                        <h1 class="text-white mb-1">{{ $user->display_store_name }}</h1>
                        <p class="text-info mb-0">Taller asociado</p>
                    </div>
                </div>
                <div class="d-flex flex-column flex-md-row gap-2">
                    @if(!empty($user->store_slug))
                        <a href="{{ route('store.show', $user->store_slug) }}" class="btn btn-outline-info btn-sm">
                            Ver tienda online
                        </a>
                    @endif
                    <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm">Volver al inicio</a>
                </div>
            </div>

            <p class="text-muted-theme mt-4 mb-0">
                {{ $user->public_bio ?: 'Especialista en reparacion de dispositivos.' }}
            </p>

            @if($user->contact_phone || $user->contact_email || $user->business_address || $user->business_hours || $user->website_url || $user->facebook_url || $user->instagram_url || $user->tiktok_url || $user->youtube_url)
                <hr class="my-4 border-secondary">
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap gap-2 small">
                            @if($user->contact_phone)
                                <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-phone me-1"></i>{{ $user->contact_phone }}</span>
                            @endif
                            @if($user->contact_email)
                                <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-envelope me-1"></i>{{ $user->contact_email }}</span>
                            @endif
                            @if($user->business_address)
                                <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-location-dot me-1"></i>{{ $user->business_address }}</span>
                            @endif
                            @if($user->business_hours)
                                <span class="badge bg-dark border border-secondary"><i class="fa-solid fa-clock me-1"></i>{{ $user->business_hours }}</span>
                            @endif
                            @if($user->website_url)
                                <a href="{{ $user->website_url }}" target="_blank" rel="noopener noreferrer" class="badge bg-dark border border-info text-decoration-none"><i class="fa-solid fa-globe me-1"></i>Sitio web</a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="d-inline-flex gap-2">
                            @if($user->facebook_url)<a href="{{ $user->facebook_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-facebook-f"></i></a>@endif
                            @if($user->instagram_url)<a href="{{ $user->instagram_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-instagram"></i></a>@endif
                            @if($user->tiktok_url)<a href="{{ $user->tiktok_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-tiktok"></i></a>@endif
                            @if($user->youtube_url)<a href="{{ $user->youtube_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light"><i class="fa-brands fa-youtube"></i></a>@endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
