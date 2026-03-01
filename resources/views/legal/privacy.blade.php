@extends('layouts.public')

@section('title', 'Política de Privacidad')
@section('meta_description', 'Política de Privacidad y protección de datos de SmartFixLabs.')

@section('content')
<div class="container py-5 mt-5">
    <div class="card-glass p-4 p-md-5">
        <h1 class="display-5 fw-bold text-theme mb-4">Política de Privacidad</h1>
        <div class="text-muted-theme" style="line-height: 1.8;">
            <p>En SmartFixLabs valoramos su privacidad y protegemos sus datos de forma segura. Esta política describe cómo recopilamos y tratamos su información.</p>
            
            <h3 class="h5 text-theme mt-4">1. Tipos de Datos Recopilados</h3>
            <p>Recopilamos información necesaria para la operación de la plataforma, como correos electrónicos, nombres, datos de contacto de clientes, e información de reparaciones ("Tickets").</p>

            <h3 class="h5 text-theme mt-4">2. Uso de la Información</h3>
            <p>Los datos ingresados se utilizan exclusivamente para brindar el software como servicio (SaaS). No compartimos, vendemos, ni alquilamos información de los usuarios o sus clientes a terceros con fines comerciales.</p>

            <h3 class="h5 text-theme mt-4">3. Seguridad de Datos</h3>
            <p>Implementamos medidas de seguridad estándar en la industria (incluyendo encriptación en tránsito y reposo) para proteger su información contra accesos no autorizados.</p>

            <h3 class="h5 text-theme mt-4">4. Derechos del Usuario</h3>
            <p>Puedes solicitar la exportación o eliminación completa de los datos de tu taller contactando al soporte técnico a través de nuestro canal de ayuda.</p>

            <p class="mt-5 text-center small">Última actualización: {{ date('d/m/Y') }}</p>
        </div>
    </div>
</div>
@endsection
