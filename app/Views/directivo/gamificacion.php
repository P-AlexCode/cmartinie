<?php
declare(strict_types=1);

use App\Core\Security;

$criteriosLabels = [
    'manual'                      => 'Entrega manual / Reconocimiento directo',
    'xp_acumulado'                => 'XP total acumulado',
    'hitos_aprobados_total'       => 'Total de hitos aprobados',
    'participaciones_destacadas'  => 'Participaciones destacadas en aula',
    'primera_entrega_tiempo'      => 'Primera entrega a tiempo',
    'arranque_estrategico'        => 'Arranque estratégico (Hito 1)',
    'primer_proyecto_completo'    => 'Primer proyecto completado al 100%',
    'racha_entregas'              => 'Racha de entregas puntuales',
    'racha_estrategico'           => 'Racha de niveles Estratégicos',
    'fases_destacadas_acumuladas' => 'Fases acumuladas en Autónomo/Estratégico',
    'fases_intermedias_sin_error' => 'Fases intermedias sin correcciones',
    'cierres_estrategicos'        => 'Cierres de proyecto en Estratégico',
    'sinergia_transversal'        => 'Sinergia transversal (Hitos 1 y 2)',
    'resiliencia_correccion'      => 'Superar corrección con nivel alto',
    'defensa_final_todos'         => '100% de hitos en todas las materias',
    'leyenda_nivel_y_avance'      => 'Rango Leyenda (XP + 100% proyectos)',
    'lider_equipo'                => 'Designación como líder de equipo',
    'evento_temporada'            => 'Evento de temporada / fecha especial',
];

$emblemasOpciones = [
    'emblem-bronze'  => 'Bronce / Reloj',
    'emblem-target'  => 'Objetivo / Estrategia',
    'emblem-pioneer' => 'Bandera / Pionero',
    'emblem-fire'    => 'Flama / Racha',
    'emblem-diamond' => 'Diamante / Excelencia',
    'emblem-owl'     => 'Libro / Sabiduría',
    'emblem-math'    => 'Cálculo / Analítica',
    'emblem-globe'   => 'Globo / Comunicación',
    'emblem-synergy' => 'Capas / Sinergia',
    'emblem-shield'  => 'Escudo / Resiliencia',
    'emblem-rocket'  => 'Cohete / Proyecto Épico',
    'emblem-crown'   => 'Corona / Leyenda',
];

$mesesNombres = [
    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];

$ranurasLabels = [
    'cabeza'    => 'Cabeza',
    'atuendo'   => 'Atuendo',
    'accesorio' => 'Accesorio',
    'escenario' => 'Escenario',
    'animacion' => 'Animación',
];

$trajesJs = array_map(fn($t) => [
    'id'          => (int)$t['id'],
    'nombre'      => (string)$t['nombre'],
    'ranura'      => (string)$t['ranura'],
    'rareza'      => (string)$t['rareza'],
    'color_a'     => (string)$t['color_a'],
    'color_b'     => (string)$t['color_b'],
    'es_tienda'   => (int)$t['es_tienda'],
    'es_temporada'=> (int)$t['es_temporada'],
], $catalogoTrajes ?? []);

$buildPageUrl = static function (string $tab, int $p, string $q, string $est): string {
    $params = ['tab' => $tab, 'page' => $p];
    if ($q !== '') {
        $params['q'] = $q;
    }
    if ($est !== '' && $est !== 'todos') {
        $params['estado'] = $est;
    }
    return '/directivo/gamificacion?' . http_build_query($params);
};

$siguienteNumeroNivel = 1;
foreach ($niveles as $nv) {
    $siguienteNumeroNivel = max($siguienteNumeroNivel, (int)$nv['numero_nivel'] + 1);
}
?>
<div class="content-pad" style="max-width: 1400px;">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap;">
        <div>
            <h3>Administración de Gamificación y Recompensas</h3>
            <p>Crea y gestiona insignias, eventos especiales, niveles de XP y audita los canjes de beneficios aprobados por los docentes.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="btn-primary" onclick="abrirModalInsigniaDir(null)">+ Nueva Insignia</button>
            <button type="button" class="btn-secondary" onclick="abrirModalEventoDir(null)">+ Nuevo Evento Especial</button>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><span><?= Security::e($flashExito) ?></span></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><span><?= Security::e($flashError) ?></span></div>
    <?php endif; ?>

    <div class="role-tabs primary-tabs">
        <a href="/directivo/gamificacion?tab=insignias" class="role-tab-btn <?= $tabActivo === 'insignias' ? 'active' : '' ?>" style="text-decoration: none;">
            Catálogo de Insignias (<?= (int)$totalInsignias ?>)
        </a>
        <a href="/directivo/gamificacion?tab=eventos" class="role-tab-btn <?= $tabActivo === 'eventos' ? 'active' : '' ?>" style="text-decoration: none;">
            Eventos Especiales (<?= (int)$totalEventos ?>)
        </a>
        <a href="/directivo/gamificacion?tab=niveles" class="role-tab-btn <?= $tabActivo === 'niveles' ? 'active' : '' ?>" style="text-decoration: none;">
            Niveles de XP (<?= count($niveles) ?>)
        </a>
        <a href="/directivo/gamificacion?tab=canjes" class="role-tab-btn <?= $tabActivo === 'canjes' ? 'active' : '' ?>" style="text-decoration: none;">
            Canjes y Auditoría (<?= (int)$pendientesCanje ?> pendientes)
        </a>
    </div>

    <?php if ($tabActivo === 'insignias'): ?>
        <div class="table-card">
            <div class="table-toolbar" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div>
                    <h4>Catálogo Configurable de Insignias y Recompensas</h4>
                    <small style="color: var(--text-muted);">Mostrando <?= count($insignias) ?> de <?= (int)$insigniasPag['total'] ?> resultado(s) · Catálogo maestro disponible: <?= count($trajesJs) ?> ítems y animaciones.</small>
                </div>
                <button type="button" class="btn-primary" style="padding: 8px 14px; font-size: 13px;" onclick="abrirModalInsigniaDir(null)">+ Nueva Insignia</button>
            </div>

            <form action="/directivo/gamificacion" method="GET" class="filter-panel" style="margin-bottom: 14px;">
                <input type="hidden" name="tab" value="insignias">
                <div class="search-wrapper">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" class="form-input search-input" name="q" value="<?= Security::e($filtroQ) ?>" placeholder="Buscar por nombre, regla o beneficio...">
                </div>
                <select class="form-input" name="estado" style="width: auto; min-width: 165px;" onchange="this.form.submit()">
                    <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Solo activas</option>
                    <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Solo inactivas</option>
                </select>
                <button type="submit" class="btn-secondary" style="padding: 9px 14px;">Filtrar</button>
                <?php if ($filtroQ !== '' || $filtroEstado !== 'todos'): ?>
                    <a href="/directivo/gamificacion?tab=insignias" class="btn-secondary" style="padding: 9px 14px; text-decoration: none;">Limpiar</a>
                <?php endif; ?>
            </form>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Insignia</th>
                            <th>Criterio y Beneficio</th>
                            <th>Recompensas del Águila</th>
                            <th>Meta / XP</th>
                            <th>Otorgadas</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($insignias)): ?>
                            <tr><td colspan="7" class="empty-box">No se encontraron insignias con ese criterio de búsqueda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($insignias as $ins): ?>
                                <?php
                                $act        = (int)$ins['activo'] === 1;
                                $trajesIdsJ = json_encode($ins['trajes_ids'] ?? []) ?: '[]';
                                $critLabel  = $criteriosLabels[$ins['tipo_criterio']] ?? $ins['tipo_criterio'];
                                ?>
                                <tr class="<?= $act ? '' : 'row-baja' ?>"
                                    data-id="<?= (int)$ins['id'] ?>"
                                    data-nombre="<?= Security::e($ins['nombre']) ?>"
                                    data-desc="<?= Security::e($ins['descripcion']) ?>"
                                    data-ben="<?= Security::e($ins['beneficio_texto']) ?>"
                                    data-regla="<?= Security::e($ins['regla_texto']) ?>"
                                    data-criterio="<?= Security::e($ins['tipo_criterio']) ?>"
                                    data-emblema="<?= Security::e($ins['emblema_css']) ?>"
                                    data-meta="<?= (int)$ins['valor_meta'] ?>"
                                    data-xp="<?= (int)$ins['xp_extra'] ?>"
                                    data-trajes="<?= Security::e($trajesIdsJ) ?>">
                                    <td>
                                        <div style="font-weight: 700;"><?= Security::e($ins['nombre']) ?></div>
                                        <small style="color: var(--text-muted);"><?= Security::e($ins['clave']) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--blue);"><?= Security::e($ins['beneficio_texto']) ?></div>
                                        <small style="display: block; color: var(--text-muted);"><?= Security::e($critLabel) ?></small>
                                        <small style="display: block; color: var(--text-muted);"><?= Security::e($ins['regla_texto']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (empty($ins['trajes_nombres'])): ?>
                                            <span style="font-size: 12px; color: var(--text-muted);">Sin prendas vinculadas</span>
                                        <?php else: ?>
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px; max-width: 260px;">
                                                <?php foreach (array_slice($ins['trajes_nombres'], 0, 3) as $tn): ?>
                                                    <span class="grade-pill" style="font-size: 11px;"><?= Security::e($tn) ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count($ins['trajes_nombres']) > 3): ?>
                                                    <span class="grade-pill" style="font-size: 11px;">+<?= count($ins['trajes_nombres']) - 3 ?> más</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><strong>Meta: <?= number_format((int)$ins['valor_meta']) ?></strong></div>
                                        <small style="color: var(--text-muted);">+<?= number_format((int)$ins['xp_extra']) ?> XP</small>
                                    </td>
                                    <td><?= (int)$ins['total_otorgadas'] ?> alumno(s)</td>
                                    <td><span class="status-pill <?= $act ? 'activo' : 'baja' ?>"><?= $act ? 'Activa' : 'Inactiva' ?></span></td>
                                    <td>
                                        <div class="table-actions">
                                            <button type="button" class="btn-table-action edit" onclick="abrirModalInsigniaDir(this)" title="Editar insignia y recompensas">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            </button>
                                            <form action="/directivo/gamificacion/insignias/estado" method="POST" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="insignia_id" value="<?= (int)$ins['id'] ?>">
                                                <button type="submit" class="btn-table-action <?= $act ? 'baja' : 'reactivar' ?>" title="<?= $act ? 'Desactivar insignia' : 'Reactivar insignia' ?>">
                                                    <?php if ($act): ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                    <?php else: ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($insigniasPag['total_pages'] > 1): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 4px 4px; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 12.5px; color: var(--text-muted);">
                        Página <?= (int)$insigniasPag['page'] ?> de <?= (int)$insigniasPag['total_pages'] ?> (<?= (int)$insigniasPag['total'] ?> registros)
                    </span>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <?php if ($insigniasPag['page'] > 1): ?>
                            <a href="<?= Security::e($buildPageUrl('insignias', $insigniasPag['page'] - 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Anterior</a>
                        <?php endif; ?>
                        <?php for ($p = 1; $p <= $insigniasPag['total_pages']; $p++): ?>
                            <a href="<?= Security::e($buildPageUrl('insignias', $p, $filtroQ, $filtroEstado)) ?>"
                               class="<?= $p === $insigniasPag['page'] ? 'btn-primary' : 'btn-secondary' ?>"
                               style="padding: 6px 11px; font-size: 12px; text-decoration: none;"><?= $p ?></a>
                        <?php endfor; ?>
                        <?php if ($insigniasPag['page'] < $insigniasPag['total_pages']): ?>
                            <a href="<?= Security::e($buildPageUrl('insignias', $insigniasPag['page'] + 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Siguiente</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tabActivo === 'eventos'): ?>
        <div class="table-card">
            <div class="table-toolbar" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div>
                    <h4>Eventos Especiales y Fechas Conmemorativas</h4>
                    <small style="color: var(--text-muted);">Configura festividades, semanas culturales o ferias del plantel con recompensas propias elegidas del catálogo maestro.</small>
                </div>
                <button type="button" class="btn-primary" style="padding: 8px 14px; font-size: 13px;" onclick="abrirModalEventoDir(null)">+ Nuevo Evento Especial</button>
            </div>

            <form action="/directivo/gamificacion" method="GET" class="filter-panel" style="margin-bottom: 14px;">
                <input type="hidden" name="tab" value="eventos">
                <div class="search-wrapper">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" class="form-input search-input" name="q" value="<?= Security::e($filtroQ) ?>" placeholder="Buscar evento o insignia...">
                </div>
                <select class="form-input" name="estado" style="width: auto; min-width: 165px;" onchange="this.form.submit()">
                    <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Solo activos</option>
                    <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Solo inactivos</option>
                </select>
                <button type="submit" class="btn-secondary" style="padding: 9px 14px;">Filtrar</button>
            </form>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Evento Especial</th>
                            <th>Vigencia Anual</th>
                            <th>Insignia y Recompensas</th>
                            <th>Meta / XP</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($eventos)): ?>
                            <tr><td colspan="6" class="empty-box">No hay eventos especiales que coincidan con el filtro.</td></tr>
                        <?php else: ?>
                            <?php foreach ($eventos as $ev): ?>
                                <?php
                                $actEv      = (int)$ev['activo'] === 1;
                                $trajesIdsE = json_encode($ev['trajes_ids'] ?? []) ?: '[]';
                                $rangoTxt   = sprintf(
                                    '%02d %s — %02d %s',
                                    (int)$ev['dia_inicio'],
                                    $mesesNombres[(int)$ev['mes_inicio']] ?? $ev['mes_inicio'],
                                    (int)$ev['dia_fin'],
                                    $mesesNombres[(int)$ev['mes_fin']] ?? $ev['mes_fin']
                                );
                                ?>
                                <tr class="<?= $actEv ? '' : 'row-baja' ?>"
                                    data-id="<?= (int)$ev['id'] ?>"
                                    data-nombre="<?= Security::e($ev['nombre']) ?>"
                                    data-desc="<?= Security::e($ev['descripcion']) ?>"
                                    data-mi="<?= (int)$ev['mes_inicio'] ?>"
                                    data-di="<?= (int)$ev['dia_inicio'] ?>"
                                    data-mf="<?= (int)$ev['mes_fin'] ?>"
                                    data-df="<?= (int)$ev['dia_fin'] ?>"
                                    data-ctipo="<?= Security::e($ev['criterio_tipo']) ?>"
                                    data-meta="<?= (int)$ev['criterio_meta'] ?>"
                                    data-color="<?= Security::e($ev['color_hex']) ?>"
                                    data-activo="<?= $actEv ? '1' : '0' ?>"
                                    data-ins-nombre="<?= Security::e($ev['insignia_nombre'] ?? '') ?>"
                                    data-ins-ben="<?= Security::e($ev['insignia_beneficio'] ?? '') ?>"
                                    data-ins-xp="<?= (int)($ev['insignia_xp'] ?? 100) ?>"
                                    data-trajes="<?= Security::e($trajesIdsE) ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 28px; border-radius: 6px; background: <?= Security::e($ev['color_hex']) ?>; flex-shrink: 0;"></span>
                                            <div>
                                                <div style="font-weight: 700;"><?= Security::e($ev['nombre']) ?></div>
                                                <small style="color: var(--text-muted);"><?= Security::e($ev['descripcion']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="white-space: nowrap;"><strong><?= Security::e($rangoTxt) ?></strong></td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--blue);"><?= Security::e($ev['insignia_nombre'] ?? $ev['insignia_clave']) ?></div>
                                        <?php if (!empty($ev['trajes_nombres'])): ?>
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; max-width: 260px;">
                                                <?php foreach (array_slice($ev['trajes_nombres'], 0, 3) as $tn): ?>
                                                    <span class="grade-pill" style="font-size: 11px;"><?= Security::e($tn) ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count($ev['trajes_nombres']) > 3): ?>
                                                    <span class="grade-pill" style="font-size: 11px;">+<?= count($ev['trajes_nombres']) - 3 ?> más</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <small style="color: var(--text-muted);">Sin recompensas vinculadas</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><strong><?= (int)$ev['criterio_meta'] ?> día(s) / hito</strong></div>
                                        <small style="color: var(--text-muted);">+<?= (int)($ev['insignia_xp'] ?? 0) ?> XP</small>
                                    </td>
                                    <td><span class="status-pill <?= $actEv ? 'activo' : 'baja' ?>"><?= $actEv ? 'Activo' : 'Inactivo' ?></span></td>
                                    <td>
                                        <div class="table-actions">
                                            <button type="button" class="btn-table-action edit" onclick="abrirModalEventoDir(this)" title="Editar evento y recompensas">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            </button>
                                            <form action="/directivo/gamificacion/eventos/estado" method="POST" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                <input type="hidden" name="evento_id" value="<?= (int)$ev['id'] ?>">
                                                <button type="submit" class="btn-table-action <?= $actEv ? 'baja' : 'reactivar' ?>" title="<?= $actEv ? 'Desactivar evento' : 'Reactivar evento' ?>">
                                                    <?php if ($actEv): ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                    <?php else: ?>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($eventosPag['total_pages'] > 1): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 4px 4px; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 12.5px; color: var(--text-muted);">
                        Página <?= (int)$eventosPag['page'] ?> de <?= (int)$eventosPag['total_pages'] ?> (<?= (int)$eventosPag['total'] ?> eventos)
                    </span>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <?php if ($eventosPag['page'] > 1): ?>
                            <a href="<?= Security::e($buildPageUrl('eventos', $eventosPag['page'] - 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Anterior</a>
                        <?php endif; ?>
                        <?php for ($p = 1; $p <= $eventosPag['total_pages']; $p++): ?>
                            <a href="<?= Security::e($buildPageUrl('eventos', $p, $filtroQ, $filtroEstado)) ?>"
                               class="<?= $p === $eventosPag['page'] ? 'btn-primary' : 'btn-secondary' ?>"
                               style="padding: 6px 11px; font-size: 12px; text-decoration: none;"><?= $p ?></a>
                        <?php endfor; ?>
                        <?php if ($eventosPag['page'] < $eventosPag['total_pages']): ?>
                            <a href="<?= Security::e($buildPageUrl('eventos', $eventosPag['page'] + 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Siguiente</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tabActivo === 'niveles'): ?>
        <div class="form-card active" style="margin-bottom: 20px;">
            <div class="form-card-header">
                <h4>Agregar Nuevo Nivel de Experiencia</h4>
            </div>
            <div class="form-card-body">
                <form action="/directivo/gamificacion/niveles/crear" method="POST" style="display: grid; grid-template-columns: 120px 1.6fr 1fr auto; gap: 12px; align-items: end;">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <div class="form-group" style="margin: 0;">
                        <label for="newNivelNum">N° Nivel</label>
                        <input type="number" class="form-input" id="newNivelNum" name="numero_nivel" min="1" max="50" value="<?= $siguienteNumeroNivel ?>" required>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label for="newNivelTit">Título del Rango</label>
                        <input type="text" class="form-input" id="newNivelTit" name="titulo" placeholder="Ej. Águila Suprema" required>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label for="newNivelXp">XP Mínimo Requerido</label>
                        <input type="number" class="form-input" id="newNivelXp" name="xp_minimo" min="0" step="100" value="18000" required>
                    </div>
                    <button type="submit" class="btn-primary" style="padding: 10px 16px;">+ Agregar Nivel</button>
                </form>
            </div>
        </div>

        <div class="table-card">
            <div class="table-toolbar">
                <h4>Escala de Niveles de Experiencia (XP)</h4>
                <small style="color: var(--text-muted);">Al editar o activar/desactivar niveles, el rango de todos los estudiantes se recalcula automáticamente.</small>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px; padding: 8px 0;">
                <?php foreach ($niveles as $n): ?>
                    <?php $actNiv = (int)$n['activo'] === 1; ?>
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: end; padding: 14px; border-radius: 14px; background: var(--bg-body); border: 1px solid var(--border); opacity: <?= $actNiv ? '1' : '0.6' ?>;">
                        <form action="/directivo/gamificacion/niveles/editar" method="POST" style="display: grid; grid-template-columns: 130px 1.5fr 1fr auto; gap: 12px; align-items: end; margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                            <input type="hidden" name="nivel_id" value="<?= (int)$n['id'] ?>">

                            <div>
                                <span class="grade-pill">Nivel <?= (int)$n['numero_nivel'] ?></span>
                                <small style="display: block; color: var(--text-muted); margin-top: 4px;"><?= (int)($n['total_alumnos'] ?? 0) ?> alumno(s)</small>
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label>Título del Rango</label>
                                <input type="text" class="form-input" name="titulo" value="<?= Security::e($n['titulo']) ?>" required>
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label>XP Mínimo</label>
                                <input type="number" class="form-input" name="xp_minimo" min="0" step="50" value="<?= (int)$n['xp_minimo'] ?>" required>
                            </div>
                            <button type="submit" class="btn-primary" style="padding: 10px 14px;">Guardar</button>
                        </form>

                        <?php if ((int)$n['numero_nivel'] > 1): ?>
                            <form action="/directivo/gamificacion/niveles/estado" method="POST" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                <input type="hidden" name="nivel_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn-secondary" style="padding: 10px 12px; color: <?= $actNiv ? 'var(--danger)' : 'var(--success-text)' ?>;">
                                    <?= $actNiv ? 'Desactivar' : 'Reactivar' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php else: ?>
        <div class="table-card">
            <div class="table-toolbar">
                <div>
                    <h4>Auditoría de Canjes de Beneficios</h4>
                    <small style="color: var(--text-muted);">Los beneficios académicos se envían y aprueban directamente por el docente titular de la materia en su portal. Aquí puedes consultar el historial completo.</small>
                </div>
            </div>

            <form action="/directivo/gamificacion" method="GET" class="filter-panel" style="margin-bottom: 14px;">
                <input type="hidden" name="tab" value="canjes">
                <div class="search-wrapper">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" class="form-input search-input" name="q" value="<?= Security::e($filtroQ) ?>" placeholder="Buscar estudiante, materia, docente o beneficio...">
                </div>
                <select class="form-input" name="estado" style="width: auto; min-width: 165px;" onchange="this.form.submit()">
                    <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="solicitado" <?= $filtroEstado === 'solicitado' ? 'selected' : '' ?>>Pendientes</option>
                    <option value="aplicado" <?= $filtroEstado === 'aplicado' ? 'selected' : '' ?>>Aplicados</option>
                    <option value="rechazado" <?= $filtroEstado === 'rechazado' ? 'selected' : '' ?>>Rechazados</option>
                </select>
                <button type="submit" class="btn-secondary" style="padding: 9px 14px;">Filtrar</button>
            </form>

            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Insignia y Beneficio</th>
                            <th>Materia y Docente Evaluador</th>
                            <th>Estado</th>
                            <th>Actualizado</th>
                            <th>Resolución</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($canjes)): ?>
                            <tr><td colspan="6" class="empty-box">No hay solicitudes de canje registradas con ese filtro.</td></tr>
                        <?php else: ?>
                            <?php foreach ($canjes as $c): ?>
                                <?php
                                $est = (string)$c['estado'];
                                $pillClass = match ($est) {
                                    'aplicado'  => 'activo',
                                    'rechazado' => 'baja',
                                    default     => 'grado',
                                };
                                $estLabel = match ($est) {
                                    'aplicado'   => 'Aplicado',
                                    'rechazado'  => 'Rechazado',
                                    'solicitado' => 'Pendiente (Docente)',
                                    default      => 'Disponible',
                                };
                                $docMat = trim((string)($c['docente_materia_nombre'] ?? ''));
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;"><?= Security::e($c['alumno_nombre']) ?></div>
                                        <small style="color: var(--text-muted);"><?= Security::e($c['matricula'] . ' · Gpo ' . $c['grupo_codigo']) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--blue);"><?= Security::e($c['beneficio_texto']) ?></div>
                                        <small style="color: var(--text-muted);">Insignia: <?= Security::e($c['insignia_nombre']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($c['materia_nombre'])): ?>
                                            <div style="font-weight: 600;"><?= Security::e($c['materia_nombre'] . ' (Gpo ' . $c['materia_grupo'] . ')') ?></div>
                                            <?php if ($docMat !== ''): ?>
                                                <small style="color: var(--text-muted);">Docente: <?= Security::e($docMat) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">Aplicación general</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?= $pillClass ?>"><?= Security::e($estLabel) ?></span>
                                        <?php if (!empty(trim((string)$c['aprobado_por_nombre']))): ?>
                                            <small style="display: block; color: var(--text-muted); margin-top: 3px;">Resuelto por: <?= Security::e(trim($c['aprobado_por_nombre'])) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 12.5px; color: var(--text-muted);"><?= Security::e(substr((string)$c['actualizado_en'], 0, 16)) ?></td>
                                    <td>
                                        <?php if (empty($c['materia_nombre']) && ($est === 'solicitado' || $est === 'disponible')): ?>
                                            <div class="table-actions">
                                                <form action="/directivo/gamificacion/canjes/resolver" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                    <input type="hidden" name="estado" value="aplicado">
                                                    <button type="submit" class="btn-table-action reactivar" title="Aprobar solicitud general">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    </button>
                                                </form>
                                                <form action="/directivo/gamificacion/canjes/resolver" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                                    <input type="hidden" name="canje_id" value="<?= (int)$c['id'] ?>">
                                                    <input type="hidden" name="estado" value="rechazado">
                                                    <button type="submit" class="btn-table-action baja" title="Rechazar solicitud general">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--text-muted);">
                                                <?= ($est === 'solicitado') ? 'Atiende el docente' : 'Cerrada' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($canjesPag['total_pages'] > 1): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 4px 4px; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 12.5px; color: var(--text-muted);">
                        Página <?= (int)$canjesPag['page'] ?> de <?= (int)$canjesPag['total_pages'] ?> (<?= (int)$canjesPag['total'] ?> canjes)
                    </span>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <?php if ($canjesPag['page'] > 1): ?>
                            <a href="<?= Security::e($buildPageUrl('canjes', $canjesPag['page'] - 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Anterior</a>
                        <?php endif; ?>
                        <?php for ($p = 1; $p <= $canjesPag['total_pages']; $p++): ?>
                            <a href="<?= Security::e($buildPageUrl('canjes', $p, $filtroQ, $filtroEstado)) ?>"
                               class="<?= $p === $canjesPag['page'] ? 'btn-primary' : 'btn-secondary' ?>"
                               style="padding: 6px 11px; font-size: 12px; text-decoration: none;"><?= $p ?></a>
                        <?php endfor; ?>
                        <?php if ($canjesPag['page'] < $canjesPag['total_pages']): ?>
                            <a href="<?= Security::e($buildPageUrl('canjes', $canjesPag['page'] + 1, $filtroQ, $filtroEstado)) ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Siguiente</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL CREAR / EDITAR INSIGNIA -->
<div class="modal-overlay" id="insigniaModalDir">
    <form class="modal-card" style="max-width: 760px;" id="formInsigniaDir" action="/directivo/gamificacion/insignias/crear" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="insignia_id" id="insModalId" value="0">

        <div class="modal-header">
            <h4 id="insModalTitulo">Nueva Insignia</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalInsigniaDir()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="insNombre">Nombre de la Insignia *</label>
                    <input type="text" class="form-input" name="nombre" id="insNombre" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="insEmblema">Estilo de Emblema</label>
                    <select class="form-input" name="emblema_css" id="insEmblema">
                        <?php foreach ($emblemasOpciones as $ek => $el): ?>
                            <option value="<?= Security::e($ek) ?>"><?= Security::e($el) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="insDesc">Descripción *</label>
                <textarea class="form-input" name="descripcion" id="insDesc" rows="2" maxlength="255" required></textarea>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="insBen">Beneficio Académico / Recompensa *</label>
                    <input type="text" class="form-input" name="beneficio_texto" id="insBen" maxlength="120" placeholder="Ej. +0.5 pts en hito final o Exento de actividad" required>
                </div>
                <div class="form-group">
                    <label for="insCriterio">Tipo de Regla / Desbloqueo</label>
                    <select class="form-input" name="tipo_criterio" id="insCriterio">
                        <?php foreach ($criteriosLabels as $ck => $cl): ?>
                            <option value="<?= Security::e($ck) ?>"><?= Security::e($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="insRegla">Texto de Regla Visible para el Alumno *</label>
                <input type="text" class="form-input" name="regla_texto" id="insRegla" maxlength="255" required>
            </div>

            <div class="form-grid-2" style="margin-bottom: 14px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="insMeta">Valor Meta (numérico)</label>
                    <input type="number" class="form-input" name="valor_meta" id="insMeta" min="1" max="100000" value="1" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="insXp">XP Extra al Desbloquear</label>
                    <input type="number" class="form-input" name="xp_extra" id="insXp" min="0" max="5000" step="10" value="100" required>
                </div>
            </div>

            <div style="border-top: 1px dashed var(--border); padding-top: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 8px;">
                    <label style="margin: 0; font-weight: 700; color: var(--blue);">
                        Opciones de Recompensa del Águila (el alumno elegirá 1 al desbloquear)
                    </label>
                    <span class="grade-pill" id="insCountTrajes">0 seleccionadas</span>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 8px;">
                    <input type="text" class="form-input" id="insBuscarTraje" placeholder="Buscar prenda, escenario o animación..." style="flex: 1; min-width: 180px; padding: 7px 10px; font-size: 12.5px;" oninput="filtrarPickerTrajes('ins')">
                    <select class="form-input" id="insFiltroRanura" style="width: auto; padding: 7px 10px; font-size: 12.5px;" onchange="filtrarPickerTrajes('ins')">
                        <option value="todas">Todas las ranuras</option>
                        <?php foreach ($ranurasLabels as $rk => $rl): ?>
                            <option value="<?= Security::e($rk) ?>"><?= Security::e($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="insTrajesGrid" style="max-height: 210px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 6px; padding: 10px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border);"></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalInsigniaDir()">Cancelar</button>
            <button type="submit" class="btn-primary" id="insModalSubmit">Guardar Insignia</button>
        </div>
    </form>
</div>

<!-- MODAL CREAR / EDITAR EVENTO ESPECIAL -->
<div class="modal-overlay" id="eventoModalDir">
    <form class="modal-card" style="max-width: 760px;" id="formEventoDir" action="/directivo/gamificacion/eventos/crear" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="evento_id" id="evModalId" value="0">

        <div class="modal-header">
            <h4 id="evModalTitulo">Nuevo Evento Especial</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEventoDir()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="evNombre">Nombre del Evento *</label>
                    <input type="text" class="form-input" name="nombre" id="evNombre" maxlength="120" placeholder="Ej. Semana Cultural y Feria de Ciencias" required>
                </div>
                <div class="form-group">
                    <label for="evColor">Color Distintivo</label>
                    <input type="color" class="form-input" name="color_hex" id="evColor" value="#0284C7" style="height: 42px; padding: 4px;">
                </div>
            </div>

            <div class="form-group">
                <label for="evDesc">Descripción del Evento *</label>
                <input type="text" class="form-input" name="descripcion" id="evDesc" maxlength="255" placeholder="Motivo del evento y recompensa especial para el Águila..." required>
            </div>

            <div class="form-grid-4" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="evMi">Mes Inicio</label>
                    <input type="number" class="form-input" name="mes_inicio" id="evMi" min="1" max="12" value="1" required>
                </div>
                <div class="form-group">
                    <label for="evDi">Día Inicio</label>
                    <input type="number" class="form-input" name="dia_inicio" id="evDi" min="1" max="31" value="1" required>
                </div>
                <div class="form-group">
                    <label for="evMf">Mes Fin</label>
                    <input type="number" class="form-input" name="mes_fin" id="evMf" min="1" max="12" value="1" required>
                </div>
                <div class="form-group">
                    <label for="evDf">Día Fin</label>
                    <input type="number" class="form-input" name="dia_fin" id="evDf" min="1" max="31" value="15" required>
                </div>
            </div>

            <div class="form-grid-3" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="evCriterioTipo">Condición de Cumplimiento</label>
                    <select class="form-input" name="criterio_tipo" id="evCriterioTipo">
                        <option value="evaluacion_o_actividad">Evaluación o días activos</option>
                        <option value="actividad_en_periodo">Solo días activos en plataforma</option>
                        <option value="evaluacion_en_periodo">Al menos 1 hito aprobado</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="evMeta">Meta (días activos)</label>
                    <input type="number" class="form-input" name="criterio_meta" id="evMeta" min="1" max="30" value="2" required>
                </div>
                <div class="form-group">
                    <label for="evXp">XP Extra de Insignia</label>
                    <input type="number" class="form-input" name="xp_extra" id="evXp" min="0" max="3000" step="10" value="120" required>
                </div>
            </div>

            <div id="evSoloAltaWrap" class="form-grid-2" style="margin-bottom: 10px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="evInsNombre">Nombre de la Insignia del Evento</label>
                    <input type="text" class="form-input" name="insignia_nombre" id="evInsNombre" maxlength="100" placeholder="Ej. Espíritu Científico">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="evBenTexto">Texto de Beneficio</label>
                    <input type="text" class="form-input" name="beneficio_texto" id="evBenTexto" maxlength="120" placeholder="Ej. Traje Especial + 120 XP">
                </div>
            </div>

            <label id="evActivoWrap" style="display: none; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 12px; cursor: pointer;">
                <input type="checkbox" name="activo" id="evActivo" value="1" checked>
                Evento habilitado en el calendario escolar
            </label>

            <div style="border-top: 1px dashed var(--border); padding-top: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 8px;">
                    <label style="margin: 0; font-weight: 700; color: var(--blue);">
                        Recompensas del Evento (elige 1 o más prendas, escenarios o animaciones del catálogo maestro)
                    </label>
                    <span class="grade-pill" id="evCountTrajes">0 seleccionadas</span>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 8px;">
                    <input type="text" class="form-input" id="evBuscarTraje" placeholder="Buscar prenda, escenario o animación..." style="flex: 1; min-width: 180px; padding: 7px 10px; font-size: 12.5px;" oninput="filtrarPickerTrajes('ev')">
                    <select class="form-input" id="evFiltroRanura" style="width: auto; padding: 7px 10px; font-size: 12.5px;" onchange="filtrarPickerTrajes('ev')">
                        <option value="todas">Todas las ranuras</option>
                        <?php foreach ($ranurasLabels as $rk => $rl): ?>
                            <option value="<?= Security::e($rk) ?>"><?= Security::e($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="evTrajesGrid" style="max-height: 210px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 6px; padding: 10px; border-radius: 12px; background: var(--bg-body); border: 1px solid var(--border);"></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEventoDir()">Cancelar</button>
            <button type="submit" class="btn-primary" id="evModalSubmit">Guardar Evento</button>
        </div>
    </form>
</div>

<script>
    const CATALOGO_TRAJES_MAESTRO = <?= json_encode($trajesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const RANURAS_NOMBRES = <?= json_encode($ranurasLabels, JSON_UNESCAPED_UNICODE) ?>;

    function renderizarPickerTrajes(prefijo, seleccionados) {
        const grid  = document.getElementById(prefijo + 'TrajesGrid');
        const selSet = new Set((seleccionados || []).map(Number));
        grid.innerHTML = '';

        CATALOGO_TRAJES_MAESTRO.forEach((t) => {
            const lbl = document.createElement('label');
            lbl.className = 'traje-picker-item';
            lbl.dataset.ranura = t.ranura;
            lbl.dataset.texto  = (t.nombre + ' ' + t.ranura + ' ' + t.rareza).toLowerCase();
            lbl.style.cssText  = 'display: flex; align-items: center; gap: 8px; padding: 7px 9px; border-radius: 10px; background: var(--bg-panel); border: 1px solid var(--border); cursor: pointer; font-size: 12px;';

            const cb = document.createElement('input');
            cb.type    = 'checkbox';
            cb.name    = 'trajes_ids[]';
            cb.value   = String(t.id);
            cb.checked = selSet.has(Number(t.id));
            cb.addEventListener('change', () => actualizarContadorTrajes(prefijo));

            const dot = document.createElement('span');
            dot.style.cssText = `width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, ${t.color_a}, ${t.color_b}); border: 1px solid rgba(0,0,0,0.15);`;

            const txtWrap = document.createElement('div');
            txtWrap.style.cssText = 'min-width: 0; flex: 1;';

            const nom = document.createElement('div');
            nom.style.cssText = 'font-weight: 600; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;';
            nom.textContent = t.nombre;

            const sub = document.createElement('small');
            sub.style.cssText = 'color: var(--text-muted); font-size: 10.5px;';
            sub.textContent = `${RANURAS_NOMBRES[t.ranura] || t.ranura} · ${t.rareza}`;

            txtWrap.appendChild(nom);
            txtWrap.appendChild(sub);
            lbl.appendChild(cb);
            lbl.appendChild(dot);
            lbl.appendChild(txtWrap);
            grid.appendChild(lbl);
        });

        document.getElementById(prefijo + 'BuscarTraje').value = '';
        document.getElementById(prefijo + 'FiltroRanura').value = 'todas';
        actualizarContadorTrajes(prefijo);
    }

    function filtrarPickerTrajes(prefijo) {
        const q   = (document.getElementById(prefijo + 'BuscarTraje').value || '').toLowerCase().trim();
        const ran = document.getElementById(prefijo + 'FiltroRanura').value;

        document.querySelectorAll(`#${prefijo}TrajesGrid .traje-picker-item`).forEach((el) => {
            const okRan = ran === 'todas' || el.dataset.ranura === ran;
            const okTxt = !q || (el.dataset.texto || '').includes(q);
            el.style.display = (okRan && okTxt) ? 'flex' : 'none';
        });
    }

    function actualizarContadorTrajes(prefijo) {
        const total = document.querySelectorAll(`#${prefijo}TrajesGrid input[type="checkbox"]:checked`).length;
        const badge = document.getElementById(prefijo + 'CountTrajes');
        if (badge) badge.textContent = `${total} seleccionada(s)`;
    }

    function abrirModalInsigniaDir(btn) {
        const form = document.getElementById('formInsigniaDir');
        if (btn === null) {
            form.action = '/directivo/gamificacion/insignias/crear';
            document.getElementById('insModalTitulo').textContent = 'Crear Nueva Insignia';
            document.getElementById('insModalSubmit').textContent = 'Crear Insignia';
            document.getElementById('insModalId').value           = '0';
            document.getElementById('insNombre').value            = '';
            document.getElementById('insDesc').value              = '';
            document.getElementById('insBen').value               = '';
            document.getElementById('insRegla').value             = '';
            document.getElementById('insCriterio').value          = 'manual';
            document.getElementById('insEmblema').value           = 'emblem-crown';
            document.getElementById('insMeta').value              = '1';
            document.getElementById('insXp').value                = '100';
            renderizarPickerTrajes('ins', []);
        } else {
            const tr = btn.closest('tr');
            form.action = '/directivo/gamificacion/insignias/editar';
            document.getElementById('insModalTitulo').textContent = 'Editar Insignia y Recompensas';
            document.getElementById('insModalSubmit').textContent = 'Guardar Cambios';
            document.getElementById('insModalId').value           = tr.getAttribute('data-id') || '0';
            document.getElementById('insNombre').value            = tr.getAttribute('data-nombre') || '';
            document.getElementById('insDesc').value              = tr.getAttribute('data-desc') || '';
            document.getElementById('insBen').value               = tr.getAttribute('data-ben') || '';
            document.getElementById('insRegla').value             = tr.getAttribute('data-regla') || '';
            document.getElementById('insCriterio').value          = tr.getAttribute('data-criterio') || 'manual';
            document.getElementById('insEmblema').value           = tr.getAttribute('data-emblema') || 'emblem-bronze';
            document.getElementById('insMeta').value              = tr.getAttribute('data-meta') || '1';
            document.getElementById('insXp').value                = tr.getAttribute('data-xp') || '0';
            let sel = [];
            try { sel = JSON.parse(tr.getAttribute('data-trajes') || '[]'); } catch {}
            renderizarPickerTrajes('ins', sel);
        }
        document.getElementById('insigniaModalDir').classList.add('active');
    }

    function cerrarModalInsigniaDir() {
        document.getElementById('insigniaModalDir').classList.remove('active');
    }

    function abrirModalEventoDir(btn) {
        const form = document.getElementById('formEventoDir');
        if (btn === null) {
            form.action = '/directivo/gamificacion/eventos/crear';
            document.getElementById('evModalTitulo').textContent = 'Nuevo Evento Especial';
            document.getElementById('evModalSubmit').textContent = 'Crear Evento';
            document.getElementById('evModalId').value           = '0';
            document.getElementById('evNombre').value            = '';
            document.getElementById('evDesc').value              = '';
            document.getElementById('evMi').value                = '1';
            document.getElementById('evDi').value                = '1';
            document.getElementById('evMf').value                = '1';
            document.getElementById('evDf').value                = '15';
            document.getElementById('evCriterioTipo').value      = 'evaluacion_o_actividad';
            document.getElementById('evMeta').value              = '2';
            document.getElementById('evXp').value                = '120';
            document.getElementById('evColor').value             = '#0284C7';
            document.getElementById('evInsNombre').value         = '';
            document.getElementById('evBenTexto').value          = '';
            document.getElementById('evSoloAltaWrap').style.display = 'grid';
            document.getElementById('evActivoWrap').style.display   = 'none';
            renderizarPickerTrajes('ev', []);
        } else {
            const tr = btn.closest('tr');
            form.action = '/directivo/gamificacion/eventos/editar';
            document.getElementById('evModalTitulo').textContent = 'Editar Evento Especial';
            document.getElementById('evModalSubmit').textContent = 'Guardar Cambios';
            document.getElementById('evModalId').value           = tr.getAttribute('data-id') || '0';
            document.getElementById('evNombre').value            = tr.getAttribute('data-nombre') || '';
            document.getElementById('evDesc').value              = tr.getAttribute('data-desc') || '';
            document.getElementById('evMi').value                = tr.getAttribute('data-mi') || '1';
            document.getElementById('evDi').value                = tr.getAttribute('data-di') || '1';
            document.getElementById('evMf').value                = tr.getAttribute('data-mf') || '1';
            document.getElementById('evDf').value                = tr.getAttribute('data-df') || '15';
            document.getElementById('evCriterioTipo').value      = tr.getAttribute('data-ctipo') || 'evaluacion_o_actividad';
            document.getElementById('evMeta').value              = tr.getAttribute('data-meta') || '1';
            document.getElementById('evXp').value                = tr.getAttribute('data-ins-xp') || '100';
            document.getElementById('evColor').value             = tr.getAttribute('data-color') || '#0284C7';
            document.getElementById('evActivo').checked          = tr.getAttribute('data-activo') === '1';
            document.getElementById('evSoloAltaWrap').style.display = 'none';
            document.getElementById('evActivoWrap').style.display   = 'inline-flex';
            let sel = [];
            try { sel = JSON.parse(tr.getAttribute('data-trajes') || '[]'); } catch {}
            renderizarPickerTrajes('ev', sel);
        }
        document.getElementById('eventoModalDir').classList.add('active');
    }

    function cerrarModalEventoDir() {
        document.getElementById('eventoModalDir').classList.remove('active');
    }
</script>