@extends('layouts.app')

@section('title', 'Configuracion')

@section('content')
<div class="container-fluid p-0">
    <h2 class="mb-4">Configuracion del Sistema</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-md-4 col-xl-3">
            <div class="card-glass p-0 overflow-hidden">
                <div class="list-group list-group-flush bg-transparent">
                    <a href="{{ route('settings.index') }}" class="list-group-item list-group-item-action bg-transparent text-theme active border-theme px-4 py-3">
                        <i class="fa-solid fa-user me-2"></i> Perfil
                    </a>
                    <a href="{{ route('settings.license') }}" class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3">
                        <i class="fa-solid fa-id-card me-2"></i> Licencia y Plan
                    </a>
                    @if(auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->isTalle()))
                        <a href="{{ route('settings.users') }}" class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3">
                            <i class="fa-solid fa-users-gear me-2"></i> Sub-cuentas / Usuarios
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8 col-xl-9">
            <div class="card-glass h-100">
                <h5 class="mb-4">Editar Perfil</h5>

                <div class="d-flex align-items-center justify-content-center mb-4">
                    <div class="position-relative">
                        @if(!empty($hasPublicStoreBranding) && $user->profile_image_url)
                            <img src="{{ $user->profile_image_url }}" alt="Foto de perfil" class="rounded-circle border border-info" style="width: 100px; height: 100px; object-fit: cover;">
                        @else
                            <div class="user-avatar" style="width: 100px; height: 100px; font-size: 2rem;">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
                        @endif
                    </div>
                </div>

                <form action="{{ route('settings.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Nombre Completo</label>
                            <input type="text" name="name" class="form-control form-control-theme" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Correo Electronico</label>
                            <input type="email" name="email" class="form-control form-control-theme" value="{{ old('email', $user->email) }}" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Nueva contrasena (opcional)</label>
                            <input type="password" name="password" class="form-control form-control-theme" placeholder="********">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Confirmar contrasena</label>
                            <input type="password" name="password_confirmation" class="form-control form-control-theme" placeholder="********">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted small">Rol actual</label>
                        <input type="text" class="form-control form-control-theme" value="{{ $user->role }}" disabled>
                    </div>

                    @if($canManagePublicStoreProfile)
                        <div class="card-glass mb-4 p-3">
                            <h6 class="mb-3">Perfil publico en landing</h6>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_public_profile" name="is_public_profile" value="1" {{ old('is_public_profile', $user->is_public_profile) ? 'checked' : '' }}>
                                <label class="form-check-label text-muted-theme" for="is_public_profile">
                                    Mostrar mi perfil en la pagina de inicio
                                </label>
                            </div>
                            <label class="form-label text-muted small">Descripcion publica (opcional)</label>
                            <textarea name="public_bio" class="form-control form-control-theme" rows="3" maxlength="500" placeholder="Ej: Reparacion de iPhone, microelectronica y soldadura avanzada.">{{ old('public_bio', $user->public_bio) }}</textarea>
                        </div>

                        @if(!empty($hasStoreSlug))
                            @php
                                $storeEnabled = old('enable_public_store', !empty($user->store_slug));
                                $storeSlugValue = old('store_slug', $user->store_slug ?? '');
                                $previewSlug = $storeSlugValue !== '' ? $storeSlugValue : 'tu-tienda';
                            @endphp
                            <div class="card-glass mb-4 p-3">
                                <h6 class="mb-3">Tienda publica (marketplace)</h6>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="enable_public_store" name="enable_public_store" value="1" {{ $storeEnabled ? 'checked' : '' }}>
                                    <label class="form-check-label text-muted-theme" for="enable_public_store">
                                        Publicar mi catalogo en la landing y habilitar link compartible
                                    </label>
                                </div>

                                <label class="form-label text-muted small" for="store_slug">Slug de tienda (URL personalizada)</label>
                                <div class="input-group mb-2">
                                    <span class="input-group-text">/tienda/</span>
                                    <input
                                        id="store_slug"
                                        type="text"
                                        name="store_slug"
                                        class="form-control form-control-theme"
                                        value="{{ $storeSlugValue }}"
                                        placeholder="mi-taller"
                                        pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                                    >
                                </div>
                                <small class="text-muted d-block">
                                    Solo minusculas, numeros y guiones. Ejemplo: <code>{{ url('/tienda/' . $previewSlug) }}</code>
                                </small>

                                @if(!empty($hasPublicStoreBranding))
                                    <div class="mt-3">
                                        <label class="form-label text-muted small" for="store_display_name">Nombre publico de la tienda</label>
                                        <input
                                            id="store_display_name"
                                            type="text"
                                            name="store_display_name"
                                            class="form-control form-control-theme"
                                            value="{{ old('store_display_name', $user->store_display_name) }}"
                                            placeholder="Ej: SmartFix Labs Center"
                                            maxlength="120"
                                        >
                                    </div>
                                @endif
                            </div>
                        @endif
                    @else
                        <div class="alert alert-info mb-4">
                            La configuración de perfil público y tienda está reservada para cuentas Individuales, Talleres y Super Administradores.
                        </div>
                    @endif

                    @if($canManagePublicStoreProfile && !empty($hasPublicStoreBranding))
                        <div class="card-glass mb-4 p-3">
                            <h6 class="mb-3">Imagenes de perfil y portada</h6>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="profile_image">Foto de perfil (logo)</label>
                                    <input id="profile_image" type="file" name="profile_image" accept="image/*" class="form-control form-control-theme">
                                    <small class="text-muted d-block mt-1">JPG/PNG/WEBP, max 4MB.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="cover_image">Foto de portada</label>
                                    <input id="cover_image" type="file" name="cover_image" accept="image/*" class="form-control form-control-theme">
                                    <small class="text-muted d-block mt-1">JPG/PNG/WEBP, max 6MB.</small>
                                </div>
                            </div>

                            @if($user->cover_image_url)
                                <div class="rounded overflow-hidden border border-theme">
                                    <img src="{{ $user->cover_image_url }}" alt="Portada actual" class="w-100" style="max-height: 180px; object-fit: cover;">
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($canManagePublicStoreProfile && !empty($hasPublicStoreContact))
                        <div class="card-glass mb-4 p-3">
                            <h6 class="mb-3">Redes y contacto publico</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="website_url">Sitio web</label>
                                    <input id="website_url" type="url" name="website_url" class="form-control form-control-theme" value="{{ old('website_url', $user->website_url) }}" placeholder="https://misitio.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="contact_email">Email de contacto</label>
                                    <input id="contact_email" type="email" name="contact_email" class="form-control form-control-theme" value="{{ old('contact_email', $user->contact_email) }}" placeholder="contacto@taller.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="contact_phone">Telefono</label>
                                    <input id="contact_phone" type="text" name="contact_phone" class="form-control form-control-theme" value="{{ old('contact_phone', $user->contact_phone) }}" placeholder="+51 999 999 999" maxlength="40">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="whatsapp_phone">WhatsApp</label>
                                    <input id="whatsapp_phone" type="text" name="whatsapp_phone" class="form-control form-control-theme" value="{{ old('whatsapp_phone', $user->whatsapp_phone) }}" placeholder="+51999999999" maxlength="40">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="business_address">Direccion</label>
                                    <input id="business_address" type="text" name="business_address" class="form-control form-control-theme" value="{{ old('business_address', $user->business_address) }}" placeholder="Av. Principal 123" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="business_hours">Horario</label>
                                    <input id="business_hours" type="text" name="business_hours" class="form-control form-control-theme" value="{{ old('business_hours', $user->business_hours) }}" placeholder="Lun-Sab 9:00 a 19:00" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="facebook_url">Facebook</label>
                                    <input id="facebook_url" type="url" name="facebook_url" class="form-control form-control-theme" value="{{ old('facebook_url', $user->facebook_url) }}" placeholder="https://facebook.com/mi-taller">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="instagram_url">Instagram</label>
                                    <input id="instagram_url" type="url" name="instagram_url" class="form-control form-control-theme" value="{{ old('instagram_url', $user->instagram_url) }}" placeholder="https://instagram.com/mi-taller">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="tiktok_url">TikTok</label>
                                    <input id="tiktok_url" type="url" name="tiktok_url" class="form-control form-control-theme" value="{{ old('tiktok_url', $user->tiktok_url) }}" placeholder="https://tiktok.com/@mi-taller">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="youtube_url">YouTube</label>
                                    <input id="youtube_url" type="url" name="youtube_url" class="form-control form-control-theme" value="{{ old('youtube_url', $user->youtube_url) }}" placeholder="https://youtube.com/@mi-taller">
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(!empty($hasDashboardTheme))
                        @php
                            $dashboardAccent = old('dashboard_accent_color', $user->dashboard_accent_color ?: '#2563ea');
                        @endphp
                        <div class="card-glass mb-4 p-3">
                            <h6 class="mb-3">Apariencia del Dashboard</h6>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="dashboard_accent_color">Color principal</label>
                                    <div class="d-flex align-items-center gap-2">
                                        <input id="dashboard_accent_color" type="color" name="dashboard_accent_color" class="form-control form-control-color" value="{{ $dashboardAccent }}" title="Selecciona color principal">
                                        <input type="text" class="form-control form-control-theme" value="{{ $dashboardAccent }}" readonly>
                                    </div>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="use_default_dashboard_accent" name="use_default_dashboard_accent" value="1" {{ old('use_default_dashboard_accent') ? 'checked' : '' }}>
                                        <label class="form-check-label text-muted-theme" for="use_default_dashboard_accent">
                                            Usar color predeterminado
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small" for="dashboard_background">Fondo de dashboard</label>
                                    <input id="dashboard_background" type="file" name="dashboard_background" accept="image/*" class="form-control form-control-theme">
                                    <small class="text-muted d-block mt-1">JPG/PNG/WEBP, max 6MB.</small>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="remove_dashboard_background" name="remove_dashboard_background" value="1">
                                        <label class="form-check-label text-muted-theme" for="remove_dashboard_background">
                                            Quitar fondo actual
                                        </label>
                                    </div>
                                </div>
                            </div>

                            @if($user->dashboard_background_url)
                                <div class="rounded overflow-hidden border border-theme">
                                    <img src="{{ $user->dashboard_background_url }}" alt="Fondo actual del dashboard" class="w-100" style="max-height: 180px; object-fit: cover;">
                                </div>
                            @endif
                        </div>
                    @endif

                    @if(!$canManagePublicStoreProfile)
                        <div class="alert alert-info border border-info mb-4">
                            <i class="fa-solid fa-circle-info me-2"></i><strong>Nota:</strong> Solo las cuentas Individuales, Talleres y Super Administradores pueden editar el branding público (fotos y urls de perfil, así como la tienda online). Tu rol actual te permite unicamente personalizar el dashboard de trabajo.
                        </div>
                    @endif

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary-glow px-4">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const colorInput = document.getElementById('dashboard_accent_color');
        const colorText = colorInput?.parentElement?.querySelector('input[type="text"]');
        const useDefault = document.getElementById('use_default_dashboard_accent');

        const syncDashboardColorState = () => {
            if (!colorInput) {
                return;
            }

            if (colorText) {
                colorText.value = colorInput.value;
            }

            if (useDefault) {
                colorInput.disabled = useDefault.checked;
            }
        };

        colorInput?.addEventListener('input', syncDashboardColorState);
        useDefault?.addEventListener('change', syncDashboardColorState);
        syncDashboardColorState();
    });
</script>
@endpush
