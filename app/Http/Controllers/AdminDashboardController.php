<?php

namespace App\Http\Controllers;

use App\Models\ComedorPopular;
use App\Models\LoteAlimento;
use App\Models\SolicitudRescate;
use App\Models\Traslado;
use App\Models\User;
use App\Services\AsignarColaboradoresTraslado;
use App\Services\CalcularImpacto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AdminDashboardController extends Controller
{
    public function index(CalcularImpacto $calcularImpacto)
    {
        $impacto = $calcularImpacto->ejecutar();
        $totalUsuarios = User::count();
        $lotesActivos = LoteAlimento::where('estado', 'disponible')->count();
        $trasladosPendientes = Traslado::whereIn('estado', ['pendiente', 'en_camino'])->count();

        // 1. Lotes agrupados por estado (Dona)
        $lotesPorEstado = LoteAlimento::select('estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->toArray();

        // 2. Kilos publicados por categoría (Barras)
        $kilosPorCategoria = DB::table('lotes_alimentos')
            ->join('categorias_alimentos', 'lotes_alimentos.category_id', '=', 'categorias_alimentos.id')
            ->select('categorias_alimentos.nombre', DB::raw('SUM(lotes_alimentos.cantidad_kg) as total_kg'))
            ->groupBy('categorias_alimentos.nombre')
            ->orderByDesc('total_kg')
            ->get();

        // 3. Solicitudes de los últimos 7 días (Línea)
        $solicitudesPorDia = SolicitudRescate::select(
                DB::raw('DATE(created_at) as fecha'),
                DB::raw('COUNT(*) as total')
            )
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->pluck('total', 'fecha')
            ->toArray();

        $fechasUltimos7Dias = [];
        $conteosUltimos7Dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = now()->subDays($i)->format('Y-m-d');
            $fechasUltimos7Dias[] = now()->subDays($i)->format('d/m');
            $conteosUltimos7Dias[] = $solicitudesPorDia[$fecha] ?? 0;
        }

        // 4. Últimos lotes publicados para vista rápida
        $ultimosLotes = LoteAlimento::with(['donante', 'categoria'])
            ->latest()
            ->take(5)
            ->get();

       return view('dashboards.admin.index', compact(
            'impacto',
            'totalUsuarios',
            'lotesActivos',
            'trasladosPendientes',
            'lotesPorEstado',
            'kilosPorCategoria',
            'fechasUltimos7Dias',
            'conteosUltimos7Dias',
            'ultimosLotes',
            'comedoresMapa',
            'trasladosActivosMapa'
        ));

        // 5. Datos territoriales para el mapa de Cusco (comedores activos y traslados en curso)
        $comedoresMapa = ComedorPopular::with('user')
            ->whereHas('user', fn($q) => $q->where('is_active', true))
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->get()
            ->map(function ($comedor) {
                $entregasCount = SolicitudRescate::where('comedor_id', $comedor->id)
                    ->where('estado', 'entregada')
                    ->count();
        
                return [
                    'id'               => $comedor->id,
                    'nombre'           => $comedor->nombre,
                    'distrito'         => $comedor->distrito,
                    'direccion'        => $comedor->direccion,
                    'raciones_diarias' => (int) $comedor->raciones_diarias,
                    'refrigeracion'    => (bool) $comedor->tiene_refrigeracion,
                    'lat'              => (float) $comedor->latitud,
                    'lng'              => (float) $comedor->longitud,
                    'entregas'         => $entregasCount,
                ];
            })
            ->values();
        
        $trasladosActivosMapa = Traslado::with(['solicitud.comedor', 'solicitud.lote', 'colaboradores'])
            ->whereIn('estado', ['pendiente', 'en_camino'])
            ->get()
            ->filter(fn($t) => $t->solicitud?->comedor?->latitud && $t->solicitud?->comedor?->longitud)
            ->map(function ($t) {
                return [
                    'id'          => $t->id,
                    'estado'      => $t->estado,
                    'alimento'    => $t->solicitud->lote->nombre ?? 'Alimento',
                    'cantidad_kg' => $t->solicitud->cantidad_solicitada_kg ?? 0,
                    'comedor'     => $t->solicitud->comedor->nombre,
                    'colaborador' => $t->colaboradores->pluck('name')->join(', ') ?: 'Sin asignar',
                    'lat'         => (float) $t->solicitud->comedor->latitud,
                    'lng'         => (float) $t->solicitud->comedor->longitud,
                ];
            })
            ->values();
    }

    public function usuarios()
    {
        $usuarios = User::with('role')
            ->orderBy('is_active', 'asc')
            ->latest()
            ->paginate(15);

        $pendientesCount = User::where('is_active', false)->count();

        $comedoresPorUsuario = ComedorPopular::whereIn('user_id', $usuarios->pluck('id'))
            ->get()
            ->keyBy('user_id');

        return view('dashboards.admin.usuarios', compact(
            'usuarios',
            'pendientesCount',
            'comedoresPorUsuario'
        ));
    }

    public function toggleUsuario(User $user)
    {
        $resultado = DB::transaction(function () use ($user) {
            $usuario = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($usuario->is_active && $usuario->id === Auth::id()) {
                return 'self';
            }

            if (
                $usuario->is_active &&
                $usuario->role?->slug === 'administrador'
            ) {
                $administradoresActivos = User::where('is_active', true)
                    ->whereHas('role', function ($query) {
                        $query->where('slug', 'administrador');
                    })
                    ->lockForUpdate()
                    ->get(['id']);

                if ($administradoresActivos->count() <= 1) {
                    return 'last_admin';
                }
            }

            $usuario->is_active = !$usuario->is_active;
            $usuario->save();

            return 'updated';
        });

        if ($resultado === 'self') {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        if ($resultado === 'last_admin') {
            return back()->with('error', 'No puedes desactivar al último administrador activo del sistema.');
        }

        return back()->with('success', 'Estado del usuario actualizado.');
    }

    public function aprobarUsuario(User $user)
    {
        if ($user->is_active) {
            return back()->with('info', 'Esta cuenta ya se encuentra activa.');
        }

        $user->update(['is_active' => true]);

        return back()->with('success', "La cuenta de {$user->name} ({$user->role?->name}) fue aprobada y ya puede iniciar sesión.");
    }

    public function rechazarUsuario(User $user)
    {
        if ($user->id === Auth::id() || $user->role?->slug === 'administrador') {
            return back()->with('error', 'No puedes rechazar o eliminar una cuenta de administrador.');
        }

        if ($user->is_active) {
            return back()->with('error', 'Solo puedes rechazar solicitudes pendientes. Para cuentas activas usa Desactivar.');
        }

        $nombre = $user->name;

        DB::transaction(function () use ($user) {
            ComedorPopular::where('user_id', $user->id)->delete();
            $user->delete();
        });

        return back()->with('success', "La solicitud de apertura de cuenta de {$nombre} fue rechazada y eliminada.");
    }

    public function traslados()
    {
        $traslados = Traslado::with([
            'solicitud.lote',
            'solicitud.comedor',
            'colaboradores',
            'entrega'
        ])
            ->latest()
            ->paginate(12);

        $colaboradores = User::where('is_active', true)
            ->whereHas('role', fn($query) => $query->where('slug', 'colaborador'))
            ->get();

        return view('dashboards.admin.traslados', compact(
            'traslados',
            'colaboradores'
        ));
    }

    public function asignarColaborador(
        Request $request,
        Traslado $traslado,
        AsignarColaboradoresTraslado $asignarService
    ) {
        $datos = $request->validate([
            'colaborador_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        try {
            $asignarService->ejecutar(
                $traslado->id,
                [(int) $datos['colaborador_id']]
            );

            return back()->with('success', 'Colaborador asignado al traslado.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function lotes()
    {
        $lotes = LoteAlimento::with(['donante', 'categoria'])
            ->latest()
            ->paginate(12);

        return view('dashboards.admin.lotes', compact('lotes'));
    }

    public function rechazarLote(LoteAlimento $lote)
    {
        $resultado = DB::transaction(function () use ($lote) {
            $loteActual = LoteAlimento::whereKey($lote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loteActual->solicitudes()->where('estado', 'entregada')->exists()) {
                return 'has_deliveries';
            }

            if ($loteActual->estado === 'rechazado') {
                return 'already_rejected';
            }

            $loteActual->update([
                'estado' => 'rechazado',
            ]);

            return 'rejected';
        });

        if ($resultado === 'has_deliveries') {
            return back()->with('error', 'No puedes rechazar un lote que ya cuenta con entregas completadas.');
        }

        if ($resultado === 'already_rejected') {
            return back()->with('error', 'Este lote ya se encuentra rechazado.');
        }

        return back()->with('success', 'El lote fue rechazado y retirado del catálogo público.');
    }

    public function eliminarLote(LoteAlimento $lote)
    {
        if ($lote->solicitudes()->exists()) {
            return back()->with(
                'error',
                'Este lote ya tiene solicitudes registradas. Usa "Rechazar" para retirarlo sin perder la trazabilidad.'
            );
        }

        $imagen = $lote->imagen;
        $lote->delete();

        if ($imagen) {
            Storage::disk('public')->delete($imagen);
        }

        return back()->with('success', 'El lote fue eliminado permanentemente del sistema.');
    }
}
