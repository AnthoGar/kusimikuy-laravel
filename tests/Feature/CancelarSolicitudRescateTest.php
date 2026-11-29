<?php

namespace Tests\Feature;

use App\Models\CategoriaAlimento;
use App\Models\ComedorPopular;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\SolicitudCancelacion;
use App\Models\SolicitudRescate;
use App\Models\Traslado;
use App\Models\User;
use App\Services\CancelarSolicitudRescate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CancelarSolicitudRescateTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $slug): User
    {
        $rol = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $rol->id, 'is_active' => true]);
    }

    private function escenario(string $estadoSolicitud = 'pendiente', float $disponible = 20.0): array
    {
        $donante = $this->usuario('donante');
        $comedorUser = $this->usuario('comedor');
        $comedor = ComedorPopular::create([
            'user_id' => $comedorUser->id,
            'nombre' => 'C',
            'direccion' => 'D',
            'distrito' => 'X',
            'raciones_diarias' => 50,
        ]);
        $cat = CategoriaAlimento::create(['nombre' => 'Frutas']);
        $lote = LoteAlimento::create([
            'donor_id' => $donante->id,
            'category_id' => $cat->id,
            'nombre' => 'Manzanas',
            'cantidad_kg' => 20,
            'disponible_kg' => $disponible,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(3),
            'recojo_maximo' => now()->addDays(2),
            'estado' => $disponible > 0 ? 'disponible' : 'agotado',
        ]);
        $solicitud = SolicitudRescate::create([
            'lot_id' => $lote->id,
            'comedor_id' => $comedor->id,
            'cantidad_kg' => 5,
            'estado' => $estadoSolicitud,
        ]);

        return compact('donante', 'comedorUser', 'comedor', 'lote', 'solicitud');
    }

    public function test_comedor_cancela_una_solicitud_pendiente(): void
    {
        $e = $this->escenario();

        app(CancelarSolicitudRescate::class)->cancelarPendiente($e['solicitud']->id, $e['comedorUser']->id);

        $this->assertSame('cancelada', $e['solicitud']->fresh()->estado);
    }

    public function test_otro_comedor_no_puede_cancelar(): void
    {
        $e = $this->escenario();
        $otro = $this->usuario('comedor');

        $this->expectException(AuthorizationException::class);
        app(CancelarSolicitudRescate::class)->cancelarPendiente($e['solicitud']->id, $otro->id);
    }

    public function test_no_se_cancela_directamente_una_solicitud_aceptada(): void
    {
        $e = $this->escenario('aceptada');

        $this->expectException(RuntimeException::class);
        app(CancelarSolicitudRescate::class)->cancelarPendiente($e['solicitud']->id, $e['comedorUser']->id);
    }

    public function test_pedir_cancelacion_crea_peticion_pendiente_y_no_duplica(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);

        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Ya no lo necesitamos');
        $this->assertSame('pendiente', $c->estado);

        $this->expectException(RuntimeException::class);
        $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Otra vez');
    }

    public function test_no_se_pide_cancelacion_con_traslado_en_camino(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'en_camino']);

        $this->expectException(RuntimeException::class);
        app(CancelarSolicitudRescate::class)
            ->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');
    }

    public function test_donante_aprueba_y_se_devuelve_el_stock(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        $traslado = Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);
        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');

        $svc->resolverCancelacion($c->id, $e['donante']->id, true);

        $this->assertSame('cancelada', $e['solicitud']->fresh()->estado);
        $this->assertSame('cancelado', $traslado->fresh()->estado);
        $this->assertEquals(20.0, (float) $e['lote']->fresh()->disponible_kg);
        $this->assertSame('aprobada', $c->fresh()->estado);
        $this->assertNotNull($c->fresh()->revisado_at);
    }

    public function test_aprobar_reactiva_un_lote_agotado(): void
    {
        $e = $this->escenario('aceptada', 0.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);
        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');

        $svc->resolverCancelacion($c->id, $e['donante']->id, true);

        $this->assertSame('disponible', $e['lote']->fresh()->estado);
        $this->assertEquals(5.0, (float) $e['lote']->fresh()->disponible_kg);
    }

    public function test_donante_rechaza_y_todo_sigue_igual(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);
        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');

        $svc->resolverCancelacion($c->id, $e['donante']->id, false);

        $this->assertSame('aceptada', $e['solicitud']->fresh()->estado);
        $this->assertEquals(15.0, (float) $e['lote']->fresh()->disponible_kg);
        $this->assertSame('rechazada', $c->fresh()->estado);
    }

    public function test_otro_donante_no_puede_resolver(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);
        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');
        $otro = $this->usuario('donante');

        $this->expectException(AuthorizationException::class);
        $svc->resolverCancelacion($c->id, $otro->id, true);
    }

    public function test_no_se_resuelve_dos_veces(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);
        $svc = app(CancelarSolicitudRescate::class);
        $c = $svc->solicitarCancelacion($e['solicitud']->id, $e['comedorUser']->id, 'Motivo válido');
        $svc->resolverCancelacion($c->id, $e['donante']->id, true);

        $this->expectException(RuntimeException::class);
        $svc->resolverCancelacion($c->id, $e['donante']->id, true);
    }

    public function test_flujo_http_de_cancelacion(): void
    {
        $e = $this->escenario('aceptada', 15.0);
        Traslado::create(['solicitud_id' => $e['solicitud']->id, 'estado' => 'pendiente']);

        $this->actingAs($e['comedorUser'])
            ->post(route('comedor.solicitudes.cancelar', $e['solicitud']), ['razon' => 'Cambió el menú'])
            ->assertSessionHas('success');

        $cancelacion = SolicitudCancelacion::firstOrFail();

        $this->actingAs($e['donante'])
            ->get(route('donante.solicitudes.index'))
            ->assertOk()
            ->assertSee('Cambió el menú');

        $this->post(route('donante.cancelaciones.aprobar', $cancelacion))->assertSessionHas('success');
        $this->assertSame('cancelada', $e['solicitud']->fresh()->estado);
    }
}
