<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crea (o actualiza) la cuenta del administrador inicial.
 *
 * Las credenciales se leen de variables de entorno para no guardar
 * contraseñas en el repositorio:
 *   ADMIN_EMAIL, ADMIN_PASSWORD y, opcionalmente, ADMIN_NAME.
 * Si no están definidas, el seeder no hace nada.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('kusimikuy.admin.email');
        $password = config('kusimikuy.admin.password');

        if (!$email || !$password) {
            $this->command?->warn('AdminSeeder omitido: define ADMIN_EMAIL y ADMIN_PASSWORD.');

            return;
        }

        $rol = Role::where('slug', 'administrador')->firstOrFail();

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('kusimikuy.admin.name'),
                'password' => $password,
                'role_id' => $rol->id,
                'is_active' => true,
            ]
        );
    }
}
