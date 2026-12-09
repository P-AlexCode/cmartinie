<?php
declare(strict_types=1);

use App\Core\Security;

$fechaDefaultExp = date('Y-m-d', strtotime('+15 days'));
$hoy = date('Y-m-d');
?>
<div class="content-pad" style="max-width: 1360px;">
    <div class="page-header">
        <div>
            <h3>Comunicados y Avisos Institucionales</h3>
            <p>Publica avisos oficiales para toda la comunidad o segmentados por rol, semestre, grupo y materia.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status">
            <span><?= Security::e($flashExito) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert">
            <span><?= Security::e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <div class="form-card active">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                Redactar Nuevo Comunicado
            </h4>
            <span class="role-pill alumno">Difusión Automática a Notificaciones</span>
        </div>

        <div class="form-card-body">
            <form action="/directivo/comunicados/crear" method="POST" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="section-divider-title">1. Audiencia, Prioridad y Vigencia</div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="comAudiencia">Audiencia Destino <span class="req-star">*</span></label>
                        <select class="form-input" name="audiencia" id="comAudiencia" required>
                            <option value="Toda la Comunidad Escolar">Toda la Comunidad Escolar</option>
                            <option value="Solo Docentes">Solo Docentes</option>
                            <option value="Solo Alumnos">Solo Alumnos</option>
                            <option value="Solo Tutores / Padres">Solo Tutores / Padres</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comPrioridad">Nivel de Prioridad <span class="req-star">*</span></label>
                        <select class="form-input" name="prioridad" id="comPrioridad" required>
                            <option value="Normal" selected>Normal</option>
                            <option value="Alta">Alta (Urgente)</option>
                            <option value="Baja">Baja (Informativo)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comExpira">Visible hasta (Expiración) <span class="req-star">*</span></label>
                        <input type="date" class="form-input" name="fecha_expiracion" id="comExpira" value="<?= Security::e($fechaDefaultExp) ?>" min="<?= Security::e($hoy) ?>" required>
                    </div>
                </div>

                <div class="section-divider-title">2. Segmentación Académica (Opcional)</div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="comSemestre">Filtrar por Semestre</label>
                        <select class="form-input" name="filtro_semestre" id="comSemestre">
                            <option value="0">Todos los semestres</option>
                            <option value="1">1° Semestre</option>
                            <option value="2">2° Semestre</option>
                            <option value="3">3° Semestre</option>
                            <option value="4">4° Semestre</option>
                            <option value="5">5° Semestre</option>
                            <option value="6">6° Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comGrupo">Filtrar por Grupo (3 dígitos)</label>
                        <input type="text" class="form-input" name="filtro_grupo" id="comGrupo" maxlength="3" inputmode="numeric" placeholder="Todos (Ej. 401)" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                    <div class="form-group">
                        <label for="comMateria">Filtrar por Materia / Clase</label>
                        <select class="form-input" name="filtro_materia_id" id="comMateria">
                            <option value="0">Todas las materias</option>
                            <?php foreach ($materias as $m): ?>
                                <option value="<?= (int)$m['id'] ?>">
                                    <?= Security::e($m['nombre'] . ' - Gpo ' . $m['grupo_codigo'] . ' (' . $m['clave'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="section-divider-title">3. Contenido del Aviso y Archivo Adjunto</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="comTitulo">Título del Comunicado <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="titulo" id="comTitulo" maxlength="180" placeholder="Ej. Cierre del Segundo Hito Transversal ABP" required>
                    </div>
                    <div class="form-group">
                        <label for="comAdjunto">Archivo Adjunto (Opcional: PDF, JPG, PNG, DOCX - Máx. 5 MB)</label>
                        <input type="file" class="form-input" name="archivo_adjunto" id="comAdjunto" accept=".pdf,.png,.jpg,.jpeg,.docx">
                    </div>
                </div>

                <div class="form-group">
                    <label for="comMensaje">Mensaje Oficial <span class="req-star">*</span></label>
                    <textarea class="form-textarea" name="mensaje" id="comMensaje" placeholder="Redacta las indicaciones, fechas y detalles para los destinatarios..." required></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 22px;">
                    <button type="reset" class="btn-secondary">Limpiar campos</button>
                    <button type="submit" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        Publicar Comunicado
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <h4>Comunicados Publicados y Tasa de Lectura</h4>
        </div>

        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchComTable" placeholder="Buscar por título, mensaje o autor...">
            </div>

            <select class="form-input" id="filterAudTable" style="width: auto; min-width: 190px;">
                <option value="todos">Todas las audiencias</option>
                <option value="Toda la Comunidad Escolar">Toda la Comunidad Escolar</option>
                <option value="Solo Docentes">Solo Docentes</option>
                <option value="Solo Alumnos">Solo Alumnos</option>
                <option value="Solo Tutores / Padres">Solo Tutores / Padres</option>
            </select>

            <select class="form-input" id="filterPrioTable" style="width: auto; min-width: 150px;">
                <option value="todos">Todas las prioridades</option>
                <option value="Alta">Alta</option>
                <option value="Normal">Normal</option>
                <option value="Baja">Baja</option>
            </select>

            <div class="export-group">
                <a href="/directivo/comunicados/exportar" class="btn-export excel" title="Descargar reporte en Excel (CSV)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
               <a href="/directivo/comunicados/exportar-pdf" target="_blank" class="btn-export pdf" title="Descargar reporte en PDF">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    PDF
                </a>
            </div>
        </div>

        <form action="/directivo/comunicados/baja-masiva" method="POST" id="bulkComForm" onsubmit="return confirmarBajaMasivaCom()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <div id="bulkComHidden"></div>

            <div class="bulk-actions-bar" id="bulkActionsBar">
                <p>Has seleccionado <span id="selectedCountText">0</span> comunicado(s)</p>
                <button type="submit" class="btn-bulk-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    Archivar seleccionados
                </button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table class="classes-table" id="tablaComunicados">
                <thead>
                    <tr>
                        <th class="checkbox-cell">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)">
                        </th>
                        <th>Comunicado</th>
                        <th>Audiencia y Segmento</th>
                        <th>Prioridad</th>
                        <th>Vigencia</th>
                        <th>Lectura</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comunicados)): ?>
                        <tr>
                            <td colspan="8" class="empty-box">Aún no se han publicado comunicados institucionales.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($comunicados as $c): ?>
                            <?php
                            $activo    = (int)$c['activo'] === 1;
                            $expirado  = $c['fecha_expiracion'] < $hoy;
                            $prioClase = strtolower($c['prioridad']);

                            $segmentos = [];
                            if ($c['filtro_semestre'] !== null) {
                                $segmentos[] = (int)$c['filtro_semestre'] . '° Semestre';
                            }
                            if (!empty($c['filtro_grupo'])) {
                                $segmentos[] = 'Grupo ' . $c['filtro_grupo'];
                            }
                            if (!empty($c['materia_nombre'])) {
                                $segmentos[] = $c['materia_nombre'] . ' (' . $c['materia_grupo'] . ')';
                            }
                            $segmentoTexto = !empty($segmentos) ? implode(' · ', $segmentos) : 'General (sin filtros)';

                            $resumenMsg = mb_strlen($c['mensaje']) > 85
                                ? mb_substr($c['mensaje'], 0, 85) . '...'
                                : $c['mensaje'];
                            ?>
                            <tr class="<?= $activo ? '' : 'row-baja' ?>"
                                data-id="<?= (int)$c['id'] ?>"
                                data-audiencia="<?= Security::e($c['audiencia']) ?>"
                                data-prioridad="<?= Security::e($c['prioridad']) ?>"
                                data-semestre="<?= (int)($c['filtro_semestre'] ?? 0) ?>"
                                data-grupo="<?= Security::e($c['filtro_grupo'] ?? '') ?>"
                                data-materia-id="<?= (int)($c['filtro_materia_id'] ?? 0) ?>"
                                data-titulo="<?= Security::e($c['titulo']) ?>"
                                data-mensaje="<?= Security::e($c['mensaje']) ?>"
                                data-expira="<?= Security::e($c['fecha_expiracion']) ?>"
                                data-creado="<?= Security::e(substr($c['creado_en'], 0, 16)) ?>"
                                data-autor="<?= Security::e($c['autor_nombre']) ?>"
                                data-segmento="<?= Security::e($segmentoTexto) ?>"
                                data-lectura="<?= (int)$c['total_lecturas'] ?> / <?= (int)$c['total_destinatarios'] ?> (<?= (int)$c['porcentaje_lectura'] ?>%)"
                                data-adjunto="<?= Security::e($c['archivo_adjunto_url'] ?? '') ?>">
                                <td class="checkbox-cell">
                                    <input type="checkbox" class="row-checkbox" value="<?= (int)$c['id'] ?>" onchange="actualizarEstadoBulkBar()">
                                </td>
                                <td style="max-width: 310px;">
                                    <div style="font-weight: 700; color: var(--text-dark); margin-bottom: 3px;">
                                        <?= Security::e($c['titulo']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--text-muted); line-height: 1.4;">
                                        <?= Security::e($resumenMsg) ?>
                                    </div>
                                    <?php if (!empty($c['archivo_adjunto_url'])): ?>
                                        <a href="/directivo/comunicados/adjunto/<?= (int)$c['id'] ?>" class="attachment-badge">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                                            Adjunto disponible
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="audience-pill"><?= Security::e($c['audiencia']) ?></span>
                                    <span class="segment-meta"><?= Security::e($segmentoTexto) ?></span>
                                </td>
                                <td>
                                    <span class="priority-pill <?= Security::e($prioClase) ?>"><?= Security::e($c['prioridad']) ?></span>
                                </td>
                                <td>
                                    <div class="expiry-tag <?= $expirado ? 'vencido' : 'vigente' ?>">
                                        <?= Security::e($c['fecha_expiracion']) ?>
                                    </div>
                                    <span class="segment-meta"><?= $expirado ? 'Expirado' : 'Vigente' ?></span>
                                </td>
                                <td>
                                    <div class="read-meter">
                                        <div class="read-meter-top">
                                            <span><?= (int)$c['porcentaje_lectura'] ?>%</span>
                                            <span style="color: var(--text-muted); font-weight: 500;"><?= (int)$c['total_lecturas'] ?>/<?= (int)$c['total_destinatarios'] ?></span>
                                        </div>
                                        <div class="read-meter-track">
                                            <div class="read-meter-fill" style="width: <?= (int)$c['porcentaje_lectura'] ?>%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-pill <?= $activo ? 'activo' : 'baja' ?>"><?= $activo ? 'Activo' : 'Archivado' ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button type="button" class="btn-table-action view" onclick="abrirModalVerComunicado(this)" title="Ver Comunicado">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>
                                        <button type="button" class="btn-table-action edit" onclick="abrirModalEditarComunicado(this)" title="Editar Comunicado">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                        <form action="/directivo/comunicados/estado" method="POST" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="comunicado_id" value="<?= (int)$c['id'] ?>">
                                            <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Archivar Comunicado' : 'Reactivar Comunicado' ?>">
                                                <?php if ($activo): ?>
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
    </div>
</div>

<div class="modal-overlay" id="viewComModal">
    <div class="modal-card" style="max-width: 560px;">
        <div class="modal-header">
            <div>
                <h4 id="detComTitulo" style="color: var(--blue);">Título</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;" id="detComMeta">Autor y fecha</p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalVerComunicado()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: rgba(71, 85, 105, 0.04); padding: 14px; border-radius: 12px; border: 1px solid var(--border);">
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Audiencia</span>
                    <p id="detComAudiencia" style="font-size: 13px; font-weight: 600; margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Prioridad / Vigencia</span>
                    <p id="detComPrioExp" style="font-size: 13px; font-weight: 600; margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Segmento</span>
                    <p id="detComSegmento" style="font-size: 13px; font-weight: 600; margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Alcance de Lectura</span>
                    <p id="detComLectura" style="font-size: 13px; font-weight: 600; margin-top: 2px;"></p>
                </div>
            </div>

            <div class="notice-preview-box" id="detComMensaje"></div>

            <div id="detComImgWrap" style="display: none; margin-top: 12px; text-align: center; background: rgba(71, 85, 105, 0.04); border: 1px solid var(--border); border-radius: 12px; padding: 10px;">
                <a href="#" id="detComImgLink" target="_blank" rel="noopener" title="Abrir imagen en tamaño completo">
                    <img id="detComImg" src="" alt="Imagen adjunta del comunicado" style="max-width: 100%; max-height: 360px; border-radius: 8px; object-fit: contain; display: block; margin: 0 auto;">
                </a>
            </div>

            <div id="detComAdjuntoWrap" style="display: none; margin-top: 12px;">
                <a href="#" id="detComAdjuntoLink" class="btn-export excel">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Descargar Archivo Adjunto
                </a>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editComModal">
    <form class="modal-card" action="/directivo/comunicados/editar" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="comunicado_id" id="editComId">

        <div class="modal-header">
            <h4>Editar Comunicado Institucional</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEditarComunicado()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="editComTitulo">Título del Comunicado</label>
                <input type="text" class="form-input" name="titulo" id="editComTitulo" maxlength="180" required>
            </div>

            <div class="form-grid-3" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editComAudiencia">Audiencia</label>
                    <select class="form-input" name="audiencia" id="editComAudiencia" required>
                        <option value="Toda la Comunidad Escolar">Toda la Comunidad Escolar</option>
                        <option value="Solo Docentes">Solo Docentes</option>
                        <option value="Solo Alumnos">Solo Alumnos</option>
                        <option value="Solo Tutores / Padres">Solo Tutores / Padres</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editComPrioridad">Prioridad</label>
                    <select class="form-input" name="prioridad" id="editComPrioridad" required>
                        <option value="Alta">Alta</option>
                        <option value="Normal">Normal</option>
                        <option value="Baja">Baja</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editComExpira">Expiración</label>
                    <input type="date" class="form-input" name="fecha_expiracion" id="editComExpira" required>
                </div>
            </div>

            <div class="form-grid-3" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="editComSemestre">Semestre</label>
                    <select class="form-input" name="filtro_semestre" id="editComSemestre">
                        <option value="0">Todos</option>
                        <option value="1">1° Semestre</option>
                        <option value="2">2° Semestre</option>
                        <option value="3">3° Semestre</option>
                        <option value="4">4° Semestre</option>
                        <option value="5">5° Semestre</option>
                        <option value="6">6° Semestre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editComGrupo">Grupo (3 dígitos)</label>
                    <input type="text" class="form-input" name="filtro_grupo" id="editComGrupo" maxlength="3" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>
                <div class="form-group">
                    <label for="editComMateria">Materia</label>
                    <select class="form-input" name="filtro_materia_id" id="editComMateria">
                        <option value="0">Todas</option>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= (int)$m['id'] ?>">
                                <?= Security::e($m['nombre'] . ' - Gpo ' . $m['grupo_codigo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="editComMensaje">Mensaje Oficial</label>
                <textarea class="form-textarea" name="mensaje" id="editComMensaje" required></textarea>
            </div>

            <div class="form-group">
                <label for="editComAdjunto">Reemplazar Archivo Adjunto (Opcional)</label>
                <input type="file" class="form-input" name="archivo_adjunto" id="editComAdjunto" accept=".pdf,.png,.jpg,.jpeg,.docx">
                <label id="editQuitarAdjuntoWrap" style="display: none; align-items: center; gap: 8px; margin-top: 6px; font-size: 12px; color: var(--danger); cursor: pointer;">
                    <input type="checkbox" name="quitar_adjunto" id="editQuitarAdjunto" value="1">
                    Quitar archivo adjunto actual
                </label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditarComunicado()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    function abrirModalVerComunicado(btn) {
        const tr    = btn.closest('tr');
        const id    = tr.getAttribute('data-id');
        const adj   = tr.getAttribute('data-adjunto') || '';
        const esImg = /\.(png|jpe?g|webp|gif)$/i.test(adj);

        document.getElementById('detComTitulo').textContent    = tr.getAttribute('data-titulo') || '';
        document.getElementById('detComMeta').textContent      = `Publicado por ${tr.getAttribute('data-autor')} · ${tr.getAttribute('data-creado')}`;
        document.getElementById('detComAudiencia').textContent = tr.getAttribute('data-audiencia') || '';
        document.getElementById('detComPrioExp').textContent   = `${tr.getAttribute('data-prioridad')} · Expira: ${tr.getAttribute('data-expira')}`;
        document.getElementById('detComSegmento').textContent  = tr.getAttribute('data-segmento') || '';
        document.getElementById('detComLectura').textContent   = tr.getAttribute('data-lectura') || '';
        document.getElementById('detComMensaje').textContent   = tr.getAttribute('data-mensaje') || '';

        const adjWrap = document.getElementById('detComAdjuntoWrap');
        const adjLink = document.getElementById('detComAdjuntoLink');
        const imgWrap = document.getElementById('detComImgWrap');
        const imgEl   = document.getElementById('detComImg');
        const imgLink = document.getElementById('detComImgLink');

        if (adj !== '') {
            const urlBase   = '/directivo/comunicados/adjunto/' + encodeURIComponent(id);
            const urlInline = urlBase + '?inline=1';

            adjWrap.style.display = 'block';
            adjLink.href = urlBase;

            if (esImg) {
                imgEl.src = urlInline;
                imgLink.href = urlInline;
                imgWrap.style.display = 'block';
            } else {
                imgEl.src = '';
                imgWrap.style.display = 'none';
            }
        } else {
            adjWrap.style.display = 'none';
            imgEl.src = '';
            imgWrap.style.display = 'none';
        }

        document.getElementById('viewComModal').classList.add('active');
    }

    function cerrarModalVerComunicado() {
        document.getElementById('viewComModal').classList.remove('active');
    }

    function abrirModalEditarComunicado(btn) {
        const tr  = btn.closest('tr');
        const adj = tr.getAttribute('data-adjunto') || '';

        document.getElementById('editComId').value        = tr.getAttribute('data-id');
        document.getElementById('editComTitulo').value    = tr.getAttribute('data-titulo') || '';
        document.getElementById('editComAudiencia').value = tr.getAttribute('data-audiencia') || 'Toda la Comunidad Escolar';
        document.getElementById('editComPrioridad').value = tr.getAttribute('data-prioridad') || 'Normal';
        document.getElementById('editComExpira').value    = tr.getAttribute('data-expira') || '';
        document.getElementById('editComSemestre').value  = tr.getAttribute('data-semestre') || '0';
        document.getElementById('editComGrupo').value     = tr.getAttribute('data-grupo') || '';
        document.getElementById('editComMateria').value   = tr.getAttribute('data-materia-id') || '0';
        document.getElementById('editComMensaje').value   = tr.getAttribute('data-mensaje') || '';
        document.getElementById('editComAdjunto').value   = '';
        document.getElementById('editQuitarAdjunto').checked = false;
        document.getElementById('editQuitarAdjuntoWrap').style.display = adj !== '' ? 'inline-flex' : 'none';

        document.getElementById('editComModal').classList.add('active');
    }

    function cerrarModalEditarComunicado() {
        document.getElementById('editComModal').classList.remove('active');
    }

    function toggleSelectAll(source) {
        const visibleBoxes = document.querySelectorAll('#tablaComunicados tbody tr:not([style*="display: none"]) .row-checkbox');
        visibleBoxes.forEach((cb) => { cb.checked = source.checked; });
        actualizarEstadoBulkBar();
    }

    function actualizarEstadoBulkBar() {
        const selectedBoxes = document.querySelectorAll('#tablaComunicados tbody .row-checkbox:checked');
        const bulkBar = document.getElementById('bulkActionsBar');
        const hiddenContainer = document.getElementById('bulkComHidden');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'comunicado_ids[]';
            inp.value = cb.value;
            hiddenContainer.appendChild(inp);
        });

        if (selectedBoxes.length === 0) {
            document.getElementById('selectAllCheckbox').checked = false;
        }
    }

    function confirmarBajaMasivaCom() {
        const count = document.querySelectorAll('#tablaComunicados tbody .row-checkbox:checked').length;
        if (count === 0) return false;
        return confirm(`Se archivarán ${count} comunicado(s). ¿Deseas continuar?`);
    }

    const searchComInput = document.getElementById('searchComTable');
    const filterAud      = document.getElementById('filterAudTable');
    const filterPrio     = document.getElementById('filterPrioTable');

    function filtrarTablaComunicados() {
        const query = searchComInput.value.toLowerCase().trim();
        const aud   = filterAud.value;
        const prio  = filterPrio.value;
        const rows  = document.querySelectorAll('#tablaComunicados tbody tr');

        rows.forEach((row) => {
            if (!row.hasAttribute('data-audiencia')) return;
            const text    = row.textContent.toLowerCase();
            const rowAud  = row.getAttribute('data-audiencia');
            const rowPrio = row.getAttribute('data-prioridad');

            const okSearch = text.includes(query);
            const okAud    = aud === 'todos' || rowAud === aud;
            const okPrio   = prio === 'todos' || rowPrio === prio;

            row.style.display = (okSearch && okAud && okPrio) ? '' : 'none';
            if (row.style.display === 'none') {
                const cb = row.querySelector('.row-checkbox');
                if (cb) cb.checked = false;
            }
        });

        document.getElementById('selectAllCheckbox').checked = false;
        actualizarEstadoBulkBar();
    }

    searchComInput.addEventListener('input', filtrarTablaComunicados);
    filterAud.addEventListener('change', filtrarTablaComunicados);
    filterPrio.addEventListener('change', filtrarTablaComunicados);
</script>