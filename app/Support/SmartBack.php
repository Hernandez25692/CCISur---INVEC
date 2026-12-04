<?php

namespace App\Support;

use Illuminate\Support\Str;

class SmartBack
{
    /**
     * Resuelve una URL de retorno segura dentro del mismo host de la aplicación.
     * Prioridad:
     * 1) Parámetro explícito ?return_to=...
     * 2) Referer real del navegador (solo si el header Referer está presente)
     * 3) URL fallback por defecto del módulo
     */
    public static function url(string $fallback, ?string $explicitReturnTo = null): string
    {
        $request = request();
        $currentUrl = $request->fullUrl();
        $currentPath = '/'.ltrim($request->path(), '/');

        $referer = $request->headers->get('referer');

        $candidatos = array_filter([
            $explicitReturnTo ?? $request->query('return_to'),
            is_string($referer) && trim($referer) !== '' ? $referer : null,
        ]);

        foreach ($candidatos as $candidato) {
            if (! is_string($candidato) || $candidato === '') {
                continue;
            }

            if (! self::esUrlSeguraMismoHost($candidato)) {
                continue;
            }

            $candPath = '/'.ltrim((string) parse_url($candidato, PHP_URL_PATH), '/');

            // Evitar loop hacia la misma página actual o hacia rutas de autenticación/PDF
            if ($candidato === $currentUrl || $candPath === $currentPath) {
                continue;
            }

            if (Str::startsWith($candPath, ['/login', '/logout', '/password', '/register'])) {
                continue;
            }

            if (Str::endsWith($candPath, ['/pdf', '/exportar'])) {
                continue;
            }

            return $candidato;
        }

        return $fallback;
    }

    /**
     * Devuelve una etiqueta amigable según el destino de retorno resuelto.
     */
    public static function label(string $url, string $default = 'Volver'): string
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return match (true) {
            Str::contains($path, '/empleados/') && Str::endsWith($path, '/historial') => 'Volver al Historial',
            Str::contains($path, '/dispositivos/') && Str::endsWith($path, '/historial') => 'Volver al Historial',
            Str::contains($path, '/mobiliario/') && Str::endsWith($path, '/historial') => 'Volver al Historial',
            Str::startsWith($path, '/actas-descarte') => 'Volver a Actas de Descarte',
            Str::startsWith($path, '/facturas') => 'Volver a Facturas',
            Str::startsWith($path, '/dispositivos/bajas') => 'Volver a Dispositivos Dados de Baja',
            Str::startsWith($path, '/mobiliario/bajas') => 'Volver a Mobiliario Dado de Baja',
            Str::startsWith($path, '/devoluciones/bajas') => 'Volver a Bajas',
            Str::startsWith($path, '/asignaciones/bajas') => 'Volver a Bajas',
            Str::startsWith($path, '/empleados/bajas') => 'Volver a Bajas',
            Str::startsWith($path, '/devoluciones') => 'Volver a Devoluciones',
            Str::startsWith($path, '/asignaciones') => 'Volver a Asignaciones',
            Str::startsWith($path, '/empleados') => 'Volver a Colaboradores',
            Str::startsWith($path, '/dispositivos') => 'Volver a Dispositivos',
            Str::startsWith($path, '/mobiliario') => 'Volver a Mobiliario',
            $path === '/dashboard' || $path === '/' => 'Volver al Inicio',
            default => $default,
        };
    }

    private static function esUrlSeguraMismoHost(string $url): bool
    {
        // Bloquear barras invertidas (/\evil.com -> //evil.com en navegadores WHATWG), caracteres de control y espacios
        if (str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F\s]/', $url) === 1) {
            return false;
        }

        // Permitir rutas relativas internas que inicien con un único "/" (nunca "//" ni "/\")
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return false;
        }

        // Bloquear userinfo (ej. http://invec.test@evil.com)
        if (isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $schemeTarget = strtolower((string) $parsed['scheme']);
        if (! in_array($schemeTarget, ['http', 'https'], true)) {
            return false;
        }

        $hostTarget = strtolower((string) $parsed['host']);
        $portTarget = isset($parsed['port']) ? (int) $parsed['port'] : ($schemeTarget === 'https' ? 443 : 80);

        $request = request();
        $schemeActual = strtolower($request->getScheme());
        $hostActual = strtolower((string) $request->getHost());
        $portActual = (int) $request->getPort();

        if ($hostTarget === $hostActual && $schemeTarget === $schemeActual && $portTarget === $portActual) {
            return true;
        }

        $appUrl = (string) config('app.url');
        $appParsed = parse_url($appUrl);
        if (is_array($appParsed) && ! empty($appParsed['host']) && ! empty($appParsed['scheme'])) {
            $schemeApp = strtolower((string) $appParsed['scheme']);
            $hostApp = strtolower((string) $appParsed['host']);
            $portApp = isset($appParsed['port']) ? (int) $appParsed['port'] : ($schemeApp === 'https' ? 443 : 80);

            return $hostTarget === $hostApp && $schemeTarget === $schemeApp && $portTarget === $portApp;
        }

        return false;
    }
}
