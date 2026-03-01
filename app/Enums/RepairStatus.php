<?php

namespace App\Enums;

enum RepairStatus: string
{
    case Pending = 'pending';
    case Diagnostic = 'diagnostic';
    case Diagnosing = 'diagnosing';
    case InProgress = 'in_progress';
    case Repairing = 'repairing';
    case Testing = 'testing';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Pending => 'Pendiente / Ingreso',
            self::Diagnostic => 'En Diagnóstico',
            self::Diagnosing => 'Diagnosticando',
            self::InProgress => 'En Progreso',
            self::Repairing => 'Reparando',
            self::Testing => 'En Pruebas / QA',
            self::Ready => 'Listo para Entregar',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }
}
