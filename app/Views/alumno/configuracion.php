<?php
declare(strict_types=1);

use App\Core\Security;

$nombre    = $perfil['nombre'] ?? '';
$apellidos = $perfil['apellidos'] ?? '';
$iniciales = mb_strtoupper(mb_substr($nombre ?: 'A', 0, 1) . mb_substr($apellidos ?: 'L', 0, 1));
$fotoUrl   = $perfil['foto_url'] ?? null;
?>
<div class="content-pad" style="max-width: 900px;">

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><?= Security::e($flashExito) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><?= Security::e($flashError) ?></div>
    <?php endif; ?>

    <div class="settings-container">
        <div class="settings-tabs">
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'perfil' ? 'active' : '' ?>" onclick="openAlumnoTab('perfil', this)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Perfil
            </button>
            <button type="button" class="settings-tab-btn <?= $tabActivo === 'seguridad' ? 'active' : '' ?>" onclick="openAlumnoTab('seguridad', this)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Seguridad
            </button>
        </div>

        <div class="settings-content">
            <div id="tab-perfil" class="settings-pane <?= $tabActivo === 'perfil' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Perfil</h3>
                    <p>Esta información será visible para tus docentes y directivos en la plataforma.</p>
                </div>

                <form action="/alumno/configuracion/perfil" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="avatar-upload-area">
                        <div class="avatar-preview" id="settingsAvatarPreview">
                            <?php if (!empty($fotoUrl)): ?>
                                <img src="<?= Security::e($fotoUrl) ?>" alt="Foto de perfil">
                            <?php else: ?>
                                <?= Security::e($iniciales) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="foto_perfil" id="fileInputAlumno" accept=".png,.jpg,.jpeg,.webp" style="display: none;" onchange="previewAlumnoAvatar(this)">
                            <button type="button" class="btn-action-outline" onclick="document.getElementById('fileInputAlumno').click()">Subir nueva foto</button>
                            <p style="font-size: 11px; color: var(--text-muted); margin-top: 8px;">JPG, PNG o WEBP. Tamaño máximo de 2 MB.</p>
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label for="inputAlumnoNombre">Nombre(s)</label>
                            <input type="text" class="form-control" name="nombre" id="inputAlumnoNombre" value="<?= Security::e($nombre) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="inputAlumnoApellidos">Apellidos</label>
                            <input type="text" class="form-control" name="apellidos" id="inputAlumnoApellidos" value="<?= Security::e($apellidos) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid-two">
                        <div class="form-group">
                            <label>Matrícula</label>
                            <input type="text" class="form-control" value="<?= Security::e($perfil['matricula'] ?? '') ?>" readonly style="cursor: not-allowed; opacity: 0.7; font-weight: 600;">
                        </div>
                        <div class="form-group">
                            <label>Carrera y Grupo</label>
                            <input type="text" class="form-control" value="<?= Security::e(($perfil['carrera_nombre'] ?? '') . ' · ' . ($perfil['semestre'] ?? '') . '° Sem - Gpo ' . ($perfil['grupo_codigo'] ?? '')) ?>" readonly style="cursor: not-allowed; opacity: 0.7;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAlumnoCorreo">Correo Electrónico</label>
                        <input type="email" class="form-control" name="correo" id="inputAlumnoCorreo" value="<?= Security::e($perfil['correo'] ?? '') ?>" required>
                    </div>

                    <div class="form-group" style="padding: 14px 16px; border-radius: 14px; background: var(--bg-body); border: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <label style="display: inline-flex; align-items: center; gap: 10px; margin: 0; cursor: pointer; font-weight: 600;">
                            <input type="checkbox" name="mostrar_insignias" value="1" <?= (int)($perfil['mostrar_insignias'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Mostrar mis insignias visibles en mi perfil estudiantil
                        </label>
                        <a href="/alumno/personaje" class="btn-action-outline" style="padding: 7px 12px; font-size: 12px;">
                            Configurar mi Águila &rarr;
                        </a>
                    </div>

                    <button type="submit" class="btn-save">Guardar Cambios</button>
                </form>
            </div>

            <div id="tab-seguridad" class="settings-pane <?= $tabActivo === 'seguridad' ? 'active' : '' ?>">
                <div class="pane-header">
                    <h3>Seguridad de la Cuenta</h3>
                    <p>Actualiza tu contraseña para mantener tu cuenta segura.</p>
                </div>

                <form action="/alumno/configuracion/password" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                    <div class="form-group">
                        <label for="pwdActual">Contraseña Actual</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_actual" id="pwdActual" placeholder="••••••••" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleAlumnoPwd('pwdActual')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdNueva">Nueva Contraseña (mínimo 6 caracteres)</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_nueva" id="pwdNueva" minlength="6" placeholder="Escribe tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleAlumnoPwd('pwdNueva')" title="Mostrar/ocultar">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pwdConfirma">Confirmar Nueva Contraseña</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_confirma" id="pwdConfirma" minlength="6" placeholder="Repite tu nueva contraseña" required>
                            <button type="button" class="toggle-password-btn" onclick="toggleAlumnoPwd('pwdConfirma')" title="Mostrar/ocultar">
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
    function openAlumnoTab(tab, btn) {
        document.querySelectorAll('.settings-pane').forEach((p) => p.classList.remove('active'));
        document.querySelectorAll('.settings-tab-btn').forEach((b) => b.classList.remove('active'));
        document.getElementById('tab-' + tab).classList.add('active');
        btn.classList.add('active');
    }

    function toggleAlumnoPwd(id) {
        const el = document.getElementById(id);
        el.type = el.type === 'password' ? 'text' : 'password';
    }

    function previewAlumnoAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const box = document.getElementById('settingsAvatarPreview');
            box.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Vista previa';
            box.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }
</script>