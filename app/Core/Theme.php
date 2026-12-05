<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

class Theme
{
    private static ?array $cache = null;

    public const DEFAULT_PRIMARY   = '#0284C7';
    public const DEFAULT_SECONDARY = '#475569';

    public static function obtenerConfig(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [
            'nombre_institucion'      => 'Colegio Martinie',
            'cct'                     => '26PBH0123A',
            'logo_url'                => null,
            'login_bg_url'            => null,
            'color_primario'          => self::DEFAULT_PRIMARY,
            'color_secundario'        => self::DEFAULT_SECONDARY,
            'ciclo_actual_id'         => null,
            'ciclo_nombre'            => 'Sin ciclo activo',
            'umbral_inactividad_dias' => 5,
        ];

        try {
            $db  = Database::getConnection();
            $row = $db->query(
                "SELECT c.nombre_institucion, c.cct, c.logo_url, c.login_bg_url,
                        c.color_primario, c.color_secundario,
                        c.ciclo_actual_id, c.umbral_inactividad_dias,
                        ce.nombre AS ciclo_nombre
                 FROM configuracion_colegio c
                 LEFT JOIN ciclos_escolares ce ON ce.id = c.ciclo_actual_id
                 WHERE c.id = 1
                 LIMIT 1"
            )->fetch();

            if ($row) {
                $row['color_primario']   = self::sanitizarHex($row['color_primario'] ?? null, self::DEFAULT_PRIMARY);
                $row['color_secundario'] = self::sanitizarHex($row['color_secundario'] ?? null, self::DEFAULT_SECONDARY);
                $row['ciclo_nombre']     = $row['ciclo_nombre'] ?: 'Sin ciclo activo';
                self::$cache = array_merge($defaults, $row);
                return self::$cache;
            }
        } catch (Throwable) {
        }

        self::$cache = $defaults;
        return self::$cache;
    }

    public static function asset(string $rutaPublica): string
    {
        $limpia     = '/' . ltrim($rutaPublica, '/');
        $rutaFisica = dirname(__DIR__, 2) . '/public' . $limpia;
        $version    = is_file($rutaFisica) ? (string)filemtime($rutaFisica) : '2';
        return $limpia . '?v=' . $version;
    }

    public static function renderFavicon(?array $config = null): string
    {
        $cfg      = $config ?? self::obtenerConfig();
        $logoUrl  = !empty($cfg['logo_url']) ? (string)$cfg['logo_url'] : '/assets/img/Logo_martinie.png';
        $ext      = strtolower(pathinfo((string)(parse_url($logoUrl, PHP_URL_PATH) ?: ''), PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp'        => 'image/webp',
            'svg'         => 'image/svg+xml',
            'ico'         => 'image/x-icon',
            default       => 'image/png',
        };

        $href = Security::e(self::asset($logoUrl));

        return '<link rel="icon" type="' . $mimeType . '" href="' . $href . '">' . "\n"
             . '    <link rel="shortcut icon" type="' . $mimeType . '" href="' . $href . '">' . "\n"
             . '    <link rel="apple-touch-icon" href="' . $href . '">';
    }

    public static function sanitizarHex(?string $hex, string $fallback): string
    {
        $limpio = strtoupper(trim((string)$hex));
        if (preg_match('/^#[0-9A-F]{6}$/', $limpio)) {
            return $limpio;
        }
        return $fallback;
    }

    public static function renderCssVars(?array $config = null): string
    {
        $base = self::obtenerConfig();
        $cfg  = is_array($config) ? array_merge($base, array_filter($config, fn($v) => $v !== null && $v !== '')) : $base;

        $primario      = self::sanitizarHex($cfg['color_primario'] ?? null, self::DEFAULT_PRIMARY);
        $secundario    = self::sanitizarHex($cfg['color_secundario'] ?? null, self::DEFAULT_SECONDARY);
        $primarioHover = self::ajustarBrillo($primario, -0.18);
        $primarioText  = self::ajustarBrillo($primario, -0.22);
        $secHover      = self::ajustarBrillo($secundario, -0.18);

        $primDarkBtn   = self::luminancia($primario) < 0.20 ? self::ajustarBrillo($primario, 0.16) : $primario;
        $primDarkHover = self::ajustarBrillo($primDarkBtn, -0.15);
        $primDarkText  = self::ajustarBrillo($primario, 0.42);
        $secDarkAccent = self::luminancia($secundario) < 0.28 ? self::ajustarBrillo($secundario, 0.24) : $secundario;
        $secDarkHover  = self::ajustarBrillo($secDarkAccent, -0.14);

        $darkBody   = self::mezclarHex('#0F172A', $secundario, 0.18);
        $darkPanel  = self::mezclarHex('#1E293B', $secundario, 0.20);
        $darkBorder = self::mezclarHex('#334155', $secundario, 0.24);

        [$r, $g, $b]    = self::hexARgb($primario);
        [$dr, $dg, $db] = self::hexARgb($primDarkBtn);
        [$sr, $sg, $sb] = self::hexARgb($secundario);

        return "<style id=\"martinie-theme-vars\">
:root {
    --blue: {$primario};
    --blue-hover: {$primarioHover};
    --blue-light: rgba({$r}, {$g}, {$b}, 0.12);
    --blue-text: {$primarioText};
    --accent: {$secundario};
    --accent-hover: {$secHover};
    --accent-light: rgba({$sr}, {$sg}, {$sb}, 0.12);
    --btn-blue: {$primario};
    --btn-blue-hover: {$primarioHover};
}
body.dark-mode {
    --bg-body: {$darkBody};
    --bg-panel: {$darkPanel};
    --border: {$darkBorder};
    --blue: {$primDarkBtn};
    --blue-hover: {$primDarkHover};
    --blue-light: rgba({$dr}, {$dg}, {$db}, 0.22);
    --blue-text: {$primDarkText};
    --accent: {$secDarkAccent};
    --accent-hover: {$secDarkHover};
    --btn-blue: {$primDarkBtn};
    --btn-blue-hover: {$primDarkHover};
}
</style>";
    }

    private static function hexARgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private static function luminancia(string $hex): float
    {
        [$r, $g, $b] = self::hexARgb($hex);
        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    }

    private static function mezclarHex(string $baseHex, string $tinteHex, float $pesoTinte): string
    {
        [$r1, $g1, $b1] = self::hexARgb($baseHex);
        [$r2, $g2, $b2] = self::hexARgb($tinteHex);

        $r = (int)round($r1 * (1 - $pesoTinte) + $r2 * $pesoTinte);
        $g = (int)round($g1 * (1 - $pesoTinte) + $g2 * $pesoTinte);
        $b = (int)round($b1 * (1 - $pesoTinte) + $b2 * $pesoTinte);

        return sprintf('#%02X%02X%02X', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    private static function ajustarBrillo(string $hex, float $factor): string
    {
        [$r, $g, $b] = self::hexARgb($hex);

        if ($factor < 0) {
            $mult = 1 + $factor;
            $r = (int)max(0, round($r * $mult));
            $g = (int)max(0, round($g * $mult));
            $b = (int)max(0, round($b * $mult));
        } else {
            $r = (int)min(255, round($r + (255 - $r) * $factor));
            $g = (int)min(255, round($g + (255 - $g) * $factor));
            $b = (int)min(255, round($b + (255 - $b) * $factor));
        }

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }
}