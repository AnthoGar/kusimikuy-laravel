# KusiMikuy 🌽

**Red web de trazabilidad y redistribución de alimentos para comedores populares del Cusco.**
_Conectamos alimentos, creamos impacto._

Proyecto del curso **Programación Web** (Universidad Continental, Plan 2026).
Conecta a **donantes** (mercados, restaurantes, comerciantes) con **comedores populares**,
y coordina a **colaboradores** (voluntarios) que trasladan los alimentos. Cada entrega confirmada
alimenta un panel de **impacto social** (ODS 2 y ODS 12).

## Roles

| Rol                 | Qué hace                                                                                                              |
| ------------------- | --------------------------------------------------------------------------------------------------------------------- |
| **Donante**         | Publica lotes de alimento (CRUD), pausa/reactiva/elimina lotes, acepta o rechaza solicitudes y aprueba cancelaciones. |
| **Comedor popular** | Registra los datos del comedor, explora el catálogo, solicita rescates, cancela solicitudes y confirma la recepción.  |
| **Colaborador**     | Se asigna traslados pendientes y marca el inicio del recorrido.                                                       |
| **Administrador**   | Ve el impacto global, activa/desactiva usuarios, supervisa traslados y administra categorías.                         |

Flujo principal: `Lote → Solicitud de rescate → Aceptación → Traslado → Entrega → Impacto`.

## Arquitectura (MVC con Laravel 12)

```
app/
├─ Models/        Modelo: User, Role, ComedorPopular, LoteAlimento, CategoriaAlimento,
│                 SolicitudRescate, SolicitudCancelacion, Traslado, Entrega
├─ Http/
│  ├─ Controllers/   Controlador: Auth, Home y un panel por rol (+ LoteAlimento, AdminCategoria)
│  └─ Middleware/    CheckRole (autorización por rol), SecurityHeaders (CSP y cabeceras)
└─ Services/      Lógica de negocio transaccional (aceptar, trasladar, entregar, cancelar, impacto)
resources/views/  Vista: Blade (layouts/public, layouts/dashboard, un panel por rol)
database/         Migraciones, seeders (roles, categorías, administrador)
tests/Feature/    99 pruebas automáticas
```

Las reglas de negocio críticas viven en `app/Services` y usan transacciones con
`lockForUpdate()` para evitar condiciones de carrera (por ejemplo, dos comedores pidiendo el mismo kilo).

### Modelo de datos

```mermaid
erDiagram
    roles ||--o{ users : tiene
    users ||--o| comedores_populares : "es responsable de"
    users ||--o{ lotes_alimentos : dona
    categorias_alimentos ||--o{ lotes_alimentos : clasifica
    lotes_alimentos ||--o{ solicitudes_rescate : recibe
    comedores_populares ||--o{ solicitudes_rescate : realiza
    solicitudes_rescate ||--o| traslados : genera
    traslados }o--o{ users : "colaboradores (traslado_user)"
    traslados ||--o| entregas : "termina en"
    solicitudes_rescate ||--o{ solicitud_cancelaciones : "puede tener"
```

Estados: lote (`disponible`, `pausado`, `agotado`) · solicitud (`pendiente`, `aceptada`, `rechazada`, `cancelada`) ·
traslado (`pendiente`, `en_camino`, `entregado`, `cancelado`) · cancelación (`pendiente`, `aprobada`, `rechazada`).

## Requisitos técnicos de la consigna

- **MVC con framework**: Laravel 12 (PHP 8.2+).
- **CRUD**: lotes (crear/leer/editar/eliminar), categorías (admin), datos del comedor, usuarios (alta por registro, activar/desactivar), solicitudes (crear/cancelar).
- **Autenticación y autorización**: sesiones de Laravel + middleware `role:<slug>`; cuentas inactivas bloqueadas.
- **Diseño responsive**: CSS propio con _media queries_ (menú móvil y paneles adaptables).
- **Seguridad web**:
    - _SQL injection_: solo Eloquent / consultas parametrizadas.
    - _XSS_: Blade escapa toda salida (`{{ }}`) y se envía una **Content-Security-Policy** estricta.
    - _CSRF_: token en todos los formularios.
    - Contraseñas con **bcrypt**; sesión regenerada al iniciar sesión; **límite de intentos** de login (5/min).
    - Cabeceras: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS bajo HTTPS.
- **Documentación técnica**: este README + comentarios en el código.

## Métricas de impacto

Calculadas en `App\Services\CalcularImpacto` solo con entregas confirmadas:

| Indicador               | Fórmula                             |
| ----------------------- | ----------------------------------- |
| Kg rescatados           | Σ `cantidad_recibida_kg`            |
| Tasa de rescate (TRA)   | kg rescatados ÷ kg publicados × 100 |
| Raciones complementadas | kg rescatados × 3,5 raciones/kg     |
| CO₂ evitado             | kg rescatados × 2,5 kg CO₂eq/kg     |

Los factores (3,5 y 2,5) son estimaciones editables en `config/kusimikuy.php`
(`KUSIMIKUY_RACIONES_POR_KG`, `KUSIMIKUY_CO2_POR_KG`). Cítalos con su fuente en el informe.

## Instalación local

```bash
git clone https://github.com/AnthoGar/kusimikuy-laravel.git
cd kusimikuy-laravel
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # o configura MySQL/PostgreSQL en .env
php artisan migrate --seed
php artisan storage:link                # para ver las fotos de los lotes
npm install && npm run build            # opcional: el sitio usa public/css y public/js
php artisan serve
```

Para crear el administrador inicial, define antes del `--seed`:

```
ADMIN_EMAIL=admin@tudominio.com
ADMIN_PASSWORD=una-clave-larga-y-unica
```

### Datos de demostración (solo local)

```bash
php artisan db:seed --class=DemoSeeder
```

Crea donantes, comedores, un colaborador y lotes/solicitudes/traslados ficticios (correos `@demo.kusimikuy.test`,
contraseña `demo12345`). No se ejecuta en producción.

### Pruebas

```bash
php artisan test
```

## Despliegue en Railway

Variables mínimas: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, las de la base de datos
(`DB_CONNECTION`, `DB_URL` o `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`),
`SESSION_SECURE_COOKIE=true`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`.

Comando de inicio sugerido:

```
php artisan migrate --force && php artisan db:seed --force && php artisan storage:link && php artisan serve --host=0.0.0.0 --port=$PORT
```

> **Importante:** el disco de Railway es efímero. Las fotos de los lotes (`storage/app/public`) se pierden en cada
> despliegue salvo que montes un **Volume** en `/app/storage/app/public` o uses un disco S3 (`FILESYSTEM_DISK`).

## Equipo, flujo de trabajo y licencia

- Flujo Git: una rama por integrante (`feature/<nombre>-<tarea>`), _pull requests_ y commits descriptivos (la contribución individual se evalúa por el historial de Git).
- Licencia: **MIT** (ver `LICENSE`). El software puede transferirse gratuitamente a las organizaciones beneficiarias.
- Dependencias de código abierto: Laravel (MIT), PHPUnit (BSD-3), Faker (MIT). Cítalas en APA en el informe.
- Política de integridad académica: tolerancia cero al plagio; todo recurso externo se cita.
