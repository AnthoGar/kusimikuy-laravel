<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Añade cabeceras de seguridad a todas las respuestas web.
 *
 * - Content-Security-Policy: restringe de dónde se cargan scripts, estilos e
 *   imágenes (mitigación de XSS). Se habilitan únicamente los dominios de
 *   OpenStreetMap, Leaflet (unpkg) y OSRM para el módulo de rutas y mapas.
 * - X-Frame-Options / frame-ancestors: evita clickjacking.
 * - X-Content-Type-Options: evita el "sniffing" de tipos MIME.
 * - Referrer-Policy y Permissions-Policy: reducen fuga de datos.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: https://*.tile.openstreetmap.org https://unpkg.com",
            "style-src 'self' 'unsafe-inline' https://unpkg.com",
            "script-src 'self' 'unsafe-inline' https://unpkg.com",
            "connect-src 'self' https://router.project-osrm.org",
           "script-src 'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net",
            "font-src 'self' data:",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
