<?php
declare(strict_types=1);

namespace App\Core;

class AguilaAvatar
{
    public const ESPECIES = [
        'aguila_real' => [
            'nombre'      => 'Águila Real',
            'descripcion' => 'Plumaje café dorado clásico, símbolo de fortaleza e identidad mexicana.',
            'cuerpo'      => '#6B4423',
            'alas'        => '#4A2E16',
            'cabeza'      => '#85582C',
            'pecho'       => '#D6B07A',
            'huevo'       => '#F4E6CE',
            'manchas'     => '#A16207',
            'aura'        => '#F59E0B',
        ],
        'aguila_calva' => [
            'nombre'      => 'Águila Calva',
            'descripcion' => 'Cabeza nívea de gran contraste con alas oscuras de vuelo majestuoso.',
            'cuerpo'      => '#3B281E',
            'alas'        => '#241711',
            'cabeza'      => '#F8FAFC',
            'pecho'       => '#4E3629',
            'huevo'       => '#F1F5F9',
            'manchas'     => '#64748B',
            'aura'        => '#38BDF8',
        ],
        'aguila_dorada' => [
            'nombre'      => 'Águila Solar',
            'descripcion' => 'Plumas en tonos ámbar y oro brillante para estudiantes destacados.',
            'cuerpo'      => '#B45309',
            'alas'        => '#92400E',
            'cabeza'      => '#D97706',
            'pecho'       => '#FDE68A',
            'huevo'       => '#FEF3C7',
            'manchas'     => '#D97706',
            'aura'        => '#FACC15',
        ],
        'aguila_artica' => [
            'nombre'      => 'Águila Ártica',
            'descripcion' => 'Plumaje blanco glacial con matices plateados y mirada serena.',
            'cuerpo'      => '#CBD5E1',
            'alas'        => '#94A3B8',
            'cabeza'      => '#F8FAFC',
            'pecho'       => '#FFFFFF',
            'huevo'       => '#E0F2FE',
            'manchas'     => '#0284C7',
            'aura'        => '#38BDF8',
        ],
        'aguila_obsidiana' => [
            'nombre'      => 'Águila Obsidiana',
            'descripcion' => 'Plumaje grafito nocturno con reflejos cobalto de precisión.',
            'cuerpo'      => '#1E293B',
            'alas'        => '#0F172A',
            'cabeza'      => '#334155',
            'pecho'       => '#64748B',
            'huevo'       => '#CBD5E1',
            'manchas'     => '#1E293B',
            'aura'        => '#818CF8',
        ],
    ];

    public static function obtenerEtapa(int $xp): array
    {
        if ($xp < 150) {
            return ['numero' => 1, 'clave' => 'huevo',        'nombre' => 'Huevo de Águila',      'eclosionado' => false, 'xp_siguiente' => 150,  'xp_base' => 0];
        }
        if ($xp < 300) {
            return ['numero' => 2, 'clave' => 'huevo_grieta', 'nombre' => 'Huevo por Eclosionar', 'eclosionado' => false, 'xp_siguiente' => 300,  'xp_base' => 150];
        }
        if ($xp < 650) {
            return ['numero' => 3, 'clave' => 'aguilucho',    'nombre' => 'Aguilucho Nacido',     'eclosionado' => true,  'xp_siguiente' => 650,  'xp_base' => 300];
        }
        if ($xp < 1000) {
            return ['numero' => 4, 'clave' => 'joven',        'nombre' => 'Águila Joven',         'eclosionado' => true,  'xp_siguiente' => 1000, 'xp_base' => 650];
        }
        if ($xp < 1500) {
            return ['numero' => 5, 'clave' => 'adulta',       'nombre' => 'Águila Exploradora',   'eclosionado' => true,  'xp_siguiente' => 1500, 'xp_base' => 1000];
        }
        return ['numero' => 6, 'clave' => 'legendaria',       'nombre' => 'Águila Legendaria',    'eclosionado' => true,  'xp_siguiente' => null, 'xp_base' => 1500];
    }

    public static function normalizarEspecie(?string $clave): string
    {
        return ($clave !== null && isset(self::ESPECIES[$clave])) ? $clave : 'aguila_real';
    }

    /**
     * Renderiza el SVG completo del personaje con animacion opcional y trajes equipados.
     *
     * @param array{cabeza?:?array, atuendo?:?array, accesorio?:?array} $equipo
     */
    public static function renderSvg(?string $especieClave, int $xp, array $equipo = [], int $size = 200, bool $animado = true): string
    {
        $clave  = self::normalizarEspecie($especieClave);
        $paleta = self::ESPECIES[$clave];
        $etapa  = self::obtenerEtapa($xp);
        $uid    = 'ag_' . substr(md5($clave . '_' . $xp . '_' . mt_rand()), 0, 6);

        $cabeza    = $equipo['cabeza'] ?? null;
        $atuendo   = $equipo['atuendo'] ?? null;
        $accesorio = $equipo['accesorio'] ?? null;

        $svgClass = 'aguila-svg' . ($animado ? ' aguila-animated' : '') . ' etapa-' . $etapa['clave'];

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '" class="' . $svgClass . '" role="img" aria-label="' . Security::e($paleta['nombre'] . ' - ' . $etapa['nombre']) . '">';
        $svg .= '<defs>';
        $svg .= '<radialGradient id="' . $uid . '_bg" cx="50%" cy="45%" r="52%">';
        $svg .= '<stop offset="0%" stop-color="' . $paleta['aura'] . '" stop-opacity="' . ($etapa['numero'] >= 6 ? '0.38' : '0.18') . '"/>';
        $svg .= '<stop offset="100%" stop-color="' . $paleta['aura'] . '" stop-opacity="0"/>';
        $svg .= '</radialGradient>';
        $svg .= '</defs>';

        // Fondo circular y aura
        $svg .= '<circle cx="120" cy="122" r="102" fill="url(#' . $uid . '_bg)" class="ag-aura-glow"/>';
        if ($etapa['numero'] >= 6) {
            $svg .= '<circle cx="120" cy="122" r="92" fill="none" stroke="' . $paleta['aura'] . '" stroke-width="2" stroke-dasharray="6 6" opacity="0.7" class="ag-aura-ring"/>';
        }

        // Sombra fija en el suelo
        $svg .= '<ellipse cx="120" cy="206" rx="62" ry="11" fill="#0F172A" opacity="0.14" class="ag-shadow"/>';

        if (!$etapa['eclosionado']) {
            $svg .= '<path d="M56 184 Q120 218 184 184 Q176 206 120 210 Q64 206 56 184 Z" fill="#92400E"/>';
            $svg .= '<path d="M62 184 Q120 206 178 184 Q170 198 120 202 Q70 198 62 184 Z" fill="#B45309"/>';

            $eggClass = $etapa['numero'] === 2 ? 'ag-egg ag-egg-cracking' : 'ag-egg';
            $svg .= '<g class="' . $eggClass . '">';
            $svg .= self::renderHuevoCuerpo($paleta, $etapa['numero'] === 2);
            $svg .= '</g>';
        
            if ($atuendo && ($atuendo['forma_svg'] ?? '') === 'capa') {
                $svg .= self::renderCapaTrasera($atuendo, 3);
            }
            $svg .= self::renderHuevoCuerpo($paleta, $etapa['numero'] === 2);
            if ($atuendo && ($atuendo['forma_svg'] ?? '') !== 'capa') {
                $svg .= '<g transform="translate(0, 26)">' . self::renderAtuendoFrontal($atuendo) . '</g>';
            }
            if ($accesorio) {
                $svg .= '<g transform="translate(0, 32)">' . self::renderAccesorio($accesorio) . '</g>';
            }
            if ($cabeza) {
                $svg .= '<g transform="translate(0, 24)">' . self::renderCabeza($cabeza) . '</g>';
            }
            $svg .= '</g>';
        } elseif ($etapa['numero'] === 3) {
            // Aguilucho recien eclosionado
            $svg .= '<g class="ag-character">';
            if ($atuendo && ($atuendo['forma_svg'] ?? '') === 'capa') {
                $svg .= self::renderCapaTrasera($atuendo, 3);
            }
            $svg .= self::renderAguilucho($paleta);
            if ($atuendo && ($atuendo['forma_svg'] ?? '') !== 'capa') {
                $svg .= '<g transform="translate(0, 14)">' . self::renderAtuendoFrontal($atuendo) . '</g>';
            }
            if ($accesorio) {
                $svg .= '<g transform="translate(0, 16)">' . self::renderAccesorio($accesorio) . '</g>';
            }
            if ($cabeza) {
                $svg .= '<g transform="translate(0, 14)">' . self::renderCabeza($cabeza) . '</g>';
            }
            $svg .= '</g>';
        } else {
            // Aguila joven, exploradora y legendaria
            $svg .= '<g class="ag-character">';
            if ($atuendo && ($atuendo['forma_svg'] ?? '') === 'capa') {
                $svg .= self::renderCapaTrasera($atuendo, $etapa['numero']);
            }
            $svg .= self::renderAguilaAdulta($paleta, $etapa['numero']);
            if ($atuendo && ($atuendo['forma_svg'] ?? '') !== 'capa') {
                $svg .= self::renderAtuendoFrontal($atuendo);
            }
            if ($accesorio) {
                $svg .= self::renderAccesorio($accesorio);
            }
            if ($cabeza) {
                $svg .= self::renderCabeza($cabeza);
            }
            $svg .= '</g>';
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Mini vista previa aislada de una prenda para la vitrina / guardarropa.
     */
    public static function renderMiniPrenda(array $traje, int $size = 64): string
    {
        $ranura = (string)($traje['ranura'] ?? 'cabeza');
        $forma  = (string)($traje['forma_svg'] ?? 'gorra');

        $inner = match ($ranura) {
            'cabeza'    => '<g transform="translate(0, 56)">' . self::renderCabeza($traje) . '</g>',
            'accesorio' => '<g transform="translate(0, 22)">' . self::renderAccesorio($traje) . '</g>',
            default     => $forma === 'capa'
                ? '<g transform="translate(0, -18)">' . self::renderCapaTrasera($traje, 5) . '</g>'
                : '<g transform="translate(0, -24)">' . self::renderAtuendoFrontal($traje) . '</g>',
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '">' . $inner . '</svg>';
    }

    private static function renderHuevoCuerpo(array $p, bool $agrietado): string
    {
        $out  = '<path d="M120 72 C154 72 172 118 168 156 C164 184 146 198 120 198 C94 198 76 184 72 156 C68 118 86 72 120 72 Z" fill="' . $p['huevo'] . '" stroke="#CBD5E1" stroke-width="2.5"/>';
        $out .= '<ellipse cx="98" cy="128" rx="10" ry="14" transform="rotate(-18 98 128)" fill="' . $p['manchas'] . '" opacity="0.28"/>';
        $out .= '<ellipse cx="144" cy="146" rx="12" ry="9" transform="rotate(20 144 146)" fill="' . $p['manchas'] . '" opacity="0.24"/>';
        $out .= '<circle cx="134" cy="108" r="6" fill="' . $p['manchas'] . '" opacity="0.22"/>';
        $out .= '<path d="M92 104 Q98 86 112 82" fill="none" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" opacity="0.65"/>';

        if ($agrietado) {
            $out .= '<polyline points="84,132 102,124 114,138 128,122 142,135 158,126" fill="none" stroke="#334155" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';
            $out .= '<polyline points="114,138 118,150 108,158" fill="none" stroke="#334155" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
        }

        return $out;
    }

    private static function renderAguilucho(array $p): string
    {
        $out  = '<g class="ag-wing-l"><ellipse cx="76" cy="146" rx="16" ry="22" transform="rotate(22 76 146)" fill="' . $p['alas'] . '"/></g>';
        $out .= '<g class="ag-wing-r"><ellipse cx="164" cy="146" rx="16" ry="22" transform="rotate(-22 164 146)" fill="' . $p['alas'] . '"/></g>';
        $out .= '<ellipse cx="120" cy="144" rx="40" ry="38" fill="' . $p['cuerpo'] . '"/>';
        $out .= '<ellipse cx="120" cy="150" rx="26" ry="24" fill="' . $p['pecho'] . '"/>';
        $out .= '<circle cx="120" cy="102" r="34" fill="' . $p['cabeza'] . '"/>';
        $out .= '<path d="M112 69 L120 57 L126 69 L133 61 L130 73 Z" fill="' . $p['cabeza'] . '"/>';
        $out .= '<g class="ag-eyes">';
        $out .= '<circle cx="107" cy="100" r="6.5" fill="#0F172A"/><circle cx="105" cy="98" r="2.2" fill="#FFFFFF"/>';
        $out .= '<circle cx="133" cy="100" r="6.5" fill="#0F172A"/><circle cx="131" cy="98" r="2.2" fill="#FFFFFF"/>';
        $out .= '</g>';
        $out .= '<path d="M113 106 Q120 102 127 106 L120 121 Z" fill="#F59E0B" stroke="#B45309" stroke-width="1.2"/>';
        $out .= '<path d="M74 158 L90 172 L106 158 L120 173 L134 158 L150 172 L166 158 C166 190 146 202 120 202 C94 202 74 190 74 158 Z" fill="' . $p['huevo'] . '" stroke="#CBD5E1" stroke-width="2"/>';
        return $out;
    }

    private static function renderAguilaAdulta(array $p, int $etapaNum): string
    {
        $alasAnchas = $etapaNum >= 5;
        $out = '<path d="M98 182 L120 204 L142 182 Z" fill="' . $p['alas'] . '"/>';

        if ($alasAnchas) {
            $out .= '<g class="ag-wing-l"><path d="M84 124 C46 112 30 140 36 168 C48 164 62 170 78 178 Z" fill="' . $p['alas'] . '"/></g>';
            $out .= '<g class="ag-wing-r"><path d="M156 124 C194 112 210 140 204 168 C192 164 178 170 162 178 Z" fill="' . $p['alas'] . '"/></g>';
        } else {
            $out .= '<g class="ag-wing-l"><path d="M84 126 C56 126 48 156 60 178 C70 174 78 174 84 176 Z" fill="' . $p['alas'] . '"/></g>';
            $out .= '<g class="ag-wing-r"><path d="M156 126 C184 126 192 156 180 178 C170 174 162 174 156 176 Z" fill="' . $p['alas'] . '"/></g>';
        }

        $out .= '<ellipse cx="120" cy="152" rx="44" ry="44" fill="' . $p['cuerpo'] . '"/>';
        $out .= '<ellipse cx="120" cy="156" rx="28" ry="32" fill="' . $p['pecho'] . '"/>';

        $out .= '<path d="M98 192 L92 204 M103 193 L103 206 M108 192 L113 204" stroke="#F59E0B" stroke-width="4.5" stroke-linecap="round"/>';
        $out .= '<path d="M132 192 L127 204 M137 193 L137 206 M142 192 L148 204" stroke="#F59E0B" stroke-width="4.5" stroke-linecap="round"/>';

        $out .= '<path d="M92 108 Q106 124 120 116 Q134 124 148 108 L142 96 L98 96 Z" fill="' . $p['cabeza'] . '"/>';
        $out .= '<circle cx="120" cy="86" r="32" fill="' . $p['cabeza'] . '"/>';

        if ($etapaNum >= 5) {
            $out .= '<path d="M104 58 L112 44 L120 55 L128 43 L136 58 Z" fill="' . $p['cabeza'] . '"/>';
        } else {
            $out .= '<path d="M111 56 L120 46 L129 56 Z" fill="' . $p['cabeza'] . '"/>';
        }

        $out .= '<g class="ag-eyes">';
        $out .= '<circle cx="107" cy="84" r="6" fill="#0F172A"/><circle cx="105.5" cy="82.5" r="2" fill="#FFFFFF"/>';
        $out .= '<circle cx="133" cy="84" r="6" fill="#0F172A"/><circle cx="131.5" cy="82.5" r="2" fill="#FFFFFF"/>';
        $out .= '</g>';
        $out .= '<path d="M99 77 L114 80 M141 77 L126 80" stroke="' . $p['alas'] . '" stroke-width="2.5" stroke-linecap="round"/>';
        $out .= '<path d="M112 90 Q120 85 128 90 L120 109 Z" fill="#F59E0B" stroke="#B45309" stroke-width="1.3" stroke-linejoin="round"/>';

        return $out;
    }

    private static function renderCapaTrasera(array $t, int $etapaNum): string
    {
        $cA = Security::e($t['color_a'] ?? '#0284C7');
        $cB = Security::e($t['color_b'] ?? '#F59E0B');
        $yOff = $etapaNum === 3 ? 14 : 0;
        return '<g transform="translate(0,' . $yOff . ')" class="ag-cape">'
             . '<path d="M84 114 L48 192 Q120 212 192 192 L156 114 Z" fill="' . $cA . '"/>'
             . '<path d="M52 186 Q120 205 188 186" fill="none" stroke="' . $cB . '" stroke-width="5" stroke-linecap="round"/>'
             . '</g>';
    }

    private static function renderAtuendoFrontal(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'bufanda');
        $cA    = Security::e($t['color_a'] ?? '#0284C7');
        $cB    = Security::e($t['color_b'] ?? '#F59E0B');

        return match ($forma) {
            'bufanda' =>
                '<rect x="86" y="110" width="68" height="17" rx="8" fill="' . $cA . '"/>'
                . '<path d="M132 122 L150 122 L156 164 L138 164 Z" fill="' . $cA . '"/>'
                . '<line x1="94" y1="118.5" x2="146" y2="118.5" stroke="' . $cB . '" stroke-width="3.5" stroke-dasharray="8 6"/>'
                . '<line x1="138" y1="156" x2="154" y2="156" stroke="' . $cB . '" stroke-width="4"/>',
            'mono' =>
                '<polygon points="120,120 98,110 98,132" fill="' . $cA . '"/>'
                . '<polygon points="120,120 142,110 142,132" fill="' . $cA . '"/>'
                . '<circle cx="120" cy="121" r="7" fill="' . $cB . '"/>',
            'sudadera' =>
                '<path d="M82 122 Q120 132 158 122 L162 178 Q120 190 78 178 Z" fill="' . $cA . '"/>'
                . '<path d="M98 124 Q120 136 142 124" fill="none" stroke="' . $cB . '" stroke-width="4"/>'
                . '<rect x="102" y="154" width="36" height="18" rx="6" fill="' . $cB . '" opacity="0.85"/>',
            'sueter' =>
                '<path d="M82 122 Q120 130 158 122 L160 176 Q120 188 80 176 Z" fill="' . $cA . '"/>'
                . '<polyline points="84,146 96,138 108,146 120,138 132,146 144,138 156,146" fill="none" stroke="' . $cB . '" stroke-width="4" stroke-linejoin="round"/>'
                . '<line x1="84" y1="164" x2="156" y2="164" stroke="#FFFFFF" stroke-width="3" stroke-dasharray="6 6"/>',
            'sarape' =>
                '<path d="M80 118 L160 118 L172 172 L120 186 L68 172 Z" fill="' . $cA . '"/>'
                . '<polygon points="75,144 165,144 168,156 72,156" fill="#FFFFFF"/>'
                . '<polygon points="72,156 168,156 171,168 69,168" fill="' . $cB . '"/>'
                . '<polygon points="120,126 128,136 120,146 112,136" fill="#FACC15"/>',
            default => '',
        };
    }

    private static function renderCabeza(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'gorra');
        $cA    = Security::e($t['color_a'] ?? '#0284C7');
        $cB    = Security::e($t['color_b'] ?? '#F59E0B');

        return match ($forma) {
            'gorra' =>
                '<path d="M88 64 C90 40 150 40 152 64 Z" fill="' . $cA . '"/>'
                . '<path d="M84 62 Q126 56 168 66 Q152 72 86 67 Z" fill="' . $cB . '"/>'
                . '<circle cx="120" cy="43" r="4" fill="' . $cB . '"/>',
            'boina' =>
                '<ellipse cx="122" cy="54" rx="34" ry="14" transform="rotate(-8 122 54)" fill="' . $cA . '"/>'
                . '<rect x="118" y="38" width="4" height="8" rx="2" fill="' . $cB . '"/>'
                . '<circle cx="136" cy="54" r="4" fill="' . $cB . '"/>',
            'birrete' =>
                '<polygon points="120,32 164,48 120,62 76,48" fill="' . $cA . '"/>'
                . '<rect x="96" y="54" width="48" height="11" rx="3" fill="' . $cA . '"/>'
                . '<line x1="158" y1="50" x2="162" y2="74" stroke="' . $cB . '" stroke-width="3" stroke-linecap="round"/>'
                . '<circle cx="162" cy="76" r="4" fill="' . $cB . '"/>',
            'corona' =>
                '<polygon points="90,62 94,38 108,52 120,32 132,52 146,38 150,62" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2" stroke-linejoin="round"/>'
                . '<circle cx="120" cy="52" r="4" fill="' . $cB . '"/>',
            'explorador' =>
                '<ellipse cx="120" cy="62" rx="46" ry="9" fill="' . $cA . '"/>'
                . '<path d="M94 60 L102 38 Q120 34 138 38 L146 60 Z" fill="' . $cA . '"/>'
                . '<rect x="96" y="52" width="48" height="6" fill="' . $cB . '"/>',
            'bandana' =>
                '<rect x="87" y="64" width="66" height="11" rx="5" fill="' . $cA . '"/>'
                . '<path d="M150 68 L168 62 L164 74 Z" fill="' . $cB . '"/>'
                . '<circle cx="120" cy="69.5" r="4" fill="' . $cB . '"/>',
            'charro' =>
                '<ellipse cx="120" cy="62" rx="58" ry="12" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2.5"/>'
                . '<path d="M96 58 L104 32 Q120 26 136 32 L144 58 Z" fill="' . $cA . '"/>'
                . '<path d="M96 54 Q120 60 144 54" fill="none" stroke="' . $cB . '" stroke-width="4"/>',
            'cempasuchil' =>
                '<circle cx="94" cy="58" r="9" fill="' . $cA . '"/><circle cx="107" cy="51" r="10" fill="' . $cB . '"/>'
                . '<circle cx="120" cy="48" r="11" fill="' . $cA . '"/><circle cx="133" cy="51" r="10" fill="' . $cB . '"/>'
                . '<circle cx="146" cy="58" r="9" fill="' . $cA . '"/>',
            'navidad' =>
                '<path d="M88 62 C94 34 128 24 158 46 L146 62 Z" fill="' . $cA . '"/>'
                . '<rect x="84" y="57" width="68" height="11" rx="5.5" fill="' . $cB . '" stroke="#E2E8F0" stroke-width="1"/>'
                . '<circle cx="159" cy="47" r="7" fill="' . $cB . '" stroke="#E2E8F0" stroke-width="1"/>',
            default => '',
        };
    }

    private static function renderAccesorio(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'lentes_sol');
        $cA    = Security::e($t['color_a'] ?? '#0284C7');
        $cB    = Security::e($t['color_b'] ?? '#F59E0B');

        return match ($forma) {
            'lentes_sol' =>
                '<rect x="92" y="76" width="24" height="15" rx="5" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2"/>'
                . '<rect x="124" y="76" width="24" height="15" rx="5" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2"/>'
                . '<line x1="116" y1="82" x2="124" y2="82" stroke="' . $cB . '" stroke-width="2.5"/>',
            'lentes_red' =>
                '<circle cx="106" cy="84" r="11" fill="#FFFFFF" fill-opacity="0.22" stroke="' . $cA . '" stroke-width="3"/>'
                . '<circle cx="134" cy="84" r="11" fill="#FFFFFF" fill-opacity="0.22" stroke="' . $cA . '" stroke-width="3"/>'
                . '<line x1="117" y1="84" x2="123" y2="84" stroke="' . $cA . '" stroke-width="2.5"/>',
            'lentes_estr' =>
                '<polygon points="105,72 109,80 118,81 111,86 113,95 105,90 97,95 99,86 92,81 101,80" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="1.5"/>'
                . '<polygon points="135,72 139,80 148,81 141,86 143,95 135,90 127,95 129,86 122,81 131,80" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="1.5"/>'
                . '<line x1="115" y1="83" x2="125" y2="83" stroke="' . $cB . '" stroke-width="2.5"/>',
            'antifaz' =>
                '<path d="M88 82 Q104 70 120 79 Q136 70 152 82 Q144 96 128 91 L120 87 L112 91 Q96 96 88 82 Z" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2"/>'
                . '<circle cx="107" cy="84" r="4.5" fill="#FFFFFF"/><circle cx="133" cy="84" r="4.5" fill="#FFFFFF"/>',
            'audifonos' =>
                '<path d="M84 86 C84 48 156 48 156 86" fill="none" stroke="' . $cA . '" stroke-width="6" stroke-linecap="round"/>'
                . '<rect x="78" y="76" width="12" height="22" rx="6" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2"/>'
                . '<rect x="150" y="76" width="12" height="22" rx="6" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2"/>',
            'escudo' =>
                '<path d="M148 134 L176 134 L176 154 C176 168 162 176 162 176 C162 176 148 168 148 154 Z" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2.5"/>'
                . '<polygon points="162,142 165,149 172,150 167,154 168,161 162,157 156,161 157,154 152,150 159,149" fill="' . $cB . '"/>',
            'medalla' =>
                '<polygon points="112,118 120,136 128,118" fill="' . $cA . '"/>'
                . '<circle cx="120" cy="144" r="11" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2.5"/>'
                . '<circle cx="120" cy="144" r="5" fill="#FFFFFF" opacity="0.5"/>',
            default => '',
        };
    }
}