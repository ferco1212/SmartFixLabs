<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consultar Estado - SmartFix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5" style="max-width: 680px;">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">Consulta tu reparación</h1>
                <p class="text-muted mb-4">Ingresa tu número de ticket para ver el estado.</p>

                <form action="{{ route('tracking.search') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label for="tracking_code" class="form-label">Número de Ticket</label>
                        <input
                            type="text"
                            name="tracking_code"
                            id="tracking_code"
                            class="form-control @error('tracking_code') is-invalid @enderror"
                            placeholder="Ej: T-20260219-0001"
                            value="{{ old('tracking_code') }}"
                            required
                        >
                        @error('tracking_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">Consultar estado</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
