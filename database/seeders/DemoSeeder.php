<?php

namespace Database\Seeders;

use App\Models\CategoriaAlimento;
use App\Models\ComedorPopular;
use App\Models\LoteAlimento;
use App\Models\Role;
use App\Models\SolicitudRescate;
use App\Models\User;
use App\Services\AceptarSolicitudRescate;
use App\Services\AsignarColaboradoresTraslado;
use App\Services\CrearTraslado;
use App\Services\IniciarTraslado;
use App\Services\RegistrarEntrega;
use Illuminate\Database\Seeder;

/**
 * Datos FICTICIOS para la demostración (sustentación).
 *
 * No se ejecuta con `db:seed` normal. Úsalo solo en local o en una base de pruebas:
 *     php artisan db:seed --class=DemoSeeder
 * Usa los mismos servicios que la aplicación, así que el flujo y las métricas son reales.
 * Todas las cuentas demo usan la contraseña "demo12345" y correos @demo.kusimikuy.test.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder no se ejecuta en producción.');

            return;
        }

        $rol = fn(string $slug) => Role::where('slug', $slug)->firstOrFail()->id;

        $crear = fn(string $nombre, string $email, string $slug) => User::updateOrCreate(
            ['email' => $email],
            ['name' => $nombre, 'password' => 'demo12345', 'role_id' => $rol($slug), 'is_active' => true]
        );

        $donantes = [
            $crear('Mercado San Pedro - Puesto 14', 'donante1@demo.kusimikuy.test', 'donante'),
            $crear('Restaurante Q\'ente', 'donante2@demo.kusimikuy.test', 'donante'),
        ];
        $colaborador = $crear('Voluntario Demo', 'colaborador@demo.kusimikuy.test', 'colaborador');

        $comedores = [];
        foreach (
            [
                ['Comedor Las Lomas de Hatumpampa', 'Av. Las Lomas s/n', 'Santiago', 90],
                ['Comedor Sol del Inca', 'Calle Sol 120', 'San Sebastián', 110],
            ] as $i => [$nombre, $dir, $distrito, $raciones]
        ) {
            $user = $crear('Dirigente ' . ($i + 1), 'comedor' . ($i + 1) . '@demo.kusimikuy.test', 'comedor');
            $comedores[] = ComedorPopular::updateOrCreate(
                ['user_id' => $user->id],
                ['nombre' => $nombre, 'direccion' => $dir, 'distrito' => $distrito, 'raciones_diarias' => $raciones]
            );
        }

        $cat = fn(string $n) => CategoriaAlimento::firstOrCreate(['nombre' => $n])->id;

        $nuevoLote = fn(User $d, string $cat_, string $nombre, float $kg, string $estado = 'disponible') => LoteAlimento::create([
            'donor_id' => $d->id,
            'category_id' => $cat($cat_),
            'nombre' => $nombre,
            'cantidad_kg' => $kg,
            'disponible_kg' => $kg,
            'estado_conservacion' => 'bueno',
            'expiracion' => now()->addDays(3),
            'recojo_maximo' => now()->addDays(2),
            'estado' => $estado,
        ]);

        $aceptar = app(AceptarSolicitudRescate::class);
        $crearTraslado = app(CrearTraslado::class);
        $asignar = app(AsignarColaboradoresTraslado::class);
        $iniciar = app(IniciarTraslado::class);
        $entregar = app(RegistrarEntrega::class);

        // 1) Rescate completo: aceptado, trasladado y entregado (alimenta las métricas).
        $l1 = $nuevoLote($donantes[0], 'Verduras', 'Zanahoria y papa', 40);
        $s1 = SolicitudRescate::create(['lot_id' => $l1->id, 'comedor_id' => $comedores[0]->id, 'cantidad_kg' => 25, 'estado' => 'pendiente']);
        $aceptar->ejecutar($s1->id, $donantes[0]->id);
        $t1 = $crearTraslado->ejecutar($s1->id);
        $asignar->ejecutar($t1->id, [$colaborador->id]);
        $iniciar->ejecutar($t1->id);
        $entregar->ejecutar($t1->id, $comedores[0]->user_id, 24.5, 'bueno', 5, 'Llegó en buen estado.');

        // 2) Traslado en camino.
        $l2 = $nuevoLote($donantes[1], 'Panes', 'Pan del día', 12);
        $s2 = SolicitudRescate::create(['lot_id' => $l2->id, 'comedor_id' => $comedores[1]->id, 'cantidad_kg' => 8, 'estado' => 'pendiente']);
        $aceptar->ejecutar($s2->id, $donantes[1]->id);
        $t2 = $crearTraslado->ejecutar($s2->id);
        $asignar->ejecutar($t2->id, [$colaborador->id]);
        $iniciar->ejecutar($t2->id);

        // 3) Solicitud pendiente de respuesta y un lote disponible para el catálogo.
        $l3 = $nuevoLote($donantes[0], 'Frutas', 'Plátanos maduros', 18);
        SolicitudRescate::create(['lot_id' => $l3->id, 'comedor_id' => $comedores[1]->id, 'cantidad_kg' => 6, 'estado' => 'pendiente']);
        $nuevoLote($donantes[1], 'Frutas', 'Manzanas', 30);
    }
}
