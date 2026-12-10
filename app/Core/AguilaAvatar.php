<?php
declare(strict_types=1);

namespace App\Core;

class AguilaAvatar
{
    public const ESPECIES = [
        'aguila_real' => [
            'nombre'      => 'Águila Real',
            'descripcion' => 'Plumaje café dorado clásico, símbolo de fortaleza e identidad mexicana.',
            'nivel_req'   => 1,
            'rareza'      => 'comun',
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
            'nivel_req'   => 1,
            'rareza'      => 'comun',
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
            'nivel_req'   => 1,
            'rareza'      => 'comun',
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
            'nivel_req'   => 1,
            'rareza'      => 'comun',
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
            'nivel_req'   => 1,
            'rareza'      => 'raro',
            'cuerpo'      => '#1E293B',
            'alas'        => '#0F172A',
            'cabeza'      => '#334155',
            'pecho'       => '#64748B',
            'huevo'       => '#CBD5E1',
            'manchas'     => '#1E293B',
            'aura'        => '#818CF8',
        ],
        'aguila_esmeralda' => [
            'nombre'      => 'Águila Esmeralda',
            'descripcion' => 'Plumaje bosque esmeralda con destellos jade de ingenio y equilibrio.',
            'nivel_req'   => 2,
            'rareza'      => 'raro',
            'cuerpo'      => '#047857',
            'alas'        => '#064E3B',
            'cabeza'      => '#10B981',
            'pecho'       => '#A7F3D0',
            'huevo'       => '#D1FAE5',
            'manchas'     => '#059669',
            'aura'        => '#34D399',
        ],
        'aguila_zafiro' => [
            'nombre'      => 'Águila Zafiro',
            'descripcion' => 'Tonos azul real e índigo que reflejan disciplina y claridad analítica.',
            'nivel_req'   => 3,
            'rareza'      => 'raro',
            'cuerpo'      => '#1D4ED8',
            'alas'        => '#1E3A8A',
            'cabeza'      => '#2563EB',
            'pecho'       => '#BFDBFE',
            'huevo'       => '#DBEAFE',
            'manchas'     => '#1D4ED8',
            'aura'        => '#60A5FA',
        ],
        'aguila_cerezo' => [
            'nombre'      => 'Águila Cerezo',
            'descripcion' => 'Plumaje coral y rosa primaveral para mentes creativas e inspiradoras.',
            'nivel_req'   => 4,
            'rareza'      => 'epico',
            'cuerpo'      => '#BE185D',
            'alas'        => '#831843',
            'cabeza'      => '#F472B6',
            'pecho'       => '#FCE7F3',
            'huevo'       => '#FCE7F3',
            'manchas'     => '#DB2777',
            'aura'        => '#F472B6',
        ],
        'aguila_cyber' => [
            'nombre'      => 'Águila Cyber-Mecha',
            'descripcion' => 'Aleación titanio oscuro con trazos cian neón de innovación tecnológica.',
            'nivel_req'   => 5,
            'rareza'      => 'epico',
            'cuerpo'      => '#0F172A',
            'alas'        => '#020617',
            'cabeza'      => '#1E293B',
            'pecho'       => '#22D3EE',
            'huevo'       => '#CFFAFE',
            'manchas'     => '#06B6D4',
            'aura'        => '#06B6D4',
        ],
        'aguila_fenix' => [
            'nombre'      => 'Águila Fénix',
            'descripcion' => 'Plumas carmesí y flama viva, símbolo de resiliencia y superación.',
            'nivel_req'   => 7,
            'rareza'      => 'epico',
            'cuerpo'      => '#B91C1C',
            'alas'        => '#7F1D1D',
            'cabeza'      => '#EA580C',
            'pecho'       => '#FDE047',
            'huevo'       => '#FFEDD5',
            'manchas'     => '#DC2626',
            'aura'        => '#F97316',
        ],
        'aguila_galactica' => [
            'nombre'      => 'Águila Galáctica',
            'descripcion' => 'Plumaje cósmico violeta con resplandor de nebulosa estelar.',
            'nivel_req'   => 8,
            'rareza'      => 'legendario',
            'cuerpo'      => '#4C1D95',
            'alas'        => '#2E1065',
            'cabeza'      => '#7C3AED',
            'pecho'       => '#F5D0FE',
            'huevo'       => '#EDE9FE',
            'manchas'     => '#9333EA',
            'aura'        => '#C084FC',
        ],
        'aguila_imperial' => [
            'nombre'      => 'Águila Dorada Imperial',
            'descripcion' => 'Edición máxima de honor en oro puro y marfil para leyendas Martinie.',
            'nivel_req'   => 10,
            'rareza'      => 'legendario',
            'cuerpo'      => '#D97706',
            'alas'        => '#92400E',
            'cabeza'      => '#FEF08A',
            'pecho'       => '#FFFBEB',
            'huevo'       => '#FEF9C3',
            'manchas'     => '#B45309',
            'aura'        => '#FACC15',
        ],
    ];

    public const RAREZAS = [
        'comun'      => ['label' => 'Común',      'color' => '#64748B', 'bg' => 'rgba(100, 116, 139, 0.14)'],
        'raro'       => ['label' => 'Raro',       'color' => '#0284C7', 'bg' => 'rgba(2, 132, 199, 0.14)'],
        'epico'      => ['label' => 'Épico',      'color' => '#7C3AED', 'bg' => 'rgba(124, 58, 237, 0.16)'],
        'legendario' => ['label' => 'Legendario', 'color' => '#D97706', 'bg' => 'rgba(217, 119, 6, 0.18)'],
    ];

    public static function obtenerRarezaMeta(?string $rareza): array
    {
        $clave = strtolower(trim((string)$rareza));
        return self::RAREZAS[$clave] ?? self::RAREZAS['comun'];
    }

    public static function obtenerEtapa(int $xp): array
    {
        if ($xp < 200) {
            return ['numero' => 1, 'clave' => 'huevo',        'nombre' => 'Huevo de Águila',      'eclosionado' => false, 'xp_siguiente' => 200,   'xp_base' => 0];
        }
        if ($xp < 400) {
            return ['numero' => 2, 'clave' => 'huevo_grieta', 'nombre' => 'Huevo por Eclosionar', 'eclosionado' => false, 'xp_siguiente' => 400,   'xp_base' => 200];
        }
        if ($xp < 1800) {
            return ['numero' => 3, 'clave' => 'aguilucho',    'nombre' => 'Aguilucho Nacido',     'eclosionado' => true,  'xp_siguiente' => 1800,  'xp_base' => 400];
        }
        if ($xp < 4200) {
            return ['numero' => 4, 'clave' => 'joven',        'nombre' => 'Águila Joven',         'eclosionado' => true,  'xp_siguiente' => 4200,  'xp_base' => 1800];
        }
        if ($xp < 11000) {
            return ['numero' => 5, 'clave' => 'adulta',       'nombre' => 'Águila Exploradora',   'eclosionado' => true,  'xp_siguiente' => 11000, 'xp_base' => 4200];
        }
        return ['numero' => 6, 'clave' => 'legendaria',       'nombre' => 'Águila Legendaria',    'eclosionado' => true,  'xp_siguiente' => null,  'xp_base' => 11000];
    }

    public static function normalizarEspecie(?string $clave): string
    {
        return ($clave !== null && isset(self::ESPECIES[$clave])) ? $clave : 'aguila_real';
    }

    public static function especieDesbloqueada(string $especieClave, int $numeroNivel): bool
    {
        $info = self::ESPECIES[$especieClave] ?? null;
        if ($info === null) {
            return false;
        }
        return $numeroNivel >= (int)($info['nivel_req'] ?? 1);
    }

    /**
     * Renderiza el SVG completo del Águila con sus 5 ranuras:
     * cabeza, atuendo, accesorio, escenario y animacion.
     */
    public static function renderSvg(?string $especieClave, int $xp, ?array $equipo = [], int $size = 200, bool $animado = true): string
    {
        $equipo = $equipo ?? [];
        $clave  = self::normalizarEspecie($especieClave);
        $paleta = self::ESPECIES[$clave];
        $etapa  = self::obtenerEtapa($xp);
        $uid    = 'ag_' . substr(md5($clave . '_' . $xp . '_' . mt_rand()), 0, 6);

        $cabeza    = $equipo['cabeza'] ?? null;
        $atuendo   = $equipo['atuendo'] ?? null;
        $accesorio = $equipo['accesorio'] ?? null;
        $escenario = $equipo['escenario'] ?? null;
        $animacion = $equipo['animacion'] ?? null;

        $animClase = '';
        if ($animado && is_array($animacion) && !empty($animacion['forma_svg'])) {
            $limpia = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)$animacion['forma_svg'])) ?? '';
            if ($limpia !== '') {
                $animClase = ' ' . $limpia;
            }
        }

        $svgClass = 'aguila-svg' . ($animado ? ' aguila-animated' : '') . ' etapa-' . $etapa['clave'] . $animClase;

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '" class="' . $svgClass . '" role="img" aria-label="' . Security::e($paleta['nombre'] . ' - ' . $etapa['nombre']) . '">';
        $svg .= '<defs>';
        $svg .= '<radialGradient id="' . $uid . '_bg" cx="50%" cy="45%" r="52%">';
        $svg .= '<stop offset="0%" stop-color="' . $paleta['aura'] . '" stop-opacity="' . ($etapa['numero'] >= 6 ? '0.42' : '0.20') . '"/>';
        $svg .= '<stop offset="100%" stop-color="' . $paleta['aura'] . '" stop-opacity="0"/>';
        $svg .= '</radialGradient>';
        $svg .= '<clipPath id="' . $uid . '_clip"><circle cx="120" cy="120" r="108"/></clipPath>';
        $svg .= '</defs>';

        // Capa 0: Escenario de fondo (si esta equipado) o aura base
        if (is_array($escenario)) {
            $svg .= '<g clip-path="url(#' . $uid . '_clip)">' . self::renderEscenario($escenario, $uid) . '</g>';
            $svg .= '<circle cx="120" cy="120" r="108" fill="none" stroke="rgba(255,255,255,0.28)" stroke-width="2.5"/>';
        } else {
            $svg .= '<circle cx="120" cy="122" r="102" fill="url(#' . $uid . '_bg)" class="ag-aura-glow"/>';
        }

        // Anillo especial para etapa legendaria o animaciones de aura
        $formaAnim = is_array($animacion) ? (string)($animacion['forma_svg'] ?? '') : '';
        if ($etapa['numero'] >= 6 || in_array($formaAnim, ['anim-glow', 'anim-fire', 'anim-orbit'], true)) {
            $ringColor = is_array($animacion) && !empty($animacion['color_a'])
                ? Security::e((string)$animacion['color_a'])
                : $paleta['aura'];
            $svg .= '<circle cx="120" cy="122" r="94" fill="none" stroke="' . $ringColor . '" stroke-width="2.2" stroke-dasharray="7 6" opacity="0.75" class="ag-aura-ring"/>';
            if ($formaAnim === 'anim-orbit') {
                $svg .= '<g class="ag-orbit-dots"><circle cx="120" cy="28" r="4.5" fill="' . $ringColor . '"/><circle cx="214" cy="122" r="3.5" fill="#FACC15"/><circle cx="120" cy="216" r="4" fill="#38BDF8"/></g>';
            }
        }

        $svg .= '<ellipse cx="120" cy="206" rx="62" ry="11" fill="#0F172A" opacity="0.18" class="ag-shadow"/>';

        if (!$etapa['eclosionado']) {
            $svg .= '<path d="M56 184 Q120 218 184 184 Q176 206 120 210 Q64 206 56 184 Z" fill="#92400E"/>';
            $svg .= '<path d="M62 184 Q120 206 178 184 Q170 198 120 202 Q70 198 62 184 Z" fill="#B45309"/>';

            $eggClass = $etapa['numero'] === 2 ? 'ag-egg ag-egg-cracking' : 'ag-egg';
            $svg .= '<g class="' . $eggClass . '">';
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
            $svg .= '<g class="ag-character">';
            if ($atuendo && ($atuendo['forma_svg'] ?? '') === 'capa') {
                $svg .= self::renderCapaTrasera($atuendo, $etapa['numero']);
            }
            $svg .= self::renderAguilaAdulta($paleta, $etapa['numero'], $clave);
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
     * Renderiza una miniatura aislada para tarjetas del inventario, tienda y selector de recompensas.
     */
    public static function renderMiniPrenda(array $traje, int $size = 64): string
    {
        $ranura = (string)($traje['ranura'] ?? 'cabeza');
        $forma  = (string)($traje['forma_svg'] ?? 'gorra');
        $uid    = 'mn_' . substr(md5(($traje['clave'] ?? $forma) . '_' . mt_rand()), 0, 6);

        if ($ranura === 'escenario') {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '">'
                 . '<defs><clipPath id="' . $uid . '_c"><rect x="14" y="14" width="212" height="212" rx="34"/></clipPath></defs>'
                 . '<g clip-path="url(#' . $uid . '_c)">' . self::renderEscenario($traje, $uid) . '</g>'
                 . '<rect x="14" y="14" width="212" height="212" rx="34" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="4"/>'
                 . '</svg>';
        }

        if ($ranura === 'animacion') {
            $cA = Security::e((string)($traje['color_a'] ?? '#38BDF8'));
            $cB = Security::e((string)($traje['color_b'] ?? '#BAE6FD'));
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '">'
                 . '<defs><radialGradient id="' . $uid . '_an" cx="50%" cy="50%" r="50%">'
                 . '<stop offset="0%" stop-color="' . $cB . '" stop-opacity="0.95"/>'
                 . '<stop offset="100%" stop-color="' . $cA . '" stop-opacity="0.20"/>'
                 . '</radialGradient></defs>'
                 . '<circle cx="120" cy="120" r="96" fill="url(#' . $uid . '_an)"/>'
                 . '<circle cx="120" cy="120" r="76" fill="none" stroke="' . $cA . '" stroke-width="6" stroke-dasharray="14 10"/>'
                 . '<polygon points="104,88 156,120 104,152" fill="' . $cA . '"/>'
                 . '<circle cx="176" cy="64" r="10" fill="' . $cB . '"/>'
                 . '<circle cx="64" cy="176" r="8" fill="' . $cA . '"/>'
                 . '</svg>';
        }

        $inner = match ($ranura) {
            'cabeza'    => '<g transform="translate(0, 56)">' . self::renderCabeza($traje) . '</g>',
            'accesorio' => '<g transform="translate(0, 20)">' . self::renderAccesorio($traje) . '</g>',
            default     => $forma === 'capa'
                ? '<g transform="translate(0, -18)">' . self::renderCapaTrasera($traje, 5) . '</g>'
                : '<g transform="translate(0, -24)">' . self::renderAtuendoFrontal($traje) . '</g>',
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="' . $size . '" height="' . $size . '">' . $inner . '</svg>';
    }

    /**
     * CSS de animaciones desbloqueables reutilizable en Santuario y Perfil Público.
     */
    public static function renderCssAnimaciones(): string
    {
        return <<<'CSS'
<style>
.aguila-svg.anim-breathe .ag-character,
.aguila-svg.anim-breathe .ag-egg { animation: agBreathe 3.2s ease-in-out infinite; transform-origin: 120px 150px; }
.aguila-svg.anim-hover .ag-character,
.aguila-svg.anim-hover .ag-egg { animation: agHover 2.4s ease-in-out infinite; }
.aguila-svg.anim-bounce .ag-character,
.aguila-svg.anim-bounce .ag-egg { animation: agBounce 1.6s cubic-bezier(.34,1.56,.64,1) infinite; }
.aguila-svg.anim-hero .ag-character { animation: agHero 2.2s ease-in-out infinite; transform-origin: 120px 160px; }
.aguila-svg.anim-hero .ag-wing-l { animation: agWingL 1.1s ease-in-out infinite; transform-origin: 84px 136px; }
.aguila-svg.anim-hero .ag-wing-r { animation: agWingR 1.1s ease-in-out infinite; transform-origin: 156px 136px; }
.aguila-svg.anim-glow { filter: drop-shadow(0 0 14px rgba(168, 85, 247, 0.72)); }
.aguila-svg.anim-glow .ag-aura-ring { animation: agSpin 8s linear infinite; transform-origin: 120px 122px; }
.aguila-svg.anim-fire { filter: drop-shadow(0 0 16px rgba(239, 68, 68, 0.80)); }
.aguila-svg.anim-fire .ag-character { animation: agHover 1.7s ease-in-out infinite; }
.aguila-svg.anim-fire .ag-aura-ring { animation: agSpin 4.5s linear infinite; transform-origin: 120px 122px; }
.aguila-svg.anim-orbit .ag-orbit-dots { animation: agSpin 5s linear infinite; transform-origin: 120px 122px; }
.aguila-svg.anim-orbit .ag-character { animation: agHover 2.8s ease-in-out infinite; }
.aguila-svg.anim-pulse .ag-character { animation: agPulse 1.5s ease-in-out infinite; transform-origin: 120px 140px; }
.aguila-svg.anim-dance .ag-character { animation: agDance 1.8s ease-in-out infinite; transform-origin: 120px 180px; }
.aguila-svg.anim-zen .ag-character { animation: agZen 4s ease-in-out infinite; }
.aguila-svg .ag-aura-ring { animation: agSpin 14s linear infinite; transform-origin: 120px 122px; }

@keyframes agBreathe { 0%,100% { transform: scale(1); } 50% { transform: scale(1.035); } }
@keyframes agHover   { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
@keyframes agBounce  { 0%,100% { transform: translateY(0) scaleY(1); } 45% { transform: translateY(-14px) scaleY(1.03); } 70% { transform: translateY(2px) scaleY(0.97); } }
@keyframes agHero    { 0%,100% { transform: translateY(0) rotate(0deg); } 50% { transform: translateY(-8px) rotate(-2deg); } }
@keyframes agWingL   { 0%,100% { transform: rotate(0deg); } 50% { transform: rotate(14deg); } }
@keyframes agWingR   { 0%,100% { transform: rotate(0deg); } 50% { transform: rotate(-14deg); } }
@keyframes agSpin    { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
@keyframes agPulse   { 0%,100% { transform: scale(1); filter: brightness(1); } 50% { transform: scale(1.05); filter: brightness(1.12); } }
@keyframes agDance   { 0%,100% { transform: rotate(0deg); } 25% { transform: rotate(-5deg) translateY(-4px); } 75% { transform: rotate(5deg) translateY(-4px); } }
@keyframes agZen     { 0%,100% { transform: translateY(0); opacity: 0.96; } 50% { transform: translateY(-12px); opacity: 1; } }
</style>
CSS;
    }

    private static function renderEscenario(array $t, string $uid): string
    {
        $forma = (string)($t['forma_svg'] ?? 'esc_cielo');
        $cA    = Security::e((string)($t['color_a'] ?? '#38BDF8'));
        $cB    = Security::e((string)($t['color_b'] ?? '#E0F2FE'));

        $grad = '<defs><linearGradient id="' . $uid . '_sc" x1="0%" y1="0%" x2="0%" y2="100%">'
              . '<stop offset="0%" stop-color="' . $cA . '"/>'
              . '<stop offset="100%" stop-color="' . $cB . '"/>'
              . '</linearGradient></defs>'
              . '<rect x="0" y="0" width="240" height="240" fill="url(#' . $uid . '_sc)"/>';

        $detalle = match ($forma) {
            'esc_cielo' =>
                '<circle cx="182" cy="58" r="22" fill="#FEF08A" opacity="0.9"/>'
                . '<g fill="#FFFFFF" opacity="0.78"><circle cx="60" cy="72" r="18"/><circle cx="80" cy="68" r="22"/><circle cx="98" cy="74" r="16"/>'
                . '<circle cx="164" cy="112" r="14"/><circle cx="182" cy="110" r="18"/><circle cx="198" cy="115" r="12"/></g>',
            'esc_atardecer' =>
                '<circle cx="120" cy="158" r="44" fill="#FEF08A" opacity="0.88"/>'
                . '<path d="M0 176 L54 146 L104 174 L164 142 L240 180 L240 240 L0 240 Z" fill="#7C2D12" opacity="0.55"/>'
                . '<path d="M0 198 L240 198 L240 240 L0 240 Z" fill="#431407" opacity="0.5"/>',
            'esc_estrellas' =>
                '<circle cx="178" cy="62" r="18" fill="#FEF9C3" opacity="0.9"/><circle cx="186" cy="56" r="15" fill="' . $cA . '"/>'
                . '<g fill="#FFFFFF" opacity="0.85"><circle cx="54" cy="58" r="2.2"/><circle cx="86" cy="42" r="1.8"/><circle cx="124" cy="52" r="2.5"/><circle cx="64" cy="110" r="1.6"/><circle cx="192" cy="118" r="2"/><circle cx="48" cy="154" r="1.8"/><circle cx="152" cy="84" r="1.5"/></g>',
            'esc_cyber' =>
                '<g stroke="#22D3EE" stroke-opacity="0.28" stroke-width="1.2">'
                . '<line x1="0" y1="168" x2="240" y2="168"/><line x1="0" y1="188" x2="240" y2="188"/><line x1="0" y1="212" x2="240" y2="212"/>'
                . '<line x1="40" y1="150" x2="10" y2="240"/><line x1="80" y1="150" x2="65" y2="240"/><line x1="120" y1="150" x2="120" y2="240"/><line x1="160" y1="150" x2="175" y2="240"/><line x1="200" y1="150" x2="230" y2="240"/>'
                . '</g>'
                . '<polygon points="120,26 190,66 190,146 120,186 50,146 50,66" fill="none" stroke="#06B6D4" stroke-opacity="0.35" stroke-width="2"/>',
            'esc_otono' =>
                '<path d="M0 184 Q70 162 130 182 T240 176 L240 240 L0 240 Z" fill="#78350F" opacity="0.55"/>'
                . '<g fill="#F59E0B" opacity="0.85"><ellipse cx="56" cy="68" rx="8" ry="4" transform="rotate(28 56 68)"/><ellipse cx="184" cy="76" rx="9" ry="4.5" transform="rotate(-24 184 76)"/><ellipse cx="174" cy="136" rx="7" ry="3.5" transform="rotate(35 174 136)"/><ellipse cx="64" cy="138" rx="8" ry="4" transform="rotate(-18 64 138)"/></g>',
            'esc_nieve' =>
                '<path d="M0 192 L62 128 L122 184 L182 118 L240 186 L240 240 L0 240 Z" fill="#E0F2FE" opacity="0.85"/>'
                . '<g fill="#FFFFFF" opacity="0.9"><circle cx="52" cy="54" r="3"/><circle cx="96" cy="40" r="2.5"/><circle cx="152" cy="64" r="3.2"/><circle cx="194" cy="48" r="2.4"/><circle cx="72" cy="96" r="2.2"/><circle cx="176" cy="102" r="2.8"/></g>',
            'esc_nebulosa' =>
                '<ellipse cx="88" cy="94" rx="74" ry="46" transform="rotate(-22 88 94)" fill="#EC4899" opacity="0.34"/>'
                . '<ellipse cx="156" cy="136" rx="68" ry="38" transform="rotate(18 156 136)" fill="#38BDF8" opacity="0.28"/>'
                . '<g fill="#FFFFFF" opacity="0.9"><circle cx="52" cy="64" r="2.2"/><circle cx="172" cy="52" r="2.6"/><circle cx="194" cy="94" r="1.8"/><circle cx="64" cy="156" r="2"/><circle cx="136" cy="42" r="1.8"/></g>',
            'esc_volcan' =>
                '<path d="M0 198 L72 132 L120 156 L168 128 L240 198 L240 240 L0 240 Z" fill="#450A0A" opacity="0.72"/>'
                . '<g fill="#FACC15" opacity="0.88"><circle cx="68" cy="86" r="3"/><circle cx="172" cy="72" r="2.5"/><circle cx="154" cy="112" r="3.2"/><circle cx="88" cy="126" r="2.2"/><circle cx="118" cy="60" r="2.6"/></g>',
            'esc_cerezo' =>
                '<g fill="#FFFFFF" opacity="0.85"><ellipse cx="56" cy="62" rx="7" ry="4" transform="rotate(-25 56 62)"/><ellipse cx="182" cy="66" rx="8" ry="4.5" transform="rotate(20 182 66)"/><ellipse cx="192" cy="128" rx="6.5" ry="3.8" transform="rotate(-30 192 128)"/><ellipse cx="48" cy="132" rx="7" ry="4" transform="rotate(35 48 132)"/><ellipse cx="122" cy="44" rx="6" ry="3.5" transform="rotate(15 122 44)"/></g>',
            'esc_biblioteca' =>
                '<g fill="#451A03" opacity="0.32"><rect x="28" y="38" width="184" height="10" rx="3"/><rect x="28" y="96" width="184" height="10" rx="3"/><rect x="28" y="154" width="184" height="10" rx="3"/></g>'
                . '<circle cx="120" cy="120" r="64" fill="#FEF3C7" opacity="0.35"/>',
            default => '',
        };

        return $grad . $detalle;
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

    private static function renderAguilaAdulta(array $p, int $etapaNum, string $especieClave = 'aguila_real'): string
    {
        $alasAnchas = $etapaNum >= 5;
        $out        = '<path d="M98 182 L120 204 L142 182 Z" fill="' . $p['alas'] . '"/>';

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

        $ojoColor = $especieClave === 'aguila_cyber' ? '#22D3EE' : '#0F172A';
        $out .= '<g class="ag-eyes">';
        $out .= '<circle cx="107" cy="84" r="6" fill="' . $ojoColor . '"/><circle cx="105.5" cy="82.5" r="2" fill="#FFFFFF"/>';
        $out .= '<circle cx="133" cy="84" r="6" fill="' . $ojoColor . '"/><circle cx="131.5" cy="82.5" r="2" fill="#FFFFFF"/>';
        $out .= '</g>';
        $out .= '<path d="M99 77 L114 80 M141 77 L126 80" stroke="' . $p['alas'] . '" stroke-width="2.5" stroke-linecap="round"/>';
        $out .= '<path d="M112 90 Q120 85 128 90 L120 109 Z" fill="#F59E0B" stroke="#B45309" stroke-width="1.3" stroke-linejoin="round"/>';

        return $out;
    }

    private static function renderCapaTrasera(array $t, int $etapaNum): string
    {
        $cA   = Security::e((string)($t['color_a'] ?? '#0284C7'));
        $cB   = Security::e((string)($t['color_b'] ?? '#F59E0B'));
        $yOff = $etapaNum === 3 ? 14 : 0;
        return '<g transform="translate(0,' . $yOff . ')" class="ag-cape">'
             . '<path d="M84 114 L48 192 Q120 212 192 192 L156 114 Z" fill="' . $cA . '"/>'
             . '<path d="M52 186 Q120 205 188 186" fill="none" stroke="' . $cB . '" stroke-width="5" stroke-linecap="round"/>'
             . '</g>';
    }

    private static function renderAtuendoFrontal(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'bufanda');
        $cA    = Security::e((string)($t['color_a'] ?? '#0284C7'));
        $cB    = Security::e((string)($t['color_b'] ?? '#F59E0B'));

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
            'chamarra' =>
                '<path d="M80 120 L108 124 L108 182 L76 176 Z" fill="' . $cA . '"/>'
                . '<path d="M160 120 L132 124 L132 182 L164 176 Z" fill="' . $cA . '"/>'
                . '<rect x="108" y="124" width="24" height="58" fill="' . $cB . '"/>'
                . '<line x1="120" y1="124" x2="120" y2="182" stroke="' . $cA . '" stroke-width="2.5"/>'
                . '<circle cx="96" cy="144" r="6" fill="' . $cB . '"/>',
            'bata' =>
                '<path d="M80 120 L114 126 L114 186 L76 180 Z" fill="' . $cA . '" stroke="#CBD5E1" stroke-width="1.5"/>'
                . '<path d="M160 120 L126 126 L126 186 L164 180 Z" fill="' . $cA . '" stroke="#CBD5E1" stroke-width="1.5"/>'
                . '<polygon points="104,122 120,142 136,122" fill="' . $cB . '"/>'
                . '<rect x="134" y="148" width="16" height="14" rx="2" fill="none" stroke="' . $cB . '" stroke-width="2"/>',
            'armadura' =>
                '<path d="M82 120 L120 130 L158 120 L164 166 L120 186 L76 166 Z" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2.5"/>'
                . '<polygon points="120,138 134,152 120,168 106,152" fill="' . $cB . '"/>'
                . '<line x1="86" y1="142" x2="104" y2="152" stroke="' . $cB . '" stroke-width="2.5"/>'
                . '<line x1="154" y1="142" x2="136" y2="152" stroke="' . $cB . '" stroke-width="2.5"/>',
            'tunica' =>
                '<path d="M78 120 Q120 132 162 120 L168 188 Q120 198 72 188 Z" fill="' . $cA . '"/>'
                . '<path d="M112 126 L128 126 L132 190 L108 190 Z" fill="' . $cB . '" opacity="0.82"/>'
                . '<circle cx="96" cy="152" r="3" fill="#FEF08A"/><circle cx="144" cy="146" r="2.5" fill="#FEF08A"/><circle cx="146" cy="172" r="3" fill="#FFFFFF"/>',
            default => '',
        };
    }

    private static function renderCabeza(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'gorra');
        $cA    = Security::e((string)($t['color_a'] ?? '#0284C7'));
        $cB    = Security::e((string)($t['color_b'] ?? '#F59E0B'));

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
            'audifonos' =>
                '<path d="M84 84 C84 44 156 44 156 84" fill="none" stroke="' . $cA . '" stroke-width="6.5" stroke-linecap="round"/>'
                . '<rect x="78" y="74" width="12" height="22" rx="6" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2"/>'
                . '<rect x="150" y="74" width="12" height="22" rx="6" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2"/>',
            'casco' =>
                '<path d="M84 74 C84 38 156 38 156 74 L152 84 L88 84 Z" fill="' . $cA . '"/>'
                . '<rect x="92" y="68" width="56" height="14" rx="7" fill="' . $cB . '" opacity="0.9"/>'
                . '<line x1="120" y1="40" x2="120" y2="66" stroke="' . $cB . '" stroke-width="3"/>',
            'halo' =>
                '<ellipse cx="120" cy="36" rx="34" ry="9" fill="none" stroke="' . $cA . '" stroke-width="5.5"/>'
                . '<ellipse cx="120" cy="36" rx="34" ry="9" fill="none" stroke="' . $cB . '" stroke-width="2"/>',
            'mago' =>
                '<ellipse cx="120" cy="64" rx="48" ry="10" fill="' . $cA . '"/>'
                . '<polygon points="94,62 122,16 146,62" fill="' . $cA . '"/>'
                . '<path d="M96 56 Q120 62 144 56" fill="none" stroke="' . $cB . '" stroke-width="4"/>'
                . '<polygon points="120,34 123,41 130,42 125,46 126,52 120,49 114,52 115,46 110,42 117,41" fill="' . $cB . '"/>',
            default => '',
        };
    }

    private static function renderAccesorio(array $t): string
    {
        $forma = (string)($t['forma_svg'] ?? 'lentes_sol');
        $cA    = Security::e((string)($t['color_a'] ?? '#0284C7'));
        $cB    = Security::e((string)($t['color_b'] ?? '#F59E0B'));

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
            'bufanda' =>
                '<rect x="86" y="110" width="68" height="16" rx="8" fill="' . $cA . '"/>'
                . '<path d="M132 121 L149 121 L155 162 L138 162 Z" fill="' . $cA . '"/>'
                . '<line x1="94" y1="118" x2="146" y2="118" stroke="' . $cB . '" stroke-width="3.5" stroke-dasharray="8 6"/>',
            'libro' =>
                '<g transform="rotate(-10 176 126)">'
                . '<rect x="156" y="110" width="38" height="30" rx="4" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2.5"/>'
                . '<line x1="175" y1="111" x2="175" y2="139" stroke="' . $cB . '" stroke-width="2"/>'
                . '<line x1="162" y1="120" x2="171" y2="120" stroke="#FFFFFF" stroke-width="2"/>'
                . '<line x1="179" y1="120" x2="188" y2="120" stroke="#FFFFFF" stroke-width="2"/>'
                . '<line x1="179" y1="128" x2="188" y2="128" stroke="#FFFFFF" stroke-width="2"/>'
                . '</g>',
            'baculo' =>
                '<line x1="178" y1="78" x2="170" y2="196" stroke="' . $cA . '" stroke-width="5.5" stroke-linecap="round"/>'
                . '<circle cx="179" cy="72" r="12" fill="' . $cB . '" stroke="' . $cA . '" stroke-width="2.5"/>'
                . '<circle cx="179" cy="72" r="5" fill="#FFFFFF" opacity="0.8"/>',
            'guitarra' =>
                '<g transform="rotate(-24 166 154)">'
                . '<rect x="163" y="96" width="6" height="44" rx="2" fill="' . $cA . '"/>'
                . '<ellipse cx="166" cy="156" rx="16" ry="20" fill="' . $cA . '" stroke="' . $cB . '" stroke-width="2"/>'
                . '<circle cx="166" cy="152" r="5.5" fill="' . $cB . '"/>'
                . '</g>',
            default => '',
        };
    }
}