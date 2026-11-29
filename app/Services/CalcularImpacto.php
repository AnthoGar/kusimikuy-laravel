<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CalcularImpacto
{
    public function ejecutar(): array
    {
        // Consultar únicamente entregas de traslados finalizados.
        $resultado = DB::table('entregas')
            ->join(
                'traslados',
                'entregas.traslado_id',
                '=',
                'traslados.id'
            )
            ->join(
                'solicitudes_rescate',
                'traslados.solicitud_id',
                '=',
                'solicitudes_rescate.id'
            )
            ->where('traslados.estado', 'entregado')
            ->selectRaw('
                COALESCE(
                    SUM(entregas.cantidad_recibida_kg),
                    0
                ) AS kg_rescatados,

                COUNT(DISTINCT entregas.id)
                    AS entregas_completadas,

                COUNT(DISTINCT solicitudes_rescate.comedor_id)
                    AS comedores_beneficiados,

                COUNT(DISTINCT solicitudes_rescate.id)
                    AS solicitudes_atendidas
            ')
            ->first();

        $kgRescatados = round((float) $resultado->kg_rescatados, 2);

        // Total de alimento publicado por los donantes (denominador de la TRA).
        $kgPublicados = (float) DB::table('lotes_alimentos')->sum('cantidad_kg');

        // Tasa de Rescate Alimentario (TRA) = rescatado / publicado * 100.
        $tasaRescate = $kgPublicados > 0
            ? round(($kgRescatados / $kgPublicados) * 100, 1)
            : 0.0;

        // Raciones nutricionales complementadas y CO2 evitado (factores en config/kusimikuy.php).
        $raciones = round($kgRescatados * (float) config('kusimikuy.raciones_por_kg'), 0);
        $co2Evitado = round($kgRescatados * (float) config('kusimikuy.co2_por_kg'), 2);

        // Devolver los indicadores en un arreglo.
        return [
            'kg_rescatados' => $kgRescatados,

            'kg_publicados' => round($kgPublicados, 2),

            'tasa_rescate' => $tasaRescate,

            'raciones_complementadas' => (int) $raciones,

            'co2_evitado_kg' => $co2Evitado,

            'entregas_completadas' =>
            (int) $resultado->entregas_completadas,

            'comedores_beneficiados' =>
            (int) $resultado->comedores_beneficiados,

            'solicitudes_atendidas' =>
            (int) $resultado->solicitudes_atendidas,
        ];
    }
}
