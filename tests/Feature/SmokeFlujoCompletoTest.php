<?php

namespace Tests\Feature;

use App\Models\CategoriaAlimento;
use App\Models\ComedorPopular;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\SolicitudRescate;
use App\Models\Traslado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeFlujoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $slug): User
    {
        $rol = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $rol->id, 'is_active' => true]);
    }

    public function test_todas_las_pantallas_responden_para_cada_rol(): void
    {
        $donante = $this->usuario('donante');
        $comedorUser = $this->usuario('comedor');
        $colab = $this->usuario('colaborador');
        $admin = $this->usuario('administrador');

        $comedor = ComedorPopular::create([
            'user_id' => $comedorUser->id,
            'nombre' => 'Comedor Test',
            'direccion' => 'Av. 1',
            'distrito' => 'Santiago',
            'raciones_diarias' => 80,
        ]);
        $cat = CategoriaAlimento::create(['nombre' => 'Frutas']);
        $lote = LoteAlimento::create([
            'donor_id' => $donante->id,
            'category_id' => $cat->id,
            'nombre' => 'Manzanas',
            'cantidad_kg' => 20,
            'disponible_kg' => 20,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(3),
            'recojo_maximo' => now()->addDays(2),
            'estado' => 'disponible',
        ]);
        $sol = SolicitudRescate::create([
            'lot_id' => $lote->id,
            'comedor_id' => $comedor->id,
            'cantidad_kg' => 5,
            'estado' => 'pendiente',
        ]);

        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/registro')->assertOk();

        $this->actingAs($donante);
        foreach (['donante.dashboard', 'donante.lotes.index', 'donante.lotes.create', 'donante.solicitudes.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('donante.lotes.edit', $lote))->assertOk();

        $this->post(route('donante.solicitudes.aceptar', $sol))->assertSessionHas('success');
        $traslado = Traslado::first();
        $this->assertNotNull($traslado);

        $this->actingAs($comedorUser);
        foreach (['comedor.dashboard', 'comedor.perfil', 'comedor.catalogo', 'comedor.solicitudes.index'] as $r) {
            $this->get(route($r))->assertOk();
        }

        $this->actingAs($colab);
        foreach (['colaborador.dashboard', 'colaborador.traslados.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->post(route('colaborador.traslados.asignar', $traslado))->assertSessionHas('success');
        $this->post(route('colaborador.traslados.iniciar', $traslado))->assertSessionHas('success');

        $this->actingAs($comedorUser);
        $this->post(route('comedor.entregas.store', $traslado), [
            'cantidad_recibida_kg' => 5,
            'estado_conservacion' => 'bueno',
            'calificacion_calidad' => 5,
        ])->assertSessionHas('success');

        $this->actingAs($admin);
        foreach (['admin.dashboard', 'admin.usuarios.index', 'admin.traslados.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
    }
}
