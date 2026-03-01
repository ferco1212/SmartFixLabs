<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validar Ticket {{ $trackingCode }} - SmartFix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5" style="max-width: 680px;">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">Verificacion de seguridad</h1>
                <p class="text-muted mb-4">Ingresa los ultimos 4 digitos del telefono registrado para ver el estado.</p>

                <div class="mb-3">
                    <span class="small text-muted">Ticket:</span>
                    <span class="fw-semibold">{{ $trackingCode }}</span>
                </div>

                <form action="{{ route('tracking.verify', ['trackingCode' => $trackingCode]) }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label for="phone_last4" class="form-label">Ultimos 4 digitos del telefono</label>
                        <input
                            type="text"
                            name="phone_last4"
                            id="phone_last4"
                            inputmode="numeric"
                            maxlength="4"
                            class="form-control @error('phone_last4') is-invalid @enderror"
                            placeholder="Ej: 1234"
                            value="{{ old('phone_last4') }}"
                            required
                        >
                        @error('phone_last4')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">Ver estado</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
