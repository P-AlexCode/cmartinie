<?php
declare(strict_types=1);

use App\Core\Security;

$nombreInst = $configColegio['nombre_institucion'] ?? 'Colegio Martinie';
$cctActual  = $configColegio['cct'] ?? '26PBH0123A';
$cicloIdAct = (int)($configColegio['ciclo_actual_id'] ?? 0);
$umbralDias = (int)($configColegio['umbral_inactividad_dias'] ?? 5);
$logoUrl    = $configColegio['logo_url'] ?? null;
$loginBgUrl = $configColegio['login_bg_url'] ?? null;
$loginBgSrc = !empty($loginBgUrl) ? $loginBgUrl : '/assets/img/back.png';
$colorPrim  = $configColegio['color_primario'] ?? '#0284C7';
$colorSec   = $configColegio['color_secundario'] ?? '#475569';
?>
<div class="content-pad" style="max-width: 1120px;">
    <div class="page-header">
        <div>
            <h3>Ajustes Institucionales y Respaldos</h3>
            <p>Configura la identidad oficial del plantel, los parámetros globales del sistema ABP y la seguridad de la base de datos.</p>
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

    <div class="config-card">
        <div class="config-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                Identidad Institucional y Parámetros Globales
            </h4>
            <span class="badge-status enabled">Solo Directivo</span>
        </div>

        <div class="config-card-body">
            <form action="/directivo/configuracion/guardar" method="POST" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="logo-upload-box">
                    <div class="logo-preview-frame" id="logoPreviewFrame">
                        <?php if (!empty($logoUrl)): ?>
                            <img src="<?= Security::e($logoUrl) ?>" alt="Logotipo Institucional" id="logoPreviewImg">
                        <?php else: ?>
                            <svg class="eagle-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: 48px; height: 48px;">
                                <path d="M50 10 L85 45 L95 25 L50 85 L5 25 L15 45 Z" fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round"/>
                                <path d="M50 35 L65 55 L50 75 L35 55 Z" fill="currentColor"/>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1; min-width: 240px;">
                        <label for="inputLogoColegio" style="display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px;">Logotipo Oficial del Plantel</label>
                        <input type="file" class="form-input" name="logo_colegio" id="inputLogoColegio" accept=".png,.jpg,.jpeg,.webp" onchange="previsualizarLogo(this)">
                        <span class="input-hint" style="display: block; margin-top: 6px;">Formatos recomendados: PNG transparente, JPG o WEBP (máximo 2 MB).</span>
                        <?php if (!empty($logoUrl)): ?>
                            <label style="display: inline-flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 12px; color: var(--text-muted); cursor: pointer;">
                                <input type="checkbox" name="restablecer_logo" value="1">
                                Restablecer logotipo vectorial predeterminado
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="logo-upload-box">
                    <div class="login-bg-preview" id="loginBgPreview" style="background-image: url('<?= Security::e($loginBgSrc) ?>');"></div>
                    <div style="flex: 1; min-width: 240px;">
                        <label for="inputLoginBg" style="display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px;">Imagen de Fondo del Inicio de Sesión (Login)</label>
                        <input type="file" class="form-input" name="login_bg" id="inputLoginBg" accept=".png,.jpg,.jpeg,.webp" onchange="previsualizarLoginBg(this)">
                        <span class="input-hint" style="display: block; margin-top: 6px;">Se muestra en el panel lateral de /login. Formatos: JPG, PNG o WEBP (máximo 4 MB).</span>
                        <?php if (!empty($loginBgUrl)): ?>
                            <label style="display: inline-flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 12px; color: var(--text-muted); cursor: pointer;">
                                <input type="checkbox" name="restablecer_login_bg" value="1">
                                Restablecer imagen de fondo predeterminada
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="section-divider-title">Paleta de Colores Institucionales (Plataforma y Login)</div>

                <div class="theme-presets">
                    <button type="button" class="preset-btn" onclick="aplicarPaleta('#0284C7', '#475569')">
                        <span class="preset-dots"><span class="preset-dot" style="background:#0284C7"></span><span class="preset-dot" style="background:#475569"></span></span>
                        Azul (Original)
                    </button>
                    <button type="button" class="preset-btn" onclick="aplicarPaleta('#1D4ED8', '#1E293B')">
                        <span class="preset-dots"><span class="preset-dot" style="background:#1D4ED8"></span><span class="preset-dot" style="background:#1E293B"></span></span>
                        Azul Marino
                    </button>
                    <button type="button" class="preset-btn" onclick="aplicarPaleta('#059669', '#1E3A34')">
                        <span class="preset-dots"><span class="preset-dot" style="background:#059669"></span><span class="preset-dot" style="background:#1E3A34"></span></span>
                        Esmeralda Académico
                    </button>
                    <button type="button" class="preset-btn" onclick="aplicarPaleta('#991B1B', '#3F2E2E')">
                        <span class="preset-dots"><span class="preset-dot" style="background:#991B1B"></span><span class="preset-dot" style="background:#3F2E2E"></span></span>
                        Guinda Institucional
                    </button>
                    <button type="button" class="preset-btn" onclick="aplicarPaleta('#6D28D9', '#312E81')">
                        <span class="preset-dots"><span class="preset-dot" style="background:#6D28D9"></span><span class="preset-dot" style="background:#312E81"></span></span>
                        Índigo Moderno
                    </button>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="cfgColorPrim">Color Primario (Botones, Enlaces y Acentos)</label>
                        <div class="color-picker-row">
                            <input type="color" class="color-swatch-input" id="pickerColorPrim" value="<?= Security::e($colorPrim) ?>" oninput="sincronizarColor('Prim', this.value)">
                            <input type="text" class="form-input" name="color_primario" id="cfgColorPrim" value="<?= Security::e($colorPrim) ?>" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" oninput="sincronizarHex('Prim', this.value)" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="cfgColorSec">Color Secundario (Menú Lateral y Encabezados)</label>
                        <div class="color-picker-row">
                            <input type="color" class="color-swatch-input" id="pickerColorSec" value="<?= Security::e($colorSec) ?>" oninput="sincronizarColor('Sec', this.value)">
                            <input type="text" class="form-input" name="color_secundario" id="cfgColorSec" value="<?= Security::e($colorSec) ?>" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" oninput="sincronizarHex('Sec', this.value)" required>
                        </div>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="cfgNombre">Nombre Oficial de la Institución <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre_institucion" id="cfgNombre" value="<?= Security::e($nombreInst) ?>" maxlength="150" required>
                    </div>
                    <div class="form-group">
                        <label for="cfgCct">Clave de Centro de Trabajo (CCT) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="cct" id="cfgCct" value="<?= Security::e($cctActual) ?>" maxlength="25" style="text-transform: uppercase;" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="cfgCiclo">Ciclo Escolar Activo en Plataforma</label>
                        <select class="form-input" name="ciclo_actual_id" id="cfgCiclo">
                            <option value="0">Sin ciclo seleccionado</option>
                            <?php foreach ($ciclos as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $cicloIdAct === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= Security::e($c['nombre'] . ' (' . $c['nombre_corto'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cfgUmbral">Umbral de Inactividad para Alertas (Días) <span class="req-star">*</span></label>
                        <input type="number" class="form-input" name="umbral_inactividad_dias" id="cfgUmbral" value="<?= $umbralDias ?>" min="1" max="60" required>
                        <span class="input-hint">Días sin actividad antes de emitir foco rojo de seguimiento.</span>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 10px;">
                    <button type="submit" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        Guardar Ajustes Institucionales
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="config-card">
        <div class="config-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                Respaldo y Restauración de Base de Datos
            </h4>
        </div>

        <div class="config-card-body">
            <div class="backup-grid">
                <div class="backup-box">
                    <div>
                        <h5>Generar Respaldo Completo (.sql)</h5>
                        <p>Crea una copia íntegra de todas las tablas y registros actuales en el servidor protegido y habilita su descarga inmediata.</p>
                    </div>
                    <form action="/directivo/configuracion/respaldo" method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                        <button type="submit" class="btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            Generar Respaldo Ahora
                        </button>
                    </form>
                </div>

                <div class="backup-box danger-box">
                    <div>
                        <h5>Restaurar Base de Datos</h5>
                        <p>Sobrescribe la información actual con un archivo <code>.sql</code> previamente respaldado. Requiere verificación con tu contraseña de Directivo.</p>
                    </div>
                    <div>
                        <button type="button" class="btn-bulk-danger" onclick="abrirModalRestaurar()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                            Restaurar desde Archivo SQL
                        </button>
                    </div>
                </div>
            </div>

            <div class="section-divider-title">Historial de Respaldos y Restauraciones</div>
            <div style="overflow-x: auto;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Tipo</th>
                            <th>Tamaño</th>
                            <th>Responsable</th>
                            <th>Fecha y Hora</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($respaldos)): ?>
                            <tr>
                                <td colspan="6" class="empty-box">Aún no se han generado respaldos desde esta interfaz.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($respaldos as $r): ?>
                                <?php $esRespaldo = $r['tipo'] === 'respaldo'; ?>
                                <tr>
                                    <td style="font-weight: 600;"><?= Security::e($r['nombre_archivo']) ?></td>
                                    <td>
                                        <span class="badge-status <?= $esRespaldo ? 'enabled' : 'closed' ?>">
                                            <?= $esRespaldo ? 'Respaldo' : 'Restauración' ?>
                                        </span>
                                    </td>
                                    <td><?= number_format(((int)$r['tamano_bytes']) / 1024, 1) ?> KB</td>
                                    <td><?= Security::e($r['usuario_nombre']) ?></td>
                                    <td><?= Security::e($r['creado_en']) ?></td>
                                    <td>
                                        <?php if ($esRespaldo): ?>
                                            <a href="/directivo/configuracion/respaldo/descargar/<?= (int)$r['id'] ?>" class="btn-export excel">
                                                Descargar .sql
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--text-muted);">Aplicado</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="restoreModal">
    <form class="modal-card" action="/directivo/configuracion/restaurar" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

        <div class="modal-header">
            <h4 style="color: var(--danger);">Confirmar Restauración de Base de Datos</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalRestaurar()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div class="alert-item critical" style="margin-bottom: 4px;">
                <div class="alert-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
                <div class="alert-content">
                    <h5>Operación de alto impacto</h5>
                    <p>Genera un respaldo actual antes de continuar. Los datos posteriores a la fecha del archivo seleccionado serán reemplazados.</p>
                </div>
            </div>

            <div class="form-group">
                <label for="restoreSqlFile">Archivo de Respaldo (.sql) <span class="req-star">*</span></label>
                <input type="file" class="form-input" name="archivo_sql" id="restoreSqlFile" accept=".sql" required>
            </div>

            <div class="form-group">
                <label for="restorePwd">Contraseña Actual de Directivo <span class="req-star">*</span></label>
                <input type="password" class="form-input" name="password_confirmacion" id="restorePwd" placeholder="Ingresa tu contraseña para autorizar" required>
            </div>

            <div class="confirmation-box">
                <input type="checkbox" name="confirmar_restauracion" value="1" id="checkConfirmoRestore" onchange="validarCheckboxRestore()">
                <label for="checkConfirmoRestore">
                    Confirmo que cuento con un respaldo previo y autorizo reemplazar la base de datos actual con el archivo seleccionado.
                </label>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalRestaurar()">Cancelar</button>
            <button type="submit" class="btn-bulk-danger" id="btnEjecutarRestore" disabled>Ejecutar Restauración</button>
        </div>
    </form>
</div>

<script>
    function previsualizarLogo(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const frame = document.getElementById('logoPreviewFrame');
            frame.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Vista previa de logotipo';
            frame.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }

    function abrirModalRestaurar() {
        document.getElementById('restorePwd').value = '';
        document.getElementById('checkConfirmoRestore').checked = false;
        validarCheckboxRestore();
        document.getElementById('restoreModal').classList.add('active');
    }

    function cerrarModalRestaurar() {
        document.getElementById('restoreModal').classList.remove('active');
    }

    function validarCheckboxRestore() {
        const cb  = document.getElementById('checkConfirmoRestore');
        const btn = document.getElementById('btnEjecutarRestore');
        if (cb && btn) {
            btn.disabled = !cb.checked;
        }
    }

    function previsualizarLoginBg(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('loginBgPreview').style.backgroundImage = `url('${e.target.result}')`;
        };
        reader.readAsDataURL(input.files[0]);
    }

    function aplicarVarTema(varName, val) {
        document.documentElement.style.setProperty(varName, val);
        document.body.style.setProperty(varName, val);
    }

    function sincronizarColor(tipo, hex) {
        const val = hex.toUpperCase();
        document.getElementById('cfgColor' + tipo).value = val;
        aplicarVarTema(tipo === 'Prim' ? '--blue' : '--accent', val);
    }

    function sincronizarHex(tipo, texto) {
        const val = texto.trim().toUpperCase();
        if (/^#[0-9A-F]{6}$/.test(val)) {
            document.getElementById('pickerColor' + tipo).value = val;
            aplicarVarTema(tipo === 'Prim' ? '--blue' : '--accent', val);
        }
    }

    function aplicarPaleta(primario, secundario) {
        document.getElementById('pickerColorPrim').value = primario;
        document.getElementById('cfgColorPrim').value    = primario;
        document.getElementById('pickerColorSec').value  = secundario;
        document.getElementById('cfgColorSec').value     = secundario;
        aplicarVarTema('--blue', primario);
        aplicarVarTema('--accent', secundario);
    }
</script>