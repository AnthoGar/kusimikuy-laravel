<?php

namespace Tests\Feature;

use App\Models\CategoriaAlimento;
use App\Models\ComedorPopular;
use App\Models\Entrega;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\SolicitudRescate;
use App\Models\Traslado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fase 4 del informe de continuidad: acceso a recursos ajenos,
 * cantidades inválidas, sobreasignación y archivos subidos.
 */
class AutorizacionRecursosAjenosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $slug): User
    {
        $rol = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $rol->id, 'is_active' => true]);
    }

    private function comedorDe(User $u): ComedorPopular
    {
        return ComedorPopular::create([
            'user_id' => $u->id,
            'nombre' => 'Comedor ' . $u->id,
            'direccion' => 'Dir',
            'distrito' => 'Santiago',
            'raciones_diarias' => 80,
        ]);
    }

    private function lote(User $donante, array $extra = []): LoteAlimento
    {
        $cat = CategoriaAlimento::firstOrCreate(['nombre' => 'Frutas']);

        return LoteAlimento::create(array_merge([
            'donor_id' => $donante->id,
            'category_id' => $cat->id,
            'nombre' => 'Manzanas',
            'cantidad_kg' => 10,
            'disponible_kg' => 10,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(3),
            'recojo_maximo' => now()->addDays(2),
            'estado' => 'disponible',
        ], $extra));
    }

    public function test_donante_ajeno_no_puede_aceptar_solicitud_de_otro(): void
    {
        $dueno = $this->usuario('donante');
        $intruso = $this->usuario('donante');
        $lote = $this->lote($dueno);
        $comedor = $this->comedorDe($this->usuario('comedor'));
        $sol = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $comedor->id, 'cantidad_kg' => 4, 'estado' => 'pendiente']);

        $this->actingAs($intruso)->post(route('donante.solicitudes.aceptar', $sol))->assertSessionHas('error');

        $this->assertSame('pendiente', $sol->fresh()->estado);
        $this->assertEquals(10.0, (float) $lote->fresh()->disponible_kg);
        $this->assertSame(0, Traslado::count());
    }

    public function test_donante_ajeno_no_puede_rechazar_solicitud_de_otro(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $comedor = $this->comedorDe($this->usuario('comedor'));
        $sol = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $comedor->id, 'cantidad_kg' => 4, 'estado' => 'pendiente']);

        $this->actingAs($this->usuario('donante'))->post(route('donante.solicitudes.rechazar', $sol))->assertForbidden();

        $this->assertSame('pendiente', $sol->fresh()->estado);
    }

    public function test_donante_ajeno_no_puede_editar_ni_actualizar_ni_pausar_lote_ajeno(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $intruso = $this->usuario('donante');

        $this->actingAs($intruso)->get(route('donante.lotes.edit', $lote))->assertForbidden();
        $this->patch(route('donante.lotes.pausar', $lote))->assertForbidden();
        $this->put(route('donante.lotes.update', $lote), [
            'category_id' => $lote->category_id,
            'nombre' => 'Hackeado',
            'cantidad_kg' => 99,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(5)->toDateTimeString(),
            'recojo_maximo' => now()->addDays(4)->toDateTimeString(),
        ])->assertForbidden();

        $this->assertSame('Manzanas', $lote->fresh()->nombre);
    }

    public function test_comedor_ajeno_no_puede_confirmar_entrega_de_otro_comedor(): void
    {
        $donante = $this->usuario('donante');
        $lote = $this->lote($donante);
        $duenoUser = $this->usuario('comedor');
        $comedor = $this->comedorDe($duenoUser);
        $sol = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $comedor->id, 'cantidad_kg' => 4, 'estado' => 'aceptada']);
        $traslado = Traslado::create(['solicitud_id' => $sol->id, 'estado' => 'en_camino']);

        $intruso = $this->usuario('comedor');
        $this->comedorDe($intruso);

        $this->actingAs($intruso)->post(route('comedor.entregas.store', $traslado), [
            'cantidad_recibida_kg' => 4,
            'estado_conservacion' => 'bueno',
        ])->assertSessionHas('error');

        $this->assertSame(0, Entrega::count());
        $this->assertSame('en_camino', $traslado->fresh()->estado);
    }

    public function test_colaborador_no_asignado_no_puede_iniciar_un_traslado(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $comedor = $this->comedorDe($this->usuario('comedor'));
        $sol = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $comedor->id, 'cantidad_kg' => 4, 'estado' => 'aceptada']);
        $traslado = Traslado::create(['solicitud_id' => $sol->id, 'estado' => 'pendiente']);
        $asignado = $this->usuario('colaborador');
        $traslado->colaboradores()->attach($asignado->id);

        $this->actingAs($this->usuario('colaborador'))
            ->post(route('colaborador.traslados.iniciar', $traslado))->assertForbidden();

        $this->assertSame('pendiente', $traslado->fresh()->estado);
    }

    public function test_cantidades_invalidas_al_solicitar_un_rescate(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $u = $this->usuario('comedor');
        $this->comedorDe($u);
        $this->actingAs($u);

        foreach ([0, -3, 10.5, 'abc', ''] as $cantidad) {
            $this->post(route('comedor.lotes.solicitar', $lote), ['cantidad_kg' => $cantidad])
                ->assertSessionHasErrors('cantidad_kg');
        }

        $this->assertSame(0, SolicitudRescate::count());
    }

    public function test_no_se_solicita_un_lote_pausado_ni_vencido(): void
    {
        $donante = $this->usuario('donante');
        $pausado = $this->lote($donante, ['estado' => 'pausado']);
        $vencido = $this->lote($donante, ['recojo_maximo' => now()->subHour(), 'expiracion' => now()->subMinute()]);
        $u = $this->usuario('comedor');
        $this->comedorDe($u);

        $this->actingAs($u);
        $this->post(route('comedor.lotes.solicitar', $pausado), ['cantidad_kg' => 2])->assertSessionHas('error');
        $this->post(route('comedor.lotes.solicitar', $vencido), ['cantidad_kg' => 2])->assertSessionHas('error');

        $this->assertSame(0, SolicitudRescate::count());
    }

    public function test_no_se_puede_sobreasignar_el_stock_con_dos_solicitudes(): void
    {
        $donante = $this->usuario('donante');
        $lote = $this->lote($donante); // 10 kg
        $c1 = $this->comedorDe($this->usuario('comedor'));
        $c2 = $this->comedorDe($this->usuario('comedor'));
        $s1 = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $c1->id, 'cantidad_kg' => 6, 'estado' => 'pendiente']);
        $s2 = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $c2->id, 'cantidad_kg' => 6, 'estado' => 'pendiente']);

        $this->actingAs($donante);
        $this->post(route('donante.solicitudes.aceptar', $s1))->assertSessionHas('success');
        $this->post(route('donante.solicitudes.aceptar', $s2))->assertSessionHas('error');

        $this->assertEquals(4.0, (float) $lote->fresh()->disponible_kg);
        $this->assertSame('pendiente', $s2->fresh()->estado);
        $this->assertSame(1, Traslado::count());
    }

    public function test_no_se_puede_aceptar_dos_veces_la_misma_solicitud(): void
    {
        $donante = $this->usuario('donante');
        $lote = $this->lote($donante);
        $c = $this->comedorDe($this->usuario('comedor'));
        $s = SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $c->id, 'cantidad_kg' => 3, 'estado' => 'pendiente']);

        $this->actingAs($donante);
        $this->post(route('donante.solicitudes.aceptar', $s))->assertSessionHas('success');
        $this->post(route('donante.solicitudes.aceptar', $s))->assertSessionHas('error');

        $this->assertEquals(7.0, (float) $lote->fresh()->disponible_kg);
        $this->assertSame(1, Traslado::count());
    }

    public function test_la_imagen_del_lote_rechaza_archivos_no_permitidos(): void
    {
        Storage::fake('public');
        $donante = $this->usuario('donante');
        $cat = CategoriaAlimento::create(['nombre' => 'Frutas']);
        $base = [
            'category_id' => $cat->id,
            'nombre' => 'Peras',
            'cantidad_kg' => 5,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(3)->toDateTimeString(),
            'recojo_maximo' => now()->addDays(2)->toDateTimeString(),
        ];

        $this->actingAs($donante);

        $this->post(route('donante.lotes.store'), $base + ['imagen' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('imagen');
        // PNG mínimo válido (1x1) para no depender de la extensión GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $this->post(route('donante.lotes.store'), $base + ['imagen' => UploadedFile::fake()->createWithContent('enorme.png', $png . str_repeat('0', 3 * 1024 * 1024))])
            ->assertSessionHasErrors('imagen');
        $this->post(route('donante.lotes.store'), $base + ['imagen' => UploadedFile::fake()->createWithContent('ok.png', $png)])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, LoteAlimento::count());
    }

    public function test_el_registro_publico_no_acepta_asignar_rol_ni_is_active(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post(route('register.store'), [
            'name' => 'Mal',
            'email' => 'mal@correo.com',
            'password' => 'clave-segura-1',
            'password_confirmation' => 'clave-segura-1',
            'account_type' => 'donante',
            'role_id' => Role::where('slug', 'administrador')->value('id'),
            'is_active' => 0,
        ]);

        $u = User::where('email', 'mal@correo.com')->firstOrFail();
        $this->assertSame('donante', $u->role->slug);
        $this->assertTrue($u->is_active);
    }
}
