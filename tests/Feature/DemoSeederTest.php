<?php

namespace Tests\Feature;

use App\Services\CalcularImpacto;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_de_demo_genera_un_flujo_con_metricas(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed('DemoSeeder');

        $impacto = app(CalcularImpacto::class)->ejecutar();

        $this->assertSame(1, $impacto['entregas_completadas']);
        $this->assertSame(24.5, $impacto['kg_rescatados']);
        $this->assertSame(86, $impacto['raciones_complementadas']);
    }
}
