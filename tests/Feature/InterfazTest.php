<?php

namespace Tests\Feature;

use App\Models\CategoriaAlimento;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfazTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_tipografias_estan_alojadas_localmente_y_cumplen_la_csp(): void
    {
        $css = file_get_contents(public_path('css/kusimikuy.css'));

        // Sin dependencias externas: la CSP no permite fonts.googleapis.com ni fonts.gstatic.com.
        $this->assertStringNotContainsString('googleapis', $css);
        $this->assertStringNotContainsString('gstatic', $css);

        foreach (preg_match_all('#url\("\.\./fonts/([^"]+)"\)#', $css, $m) ? $m[1] : [] as $archivo) {
            $this->assertFileExists(public_path('fonts/' . $archivo));
        }
    }

    public function test_el_layout_publico_precarga_las_fuentes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('fonts/space-grotesk-latin-wght-normal.woff2', false)
            ->assertSee('theme-color', false);
    }

    public function test_la_paginacion_se_muestra_en_espanol_y_sin_svg(): void
    {
        $rol = Role::firstOrCreate(['slug' => 'donante'], ['name' => 'Donante']);
        $donante = User::factory()->create(['role_id' => $rol->id, 'is_active' => true]);
        $cat = CategoriaAlimento::create(['nombre' => 'Frutas']);

        for ($i = 1; $i <= 12; $i++) {
            LoteAlimento::create([
                'donor_id' => $donante->id, 'category_id' => $cat->id, 'nombre' => "Lote $i",
                'cantidad_kg' => 5, 'disponible_kg' => 5, 'estado_conservacion' => 'bueno',
                'expiracion' => now()->addDays(3), 'recojo_maximo' => now()->addDays(2), 'estado' => 'disponible',
            ]);
        }

        $html = $this->actingAs($donante)->get(route('donante.lotes.index'))->assertOk()->getContent();

        $this->assertStringContainsString('Siguiente', $html);
        $this->assertStringContainsString('class="pager"', $html);
        $this->assertStringNotContainsString('<svg', $html);

        $this->get(route('donante.lotes.index', ['page' => 2]))->assertOk()->assertSee('Anterior');
    }
}
