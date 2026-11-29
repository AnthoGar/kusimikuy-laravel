<?php

namespace Tests\Feature;

use App\Models\CategoriaAlimento;
use App\Models\ComedorPopular;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\SolicitudRescate;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoYSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $slug): User
    {
        $rol = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $rol->id, 'is_active' => true]);
    }

    private function lote(User $donante): LoteAlimento
    {
        $cat = CategoriaAlimento::firstOrCreate(['nombre' => 'Frutas']);

        return LoteAlimento::create([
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
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get(route('donante.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_un_rol_no_puede_entrar_a_paneles_ajenos(): void
    {
        $donante = $this->usuario('donante');

        $this->actingAs($donante)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($donante)->get(route('comedor.dashboard'))->assertForbidden();
        $this->actingAs($donante)->get(route('colaborador.dashboard'))->assertForbidden();
    }

    public function test_usuario_inactivo_no_accede(): void
    {
        $donante = $this->usuario('donante');
        $donante->update(['is_active' => false]);

        $this->actingAs($donante)->get(route('donante.dashboard'))->assertForbidden();
    }

    public function test_los_paneles_muestran_su_contenido_dentro_del_layout(): void
    {
        $donante = $this->usuario('donante');

        $this->actingAs($donante)
            ->get(route('donante.dashboard'))
            ->assertOk()
            ->assertSee('Bienvenido', false)
            ->assertSee('Cerrar sesión', false)
            ->assertSee('Mis lotes', false);
    }

    public function test_cabeceras_de_seguridad_y_csp(): void
    {
        $respuesta = $this->get('/');

        $respuesta->assertHeader('X-Frame-Options', 'DENY');
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $respuesta->headers->get('Content-Security-Policy'));
    }

    public function test_el_login_se_limita_tras_varios_intentos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => 'x@x.com', 'password' => 'mala']);
        }

        $this->post(route('login.store'), ['email' => 'x@x.com', 'password' => 'mala'])
            ->assertStatus(429);
    }

    public function test_el_registro_permite_colaborador_y_guarda_la_contrasena_con_hash(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post(route('register.store'), [
            'name' => 'Voluntario',
            'email' => 'vol@correo.com',
            'password' => 'clave-segura-1',
            'password_confirmation' => 'clave-segura-1',
            'account_type' => 'colaborador',
        ])->assertRedirect(route('colaborador.dashboard'));

        $usuario = User::where('email', 'vol@correo.com')->firstOrFail();
        $this->assertSame('colaborador', $usuario->role->slug);
        $this->assertNotSame('clave-segura-1', $usuario->password);
        $this->assertTrue(password_verify('clave-segura-1', $usuario->password));
    }

    public function test_no_se_puede_registrar_como_administrador(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post(route('register.store'), [
            'name' => 'Intruso',
            'email' => 'x@correo.com',
            'password' => 'clave-segura-1',
            'password_confirmation' => 'clave-segura-1',
            'account_type' => 'administrador',
        ])->assertSessionHasErrors('account_type');
    }

    public function test_el_nombre_se_escapa_en_las_vistas_contra_xss(): void
    {
        $donante = $this->usuario('donante');
        $donante->update(['name' => '<script>alert(1)</script>']);

        $html = $this->actingAs($donante)->get(route('donante.dashboard'))->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_la_busqueda_por_sql_en_el_login_no_rompe_la_consulta(): void
    {
        $this->post(route('login.store'), ['email' => "' OR '1'='1", 'password' => "' OR '1'='1"])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_donante_elimina_un_lote_sin_solicitudes(): void
    {
        $donante = $this->usuario('donante');
        $lote = $this->lote($donante);

        $this->actingAs($donante)
            ->delete(route('donante.lotes.destroy', $lote))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('lotes_alimentos', ['id' => $lote->id]);
    }

    public function test_no_se_elimina_un_lote_con_solicitudes(): void
    {
        $donante = $this->usuario('donante');
        $lote = $this->lote($donante);
        $comedorUser = $this->usuario('comedor');
        $comedor = ComedorPopular::create([
            'user_id' => $comedorUser->id,
            'nombre' => 'C',
            'direccion' => 'D',
            'distrito' => 'X',
            'raciones_diarias' => 10,
        ]);
        SolicitudRescate::create(['lot_id' => $lote->id, 'comedor_id' => $comedor->id, 'cantidad_kg' => 2, 'estado' => 'pendiente']);

        $this->actingAs($donante)
            ->delete(route('donante.lotes.destroy', $lote))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('lotes_alimentos', ['id' => $lote->id]);
    }

    public function test_otro_donante_no_puede_eliminar_un_lote_ajeno(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $otro = $this->usuario('donante');

        $this->actingAs($otro)->delete(route('donante.lotes.destroy', $lote))->assertForbidden();
    }

    public function test_comedor_no_duplica_solicitud_pendiente_del_mismo_lote(): void
    {
        $lote = $this->lote($this->usuario('donante'));
        $comedorUser = $this->usuario('comedor');
        ComedorPopular::create([
            'user_id' => $comedorUser->id,
            'nombre' => 'C',
            'direccion' => 'D',
            'distrito' => 'X',
            'raciones_diarias' => 10,
        ]);

        $this->actingAs($comedorUser)->post(route('comedor.lotes.solicitar', $lote), ['cantidad_kg' => 3])
            ->assertSessionHas('success');
        $this->post(route('comedor.lotes.solicitar', $lote), ['cantidad_kg' => 3])
            ->assertSessionHas('error');

        $this->assertSame(1, SolicitudRescate::count());
    }

    public function test_admin_gestiona_categorias(): void
    {
        $admin = $this->usuario('administrador');

        $this->actingAs($admin)->post(route('admin.categorias.store'), ['nombre' => 'Panes'])
            ->assertSessionHas('success');
        $cat = CategoriaAlimento::where('nombre', 'Panes')->firstOrFail();

        $this->put(route('admin.categorias.update', $cat), ['nombre' => 'Panadería'])->assertSessionHas('success');
        $this->assertSame('Panadería', $cat->fresh()->nombre);

        $this->get(route('admin.categorias.index'))->assertOk()->assertSee('Panadería');

        $this->delete(route('admin.categorias.destroy', $cat))->assertSessionHas('success');
        $this->assertDatabaseMissing('categorias_alimentos', ['id' => $cat->id]);
    }

    public function test_no_se_elimina_una_categoria_con_lotes(): void
    {
        $admin = $this->usuario('administrador');
        $lote = $this->lote($this->usuario('donante'));

        $this->actingAs($admin)->delete(route('admin.categorias.destroy', $lote->categoria))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categorias_alimentos', ['id' => $lote->category_id]);
    }

    public function test_donante_no_accede_a_categorias_de_admin(): void
    {
        $this->actingAs($this->usuario('donante'))->get(route('admin.categorias.index'))->assertForbidden();
    }

    public function test_el_seeder_crea_el_administrador_desde_variables_de_entorno(): void
    {
        $this->seed(RoleSeeder::class);
        config([
            'kusimikuy.admin.email' => 'admin@kusimikuy.test',
            'kusimikuy.admin.password' => 'Clave-Admin-123',
        ]);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@kusimikuy.test')->firstOrFail();
        $this->assertSame('administrador', $admin->role->slug);
        $this->assertTrue($admin->is_active);
    }
}
