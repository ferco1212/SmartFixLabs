<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo {{ $repair->ticket_id }}</title>
    <style>
        :root {
            --ink: #111827;
            --muted: #4b5563;
            --line: #d1d5db;
            --paper: #ffffff;
            --accent: #1d4ed8;
            --accent-soft: #eff6ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f7f7f9;
            color: var(--ink);
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            max-width: 860px;
            margin: 22px auto;
            background: var(--paper);
            border: 1px solid #e5e7eb;
            border-top: 8px solid var(--accent);
            border-radius: 12px;
            padding: 22px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--accent);
            background: #fff;
        }

        .title {
            margin: 0;
            font-size: 26px;
            line-height: 1.1;
        }

        .subtitle {
            margin: 2px 0 0;
            color: var(--muted);
            font-size: 12px;
        }

        .ticket-box {
            min-width: 220px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fafafa;
            padding: 10px 12px;
            font-size: 12px;
        }

        .ticket-box div + div {
            margin-top: 6px;
        }

        .ticket-id {
            display: inline-block;
            font-weight: 700;
            font-size: 14px;
            color: var(--accent);
        }

        .marketing-banner {
            background: var(--accent-soft);
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 10px 12px;
            margin: 14px 0 18px;
            font-size: 13px;
        }

        .section {
            margin-top: 14px;
        }

        .section h3 {
            margin: 0 0 8px;
            font-size: 14px;
            letter-spacing: 0.2px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px 18px;
            font-size: 13px;
        }

        .muted {
            color: var(--muted);
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th, td {
            border: 1px solid var(--line);
            padding: 9px 10px;
            font-size: 13px;
        }

        th {
            background: #f3f4f6;
            text-align: left;
        }

        .right {
            text-align: right;
        }

        .total-box {
            margin-top: 14px;
            border: 1px solid #c7d2fe;
            background: #eef2ff;
            border-radius: 10px;
            padding: 11px 12px;
            text-align: right;
            font-size: 18px;
            font-weight: 700;
        }

        .footer {
            margin-top: 22px;
            padding-top: 12px;
            border-top: 1px dashed var(--line);
            font-size: 12px;
            color: var(--muted);
        }

        .powered-by {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1px solid var(--line);
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }

        .no-print {
            margin: 18px auto 24px;
            text-align: center;
        }

        .print-btn {
            border: 0;
            border-radius: 8px;
            background: #0f172a;
            color: #fff;
            font-weight: 600;
            padding: 10px 16px;
            cursor: pointer;
        }

        @page {
            size: A4;
            margin: 10mm;
        }

        @media (max-width: 680px) {
            .header {
                flex-direction: column;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .ticket-box {
                min-width: 0;
                width: 100%;
            }
        }

        @media print {
            body {
                background: #fff;
            }

            .page {
                margin: 0;
                max-width: none;
                border: 0;
                border-top: 8px solid var(--accent);
                border-radius: 0;
                box-shadow: none;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    @php
        $business = $repair->business ?: (auth()->user()?->parent ?: auth()->user());
        $businessName = trim((string) ($business->store_display_name ?? $business->name ?? 'Taller de Reparacion'));
        $accentColor = (string) ($business->dashboard_accent_color ?? '#1d4ed8');
        $isValidAccent = preg_match('/^#(?:[A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $accentColor) === 1;
        $finalAccent = $isValidAccent ? $accentColor : '#1d4ed8';
        $finalAmount = (float) ($repair->final_cost ?? $repair->estimated_cost ?? 0);
        $advanceAmount = (float) ($repair->advance_payment ?? 0);
        $balance = $finalAmount - $advanceAmount;
    @endphp

    <div class="page" style="--accent: {{ $finalAccent }};">
        <div class="header">
            <div>
                <div class="brand-wrap">
                    @if(!empty($business?->profile_image_url))
                        <img class="brand-logo" src="{{ $business->profile_image_url }}" alt="Logo {{ $businessName }}">
                    @endif
                    <div>
                        <h1 class="title">{{ $businessName }}</h1>
                        <p class="subtitle">Recibo de entrega - Servicio tecnico</p>
                    </div>
                </div>
            </div>
            <div class="ticket-box">
                <div><strong>Ticket:</strong> <span class="ticket-id">{{ $repair->ticket_id }}</span></div>
                <div><strong>Fecha:</strong> {{ now()->format('Y-m-d H:i') }}</div>
                <div><strong>Estado:</strong> {{ strtoupper((string) $repair->status) }}</div>
            </div>
        </div>

        <div class="marketing-banner">
            Gracias por elegir <strong>{{ $businessName }}</strong>. Guarda este comprobante para seguimiento de garantia y control de servicio.
        </div>

        <div class="section">
            <h3>Datos del cliente y equipo</h3>
            <div class="details-grid">
                <div><strong>Cliente:</strong> {{ $repair->customer_name }}</div>
                <div><strong>Telefono:</strong> {{ $repair->customer_phone ?? 'N/A' }}</div>
                <div><strong>Dispositivo:</strong> {{ $repair->brand->name ?? '-' }} {{ $repair->deviceModel->name ?? '-' }}</div>
                <div><strong>IMEI:</strong> {{ $repair->imei ?: 'Sin IMEI' }}</div>
            </div>
        </div>

        <div class="section">
            <h3>Resumen economico</h3>
            <table>
                <thead>
                    <tr>
                        <th>Concepto</th>
                        <th class="right">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Total de servicio</td>
                        <td class="right">${{ number_format($finalAmount, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Adelanto registrado</td>
                        <td class="right">${{ number_format($advanceAmount, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="total-box">
            Saldo pendiente: ${{ number_format($balance, 2) }}
        </div>

        <div class="footer">
            <div>
                <strong>Contacto del taller:</strong>
                {{ $business->contact_phone ?: ($business->whatsapp_phone ?: 'No registrado') }}
                @if(!empty($business->contact_email))
                    | {{ $business->contact_email }}
                @endif
                @if(!empty($business->business_address))
                    | {{ $business->business_address }}
                @endif
            </div>

            @php
                $legalEditEvent = $repair->activityLogs->where('event_type', 'legal_data_ammended')->first();
            @endphp

            @if($legalEditEvent)
                <div style="margin-top: 8px; font-size: 10px; color: #7c7c7c; font-style: italic;">
                    * ADVERTENCIA LEGAL: Algunos detalles del ingreso original (fotos, falla reportada o firma) fueron modificados o enmendados despues de la admision inicial. (Ref: {{ $legalEditEvent->created_at->format('Y-m-d H:i') }})
                </div>
            @endif
        </div>

        <div class="powered-by">
            Documento emitido por <strong>{{ $businessName }}</strong> | Operado con <strong>SmartFixLabs SaaS</strong>
        </div>
    </div>

    <div class="no-print">
        <button class="print-btn" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
</body>
</html>
