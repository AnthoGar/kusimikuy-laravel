<?php

namespace App\Http\Controllers;

use App\Models\LoteAlimento;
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

        return view('dashboards.admin.index', compact(
            'impacto',
            'totalUsuarios',
            'lotesActivos'
        ));
    }

    public function usuarios()
    {
        $usuarios = User::with('role')->latest()->paginate(15);

        return view('dashboards.admin.usuarios', compact('usuarios'));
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
