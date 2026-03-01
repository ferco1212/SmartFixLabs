@extends('layouts.public')

@section('title', 'Términos y Condiciones')
@section('meta_description', 'Términos y Condiciones de uso de SmartFixLabs.')

@section('content')
<div class="container py-5 mt-5">
    <div class="card-glass p-4 p-md-5">
        <h1 class="display-5 fw-bold text-theme mb-4">Términos y Condiciones</h1>
        <div class="text-muted-theme" style="line-height: 1.8;">
            <p>Bienvenido a SmartFixLabs. Al utilizar nuestra plataforma, aceptas los siguientes términos y condiciones de uso.</p>
            
            <h3 class="h5 text-theme mt-4">1. Uso del Servicio</h3>
            <p>El software proporcionado es una herramienta para la gestión de talleres de reparación. Nos reservamos el derecho de suspender el acceso a cuentas que incurran en usos indebidos de la plataforma.</p>

            <h3 class="h5 text-theme mt-4">2. Privacidad y Datos</h3>
            <p>La información recopilada en nuestra plataforma se rige por nuestra <a href="{{ route('legal.privacy') }}" class="text-info text-decoration-none">Política de Privacidad</a>.</p>

            <h3 class="h5 text-theme mt-4">3. Responsabilidad</h3>
            <p>SmartFixLabs no se hace responsable por la pérdida de datos derivada del mal uso del sistema por parte del usuario, aunque realizamos copias de seguridad de forma periódica.</p>

            <h3 class="h5 text-theme mt-4">4. Modificaciones</h3>
            <p>Nos reservamos el derecho de modificar estos términos en cualquier momento. Los usuarios serán notificados de cambios significativos.</p>

            <p class="mt-5 text-center small">Última actualización: {{ date('d/m/Y') }}</p>
        </div>
    </div>
</div>
@endsection
