<?php

namespace App\Http\Controllers;

use App\Models\ComedorPopular;
use App\Models\Entrega;
use App\Models\LoteAlimento;
use App\Models\SolicitudRescate;
use App\Models\Traslado;
use App\Models\CategoriaAlimento;
use App\Services\CancelarSolicitudRescate;
use App\Services\RegistrarEntrega;
use Illuminate\Http\Request;
use Throwable;

class ComedorDashboardController extends Controller
{
    public function index(Request $request)
    {
        $comedor = ComedorPopular::where('user_id', $request->user()->id)->first();

        if (!$comedor) {
            return redirect()->route('comedor.perfil')
                ->with('info', 'Completa primero los datos de tu comedor popular para solicitar alimentos.');
        }

        $solicitudesActivas = SolicitudRescate::where('comedor_id', $comedor->id)
            ->whereIn('estado', ['pendiente', 'aceptada'])
            ->count();

        $entregasRecibidas = Entrega::whereHas('traslado.solicitud', fn($q) => $q->where('comedor_id', $comedor->id))
            ->count();

        $kgRecibidos = Entrega::whereHas('traslado.solicitud', fn($q) => $q->where('comedor_id', $comedor->id))
            ->sum('cantidad_recibida_kg');

        return view('dashboards.comedor.index', compact(
            'comedor',
            'solicitudesActivas',
            'entregasRecibidas',
            'kgRecibidos'
        ));
    }

    public function perfil(Request $request)
    {
        $comedor = ComedorPopular::where('user_id', $request->user()->id)->first();
        return view('dashboards.comedor.perfil', compact('comedor'));
    }

    public function guardarPerfil(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['required', 'string', 'max:255'],
            'distrito' => ['required', 'string', 'max:100'],
            'raciones_diarias' => ['required', 'integer', 'min:1'],
            'tiene_refrigeracion' => ['nullable', 'boolean'],
            'nombre_contacto' => ['nullable', 'string', 'max:150'],
            'latitud'  => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $datos['user_id'] = $request->user()->id;
        $datos['tiene_refrigeracion'] = $request->boolean('tiene_refrigeracion');

        ComedorPopular::updateOrCreate(
            ['user_id' => $request->user()->id],
            $datos
        );

        return redirect()->route('comedor.dashboard')
            ->with('success', 'Datos del comedor guardados correctamente.');
    }

    public function catalogo(Request $request)
    {
        // 1. Vencimiento automático: marca como 'vencido' todo lote disponible cuya fecha ya pasó
        LoteAlimento::where('estado', 'disponible')
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '<', now()->toDateString())
            ->update(['estado' => 'vencido']);

        // 2. Consulta base de lotes disponibles y con stock
        $query = LoteAlimento::with(['donante', 'categoria'])
            ->where('estado', 'disponible')
            ->where('cantidad_kg', '>', 0);

        // Filtro por palabra clave (nombre o descripción)
        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('nombre', 'like', "%{$termino}%")
                  ->orWhere('descripcion', 'like', "%{$termino}%");
            });
        }

        // Filtro por categoría
        if ($request->filled('categoria')) {
            $query->where('category_id', $request->input('categoria'));
        }

        // Filtro por urgencia de caducidad
        $urgencia = $request->input('urgencia');
        if ($urgencia === 'hoy') {
            $query->whereDate('fecha_caducidad', '<=', now()->toDateString());
        } elseif ($urgencia === '48h') {
            $query->whereDate('fecha_caducidad', '<=', now()->addDays(2)->toDateString());
        } elseif ($urgencia === 'refrigerados') {
            $query->where('requiere_refrigeracion', true);
        }

        // Ordenar priorizando los que vencen más pronto
        $lotes = $query
            ->orderByRaw('CASE WHEN fecha_caducidad IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('fecha_caducidad', 'asc')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categorias = CategoriaAlimento::orderBy('nombre')->get();

        // Conteo rápido de lotes urgentes (vencen hoy o mañana)
        $urgentesCount = LoteAlimento::where('estado', 'disponible')
            ->where('cantidad_kg', '>', 0)
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '<=', now()->addDay()->toDateString())
            ->count();

        return view('dashboards.comedor.catalogo', compact(
            'lotes',
            'categorias',
            'urgentesCount'
        ));
    }

    public function solicitarRescate(Request $request, LoteAlimento $lote)
    {
        $comedor = ComedorPopular::where('user_id', $request->user()->id)->firstOrFail();

        $datos = $request->validate([
            'cantidad_kg' => ['required', 'numeric', 'gt:0', 'max:' . $lote->disponible_kg],
        ]);

        if ($lote->estado !== 'disponible' || $lote->recojo_maximo->isPast()) {
            return back()->with('error', 'Este lote ya no está disponible para rescate.');
        }

        // Evitar solicitudes duplicadas del mismo comedor sobre el mismo lote.
        $yaPendiente = SolicitudRescate::where('lot_id', $lote->id)
            ->where('comedor_id', $comedor->id)
            ->where('estado', 'pendiente')
            ->exists();

        if ($yaPendiente) {
            return back()->with('error', 'Ya tienes una solicitud pendiente para este lote.');
        }

        if ($lote->fecha_caducidad && \Carbon\Carbon::parse($lote->fecha_caducidad)->lt(now()->startOfDay())) {
            $lote->update(['estado' => 'vencido']);
            return back()->with('error', 'Este lote acaba de vencer y ya no puede ser solicitado.');
        }
        
        SolicitudRescate::create([
            'lot_id' => $lote->id,
            'comedor_id' => $comedor->id,
            'cantidad_kg' => $datos['cantidad_kg'],
            'estado' => 'pendiente',
        ]);

        return redirect()->route('comedor.solicitudes.index')
            ->with('success', 'Solicitud de rescate enviada al donante.');
    }

    public function misSolicitudes(Request $request)
    {
        $comedor = ComedorPopular::where('user_id', $request->user()->id)->firstOrFail();

        $solicitudes = SolicitudRescate::with(['lote.donante', 'traslado.colaboradores', 'traslado.entrega', 'cancelaciones'])
            ->where('comedor_id', $comedor->id)
            ->latest()
            ->paginate(10);

        return view('dashboards.comedor.solicitudes', compact('solicitudes'));
    }

    public function confirmarEntrega(
        Request $request,
        Traslado $traslado,
        RegistrarEntrega $registrarEntregaService
    ) {
        $datos = $request->validate([
            'cantidad_recibida_kg' => ['required', 'numeric', 'gt:0'],
            'estado_conservacion' => ['required', 'in:bueno,regular,malo'],
            'calificacion_calidad' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comentarios' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $registrarEntregaService->ejecutar(
                $traslado->id,
                $request->user()->id,
                (float) $datos['cantidad_recibida_kg'],
                $datos['estado_conservacion'],
                $datos['calificacion_calidad'] ? (int) $datos['calificacion_calidad'] : null,
                $datos['comentarios'] ?? null
            );

            return back()->with('success', '¡Entrega confirmada y registrada en el impacto comunitario!');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancelar una solicitud: directa si está pendiente; si ya fue aceptada,
     * se registra una petición de cancelación que debe aprobar el donante.
     */
    public function cancelarSolicitud(
        Request $request,
        SolicitudRescate $solicitud,
        CancelarSolicitudRescate $cancelarService
    ) {
        try {
            if ($solicitud->estado === 'pendiente') {
                $cancelarService->cancelarPendiente($solicitud->id, $request->user()->id);

                return back()->with('success', 'Solicitud cancelada.');
            }

            $datos = $request->validate([
                'razon' => ['required', 'string', 'min:5', 'max:500'],
            ]);

            $cancelarService->solicitarCancelacion($solicitud->id, $request->user()->id, $datos['razon']);

            return back()->with('success', 'Enviamos tu petición de cancelación al donante.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
