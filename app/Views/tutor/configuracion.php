<?php
declare(strict_types=1);

use App\Core\Security;

$nombre    = $perfil['nombre'] ?? '';
$apellidos = $perfil['apellidos'] ?? '';
$limpio    = preg_replace('/^(Sr\.|Sra\.|Familia)\s*/i', '', trim($nombre . ' ' . $apellidos)) ?? $nombre;
$partes    = preg_split('/\s+/', trim($limpio)) ?: ['FA'];
$iniciales = mb_strtoupper(mb_substr($partes[0] ?? 'F', 0, 1) . mb_substr($partes[1] ?? ($partes[0] ?? 'A'), 0, 1));
$fotoUrl   = $perfil['foto_url'] ?? null;
?>
<div class="content-pad" style="max-width: 920px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="settings-container">
        <div class="settings-tabs">
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'perfil' ? 'active' : '' ?>" onclick="openTutorTab('perfil', this)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Perfil Familiar
            </button>
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'seguridad' ? 'active' : '' ?>" onclick="openTutorTab('seguridad', this)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Seguridad
            </button>
        </div>

        <div class="settings-content">
            <div id="tab-perfil" class="settings-pane <?= $tabActivo === 'perfil' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Perfil de Padre de Familia / Tutor</h3>
                    <p>Mantén actualizados tus datos de contacto para recibir notificaciones del desempeño escolar.</p>
                </div>

                <form action="/tutor/configuracion/perfil" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="avatar-upload-area">
                        <div class="avatar-preview" id="tutorAvatarPreview">
                            <?php if (!empty($fotoUrl)): ?>
                                <img src="<?= Security::e($fotoUrl) ?>" alt="Foto de perfil">
                            <?php else: ?>
                                <?= Security::e($iniciales) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="foto_perfil" id="fileInputTutor" accept=".png,.jpg,.jpeg,.webp" style="display: none;" onchange="previewTutorAvatar(this)">
                            <button type="button" class="btn-action-outline" onclick="document.getElementById('fileInputTutor').click()">Subir nueva foto</button>
                            <p style="font-size: 11px; color: var(--text-muted); margin-top: 8px;">JPG, PNG o WEBP. Tamaño máximo de 2 MB.</p>
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label for="tutNombre">Nombre / Titular Familiar</label>
                            <input type="text" class="form-control" name="nombre" id="tutNombre" value="<?= Security::e($nombre) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="tutApellidos">Apellidos (Opcional)</label>
                            <input type="text" class="form-control" name="apellidos" id="tutApellidos" value="<?= Security::e($apellidos) ?>">
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label>Folio Familiar (Acceso)</label>
                            <input type="text" class="form-control" value="<?= Security::e($perfil['folio_familiar'] ?? '') ?>" readonly style="cursor: not-allowed; opacity: 0.7; font-weight: 600;">
                        </div>
                        <div class="form-group">
                            <label for="tutTelefono">Teléfono Celular</label>
                            <input type="text" class="form-control" name="telefono" id="tutTelefono" value="<?= Security::e($perfil['telefono'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tutCorreo">Correo Electrónico</label>
                        <input type="email" class="form-control" name="correo" id="tutCorreo" value="<?= Security::e($perfil['correo'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Estudiante(s) Vinculado(s) a tu Cuenta</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-body);">
                            <?php if (empty($hijos)): ?>
                                <span style="font-size: 13px; color: var(--text-muted);">Sin estudiantes vinculados.</span>
                            <?php else: ?>
                                <?php foreach ($hijos as $h): ?>
                                    <span class="badge autonomo">
                                        <?= Security::e($h['nombre_completo'] . ' (' . $h['matricula'] . ' · Gpo ' . $h['grupo_codigo'] . ')') ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn-save">Guardar Cambios</button>
                </form>
            </div>

            <div id="tab-seguridad" class="settings-pane <?= $tabActivo === 'seguridad' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Seguridad de la Cuenta</h3>
                    <p>Actualiza tu contraseña para mantener protegido el acceso a la información académica familiar.</p>
                </div>

                <form action="/tutor/configuracion/password" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="form-group">
                        <label for="pwdActual">Contraseña Actual</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_actual" id="pwdActual" placeholder="••••••••" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleTutorPwd('pwdActual')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdNueva">Nueva Contraseña (mínimo 6 caracteres)</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_nueva" id="pwdNueva" minlength="6" placeholder="Escribe tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleTutorPwd('pwdNueva')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdConfirma">Confirmar Nueva Contraseña</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_confirma" id="pwdConfirma" minlength="6" placeholder="Repite tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleTutorPwd('pwdConfirma')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-save">Actualizar Contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openTutorTab(tab, btn) {
        document.querySelectorAll('.settings-pane').forEach((p) => p.classList.remove('active'));
        document.querySelectorAll('.settings-tab-btn').forEach((b) => b.classList.remove('active'));
        document.getElementById('tab-' + tab).classList.add('active');
        btn.classList.add('active');
    }

    function toggleTutorPwd(id) {
        const el = document.getElementById(id);
        el.type = el.type === 'password' ? 'text' : 'password';
    }

    function previewTutorAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const box = document.getElementById('tutorAvatarPreview');
            box.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Vista previa';
            box.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }
</script>