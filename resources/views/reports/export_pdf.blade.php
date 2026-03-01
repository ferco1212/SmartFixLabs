<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Reparaciones - {{ $stats['range_label'] }}</title>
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
            background: #fff;
            color: var(--ink);
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            font-size: 12px;
        }

        .page {
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--accent);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .brand-title {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            color: var(--accent);
        }

        .report-info {
            text-align: right;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 25px;
        }

        .summary-card {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            background: #fafafa;
        }

        .summary-value {
            font-size: 18px;
            font-weight: bold;
            display: block;
            margin-bottom: 4px;
        }

        .summary-label {
            color: var(--muted);
            font-size: 10px;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background: #f3f4f6;
            border: 1px solid var(--line);
            padding: 8px;
            text-align: left;
            font-weight: bold;
        }

        td {
            border: 1px solid var(--line);
            padding: 8px;
        }

        .text-right { text-align: right; }
        
        .badge {
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-delivered { background: #dcfce7; color: #166534; }
        .status-repairing { background: #dbeafe; color: #1e40af; }
        .status-pending { background: #f3f4f6; color: #374151; }
        .status-diagnosing { background: #fef9c3; color: #854d0e; }

        .footer {
            margin-top: 30px;
            border-top: 1px solid var(--line);
            padding-top: 10px;
            font-size: 10px;
            color: var(--muted);
            text-align: center;
        }

        @media print {
            .no-print { display: none; }
        }

        .print-btn-container {
            text-align: center;
            padding: 20px;
            background: #f3f4f6;
        }

        .print-btn {
            background: #111827;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    @php
        $business = auth()->user()->parent ?: auth()->user();
        $businessName = $business->store_display_name ?: $business->name;
    @endphp

    <div class="no-print print-btn-container">
        <button class="print-btn" onclick="window.print()">Imprimir / Guardar como PDF</button>
        <a href="{{ route('reports.index') }}" style="margin-left: 10px; color: #4b5563;">Volver a Reportes</a>
    </div>

    <div class="page">
        <div class="header">
            <div>
                <h1 class="brand-title">{{ $businessName }}</h1>
                <p style="margin: 5px 0 0; color: var(--muted);">Resumen Operativo de Reparaciones</p>
            </div>
            <div class="report-info">
                <div><strong>Rango:</strong> {{ $stats['range_label'] }}</div>
                <div><strong>Alcance:</strong> {{ $stats['scope_label'] }}</div>
                <div><strong>Fecha de Emisión:</strong> {{ now()->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <span class="summary-value">{{ $stats['total'] }}</span>
                <span class="summary-label">Total Tickets</span>
            </div>
            <div class="summary-card" style="border-left: 4px solid #166534;">
                <span class="summary-value">{{ $stats['delivered'] }}</span>
                <span class="summary-label">Entregados</span>
            </div>
            <div class="summary-card" style="border-left: 4px solid #1e40af;">
                <span class="summary-value">{{ $stats['repairing'] }}</span>
                <span class="summary-label">En Curso</span>
            </div>
            <div class="summary-card" style="border-left: 4px solid #854d0e;">
                <span class="summary-value">${{ number_format($stats['total_estimated'], 2) }}</span>
                <span class="summary-label">Estimado Bruto</span>
            </div>
        </div>

        <h3 style="margin-bottom: 10px;">Detalle de Reparaciones</h3>
        <table>
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Dispositivo</th>
                    <th>Estado</th>
                    <th class="text-right">Costo Est.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($repairs as $repair)
                <tr>
                    <td><strong>{{ $repair->ticket_id }}</strong></td>
                    <td>{{ $repair->created_at->format('d/m/Y') }}</td>
                    <td>{{ $repair->customer_name }}</td>
                    <td>{{ $repair->brand->name ?? '-' }} {{ $repair->deviceModel->name ?? '-' }}</td>
                    <td>
                        <span class="badge status-{{ strtolower($repair->status) }}">
                            {{ $repair->status }}
                        </span>
                    </td>
                    <td class="text-right">${{ number_format($repair->estimated_cost, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted); padding: 20px;">
                        No se encontraron reparaciones en este rango y alcance.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            Documento generado por <strong>SmartFixLabs</strong> para {{ $businessName }}. 
            @if($scope === 'global') * Este reporte incluye datos de TODA la plataforma. @endif
        </div>
    </div>
</body>
</html>
