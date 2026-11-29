<?php

namespace App\Services;

use App\Models\LoteAlimento;
use App\Models\SolicitudCancelacion;
use App\Models\SolicitudRescate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cancelación de solicitudes de rescate.
 *
 * - Solicitud pendiente: el comedor la cancela directamente.
 * - Solicitud aceptada (traslado aún pendiente): el comedor pide la cancelación
 *   y el donante la aprueba o rechaza. Al aprobar se devuelve el stock al lote.
 */
class CancelarSolicitudRescate
{
    /** El comedor cancela una solicitud que todavía no fue respondida. */
    public function cancelarPendiente(int $solicitudId, int $comedorUserId): SolicitudRescate
    {
        return DB::transaction(function () use ($solicitudId, $comedorUserId) {
            $solicitud = SolicitudRescate::with('comedor')
                ->whereKey($solicitudId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->verificarPropietario($solicitud, $comedorUserId);

            if ($solicitud->estado !== 'pendiente') {
                throw new RuntimeException('Solo se pueden cancelar directamente solicitudes pendientes.');
            }

            $solicitud->update([
                'estado' => 'cancelada',
                'respondido_at' => now(),
            ]);

            return $solicitud;
        });
    }

    /** El comedor pide cancelar una solicitud ya aceptada. */
    public function solicitarCancelacion(int $solicitudId, int $comedorUserId, string $razon): SolicitudCancelacion
    {
        return DB::transaction(function () use ($solicitudId, $comedorUserId, $razon) {
            $solicitud = SolicitudRescate::with('comedor')
                ->whereKey($solicitudId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->verificarPropietario($solicitud, $comedorUserId);

            if ($solicitud->estado !== 'aceptada') {
                throw new RuntimeException('Solo se puede pedir la cancelación de solicitudes aceptadas.');
            }

            $traslado = $solicitud->traslado;

            if ($traslado && $traslado->estado !== 'pendiente') {
                throw new RuntimeException('El traslado ya está en curso o finalizado y no puede cancelarse.');
            }

            if ($solicitud->cancelaciones()->where('estado', 'pendiente')->exists()) {
                throw new RuntimeException('Ya existe una solicitud de cancelación pendiente.');
            }

            return SolicitudCancelacion::create([
                'solicitud_id' => $solicitud->id,
                'requested_by' => $comedorUserId,
                'razon' => $razon,
                'estado' => 'pendiente',
            ]);
        });
    }

    /** El donante aprueba o rechaza la cancelación pedida por el comedor. */
    public function resolverCancelacion(int $cancelacionId, int $donanteId, bool $aprobar): SolicitudCancelacion
    {
        return DB::transaction(function () use ($cancelacionId, $donanteId, $aprobar) {
            $cancelacion = SolicitudCancelacion::whereKey($cancelacionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cancelacion->estado !== 'pendiente') {
                throw new RuntimeException('Esta solicitud de cancelación ya fue resuelta.');
            }

            $solicitud = SolicitudRescate::whereKey($cancelacion->solicitud_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lote = LoteAlimento::whereKey($solicitud->lot_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lote->donor_id !== $donanteId) {
                throw new AuthorizationException('No tienes permiso para resolver esta cancelación.');
            }

            if ($aprobar) {
                $traslado = $solicitud->traslado()->lockForUpdate()->first();

                if ($traslado && $traslado->estado !== 'pendiente') {
                    throw new RuntimeException('El traslado ya está en curso o finalizado y no puede cancelarse.');
                }

                if ($solicitud->estado !== 'aceptada') {
                    throw new RuntimeException('La solicitud ya no está aceptada.');
                }

                // Devolver el stock comprometido al lote.
                $lote->disponible_kg = round(
                    min((float) $lote->cantidad_kg, (float) $lote->disponible_kg + (float) $solicitud->cantidad_kg),
                    2
                );

                if ($lote->estado === 'agotado' && $lote->recojo_maximo->isFuture() && $lote->expiracion->isFuture()) {
                    $lote->estado = 'disponible';
                }

                $lote->save();

                $traslado?->update(['estado' => 'cancelado']);
                $solicitud->update(['estado' => 'cancelada']);
            }

            $cancelacion->update([
                'estado' => $aprobar ? 'aprobada' : 'rechazada',
                'reviewed_by' => $donanteId,
                'revisado_at' => now(),
            ]);

            return $cancelacion;
        });
    }

    private function verificarPropietario(SolicitudRescate $solicitud, int $comedorUserId): void
    {
        if (!$solicitud->comedor || (int) $solicitud->comedor->user_id !== $comedorUserId) {
            throw new AuthorizationException('Esta solicitud no pertenece a tu comedor.');
        }
    }
}
