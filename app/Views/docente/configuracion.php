<?php
declare(strict_types=1);

use App\Core\Security;

$titulos     = ['Dra.', 'Dr.', 'Mtra.', 'Mtro.', 'Ing.', 'Lic.'];
$nombre      = $perfil['nombre'] ?? '';
$apellidos   = $perfil['apellidos'] ?? '';
$iniciales   = mb_strtoupper(mb_substr($nombre ?: 'D', 0, 1) . mb_substr($apellidos ?: 'O', 0, 1));
$fotoUrl     = $perfil['foto_url'] ?? null;
?>
<div class="content-pad" style="max-width: 960px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="settings-container">
        <div class="settings-tabs">
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'perfil' ? 'active' : '' ?>" onclick="openConfigTab('perfil', this)">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Perfil Docente
            </button>
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'seguridad' ? 'active' : '' ?>" onclick="openConfigTab('seguridad', this)">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Seguridad
            </button>
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'notificaciones' ? 'active' : '' ?>" onclick="openConfigTab('notificaciones', this)">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                Notificaciones
            </button>
        </div>

        <div class="settings-content">
            <div id="pane-perfil" class="settings-pane <?= $tabActivo === 'perfil' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Perfil Docente</h3>
                    <p>Esta información aparece en las clases, proyectos ABP y retroalimentaciones visibles para alumnos y familias.</p>
                </div>

                <form action="/docente/configuracion/perfil" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="avatar-upload-area">
                        <div class="avatar-preview" id="docAvatarPreview">
                            <?php if (!empty($fotoUrl)): ?>
                                <img src="<?= Security::e($fotoUrl) ?>" alt="Foto de perfil">
                            <?php else: ?>
                                <?= Security::e($iniciales) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="foto_perfil" id="docFileInput" accept=".png,.jpg,.jpeg,.webp" style="display: none;" onchange="previewDocAvatar(this)">
                            <button type="button" class="btn-secondary" onclick="document.getElementById('docFileInput').click()">Subir nueva foto</button>
                            <p style="font-size: 11.5px; color: var(--text-muted); margin-top: 6px;">PNG, JPG o WEBP. Tamaño máximo 2 MB.</p>
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label for="docTitulo">Título Académico</label>
                            <select class="form-input" name="titulo_academico" id="docTitulo" required>
                                <?php foreach ($titulos as $t): ?>
                                    <option value="<?= Security::e($t) ?>" <?= ($perfil['titulo_academico'] ?? '') === $t ? 'selected' : '' ?>>
                                        <?= Security::e($t) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Clave de Empleado</label>
                            <input type="text" class="form-input" value="<?= Security::e($perfil['clave_empleado'] ?? '') ?>" readonly style="opacity: 0.7; cursor: not-allowed; font-weight: 600;">
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label for="docNombre">Nombre(s)</label>
                            <input type="text" class="form-input" name="nombre" id="docNombre" value="<?= Security::e($nombre) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="docApellidos">Apellidos</label>
                            <input type="text" class="form-input" name="apellidos" id="docApellidos" value="<?= Security::e($apellidos) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="docCorreo">Correo Electrónico</label>
                        <input type="email" class="form-input" name="correo" id="docCorreo" value="<?= Security::e($perfil['correo'] ?? '') ?>" required>
                    </div>

                    <div style="display: flex; justify-content: flex-end; margin-top: 12px;">
                        <button type="submit" class="btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>

            <div id="pane-seguridad" class="settings-pane <?= $tabActivo === 'seguridad' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Seguridad de la Cuenta</h3>
                    <p>Actualiza tu contraseña periódicamente para proteger tu acceso al portal docente.</p>
                </div>

                <form action="/docente/configuracion/password" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="form-group">
                        <label for="pwdActual">Contraseña Actual</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-input" name="password_actual" id="pwdActual" placeholder="••••••••" required>
                            <button type="button" class="toggle-password-btn" onclick="togglePwd('pwdActual')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdNueva">Nueva Contraseña (mínimo 6 caracteres)</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-input" name="password_nueva" id="pwdNueva" minlength="6" placeholder="Escribe tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="togglePwd('pwdNueva')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdConfirma">Confirmar Nueva Contraseña</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-input" name="password_confirma" id="pwdConfirma" minlength="6" placeholder="Repite tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="togglePwd('pwdConfirma')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; margin-top: 12px;">
                        <button type="submit" class="btn-primary">Actualizar Contraseña</button>
                    </div>
                </form>
            </div>

            <div id="pane-notificaciones" class="settings-pane <?= $tabActivo === 'notificaciones' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Preferencias de Notificación</h3>
                    <p>Elige qué alertas automáticas deseas recibir en tu bandeja docente.</p>
                </div>

                <form action="/docente/configuracion/notificaciones" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="pref-row">
                        <div class="pref-info">
                            <h4>Recordatorios de Cierre de Hitos</h4>
                            <p>Recibe avisos previos al vencimiento de fases ABP en tus grupos asignados.</p>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="notif_recordatorios" value="1" <?= (int)($perfil['notif_recordatorios'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div class="pref-row">
                        <div class="pref-info">
                            <h4>Alertas de Foco Rojo Estudiantil</h4>
                            <p>Notificar cuando un estudiante de tus clases acumule inactividad o requiera seguimiento.</p>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="notif_foco_rojo" value="1" <?= (int)($perfil['notif_foco_rojo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div class="pref-row">
                        <div class="pref-info">
                            <h4>Confirmaciones de Enterado de Tutores</h4>
                            <p>Recibir aviso cuando un padre de familia o tutor confirme de enterado una evaluación registrada.</p>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="notif_avisos_tutoria" value="1" <?= (int)($perfil['notif_avisos_tutoria'] ?? 0) === 1 ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div style="display: flex; justify-content: flex-end; margin-top: 18px;">
                        <button type="submit" class="btn-primary">Guardar Preferencias</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openConfigTab(tab, btn) {
        document.querySelectorAll('.settings-pane').forEach((p) => p.classList.remove('active'));
        document.querySelectorAll('.settings-tab-btn').forEach((b) => b.classList.remove('active'));
        document.getElementById('pane-' + tab).classList.add('active');
        btn.classList.add('active');
    }

    function togglePwd(id) {
        const el = document.getElementById(id);
        el.type = el.type === 'password' ? 'text' : 'password';
    }

    function previewDocAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const box = document.getElementById('docAvatarPreview');
            box.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Vista previa';
            box.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }
</script>