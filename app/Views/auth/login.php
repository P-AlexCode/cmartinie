<?php
declare(strict_types=1);

use App\Core\Security;
use App\Core\Theme;

$configColegio = Theme::obtenerConfig();
$nombreColegio = $configColegio['nombre_institucion'] ?? 'Colegio Martinie';
$logoLogin     = !empty($configColegio['logo_url']) ? $configColegio['logo_url'] : '/assets/img/Logo_martinie.png';
$bgLogin       = !empty($configColegio['login_bg_url']) ? $configColegio['login_bg_url'] : '/assets/img/back.png';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - <?= Security::e($nombreColegio) ?></title>
    <?= Theme::renderFavicon($configColegio) ?>
    <link rel="stylesheet" href="<?= Security::e(Theme::asset('/assets/css/login.css')) ?>">
    <?= Theme::renderCssVars($configColegio) ?>
</head>
<body>
    <script>if (localStorage.getItem('martinie_theme') === 'dark') document.body.classList.add('dark-mode');</script>

    <div class="split-layout">
        <div class="form-section">

            <div class="login-top-row">
                <div class="logo-container">
                    <img
                        class="login-logo-img"
                        src="<?= Security::e($logoLogin) ?>"
                        alt="Logotipo de <?= Security::e($nombreColegio) ?>"
                    >
                    <h1><?= Security::e($nombreColegio) ?></h1>
                </div>

                <button type="button" class="theme-toggle-login" id="loginThemeToggle" title="Cambiar tema">
                    <svg id="loginThemeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                </button>
            </div>

            <div class="header">
                <h2>Acceso al Sistema</h2>
                <p>Plataforma Integral de Seguimiento y Evaluación ABP</p>
            </div>

            <div class="role-selector" id="role-selector">
                <button type="button" class="role-btn <?= $rolActivo === 'alumno' ? 'active' : '' ?>" onclick="changeRole('alumno', this)">Alumno</button>
                <button type="button" class="role-btn <?= $rolActivo === 'docente' ? 'active' : '' ?>" onclick="changeRole('docente', this)">Docente</button>
                <button type="button" class="role-btn <?= $rolActivo === 'directivo' ? 'active' : '' ?>" onclick="changeRole('directivo', this)">Directivo</button>
                <button type="button" class="role-btn <?= $rolActivo === 'tutor' ? 'active' : '' ?>" onclick="changeRole('tutor', this)">Tutor</button>
            </div>

            <?php if (!empty($exito)): ?>
                <div class="auth-success" role="status"><?= Security::e($exito) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="auth-error" role="alert"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <div class="form-container" id="form-content">
                <form action="/login" method="POST" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="rol" id="input-rol" value="<?= Security::e($rolActivo) ?>">

                    <div class="input-group">
                        <label id="label-identificador" for="input-identificador">Matrícula Estudiantil</label>
                        <input
                            type="text"
                            name="identificador"
                            id="input-identificador"
                            value="<?= Security::e($identificadorPrevio) ?>"
                            placeholder="Ingrese su matrícula (Ej. 22750121)"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="input-password">Contraseña de Acceso</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                name="password"
                                id="input-password"
                                placeholder="••••••••"
                                required
                            >
                            <button type="button" class="toggle-password-btn" id="toggle-pwd-btn" onclick="togglePassword()" title="Mostrar contraseña">
                                <svg id="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="actions">
                        <label class="checkbox-container">
                            <input type="checkbox" name="recordar" value="1"> Recordar mis credenciales
                        </label>
                        <a href="#" class="forgot-link" id="forgot-link" onclick="manejarAyudaAcceso(event)">¿Problemas para acceder?</a>
                    </div>

                    <div class="help-notice" id="helpNoticeBox" style="display: none;">
                        <p id="helpNoticeText"></p>
                    </div>

                    <button type="submit" class="btn-submit">Ingresar a la Plataforma</button>
                </form>
            </div>
        </div>

        <div class="image-section" style="--login-bg: url('<?= Security::e($bgLogin) ?>');">
            <div class="decorative-overlay"></div>
        </div>
    </div>

    <script>
        let currentRole = <?= json_encode($rolActivo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function aplicarConfigRol(role, limpiarValor) {
            const label      = document.getElementById('label-identificador');
            const input      = document.getElementById('input-identificador');
            const forgotLink = document.getElementById('forgot-link');
            const helpBox    = document.getElementById('helpNoticeBox');

            document.getElementById('input-rol').value = role;
            helpBox.style.display = 'none';

            if (limpiarValor) {
                input.value = '';
            }

            switch (role) {
                case 'alumno':
                    label.innerText = 'Matrícula Estudiantil';
                    input.placeholder = 'Ej. 22750121';
                    input.type = 'text';
                    forgotLink.textContent = '¿Problemas para acceder?';
                    forgotLink.href = '#';
                    break;
                case 'docente':
                    label.innerText = 'Número o Clave de Empleado';
                    input.placeholder = 'Ej. 1042 o EMP-1042';
                    input.type = 'text';
                    forgotLink.textContent = '¿Problemas para acceder?';
                    forgotLink.href = '#';
                    break;
                case 'directivo':
                    label.innerText = 'Usuario o Correo Electrónico';
                    input.placeholder = 'Ej. direccion o direccion@gmail.com';
                    input.type = 'text';
                    forgotLink.textContent = 'Recuperar acceso (Directivo)';
                    forgotLink.href = '/recuperar-acceso';
                    break;
                case 'tutor':
                    label.innerText = 'Número de Folio Familiar o CURP';
                    input.placeholder = 'Ej. 8492, FAM-8492 o CURP del alumno';
                    input.type = 'text';
                    forgotLink.textContent = '¿Problemas para acceder?';
                    forgotLink.href = '#';
                    break;
            }
        }

        function manejarAyudaAcceso(e) {
            if (currentRole === 'directivo') {
                return true; 
            }
            e.preventDefault();
            const box  = document.getElementById('helpNoticeBox');
            const text = document.getElementById('helpNoticeText');
            text.textContent = 'Si olvidaste tu contraseña, acude a Coordinación Académica o Dirección para que te asignen una nueva contraseña temporal desde el panel de usuarios.';
            box.style.display = box.style.display === 'none' ? 'block' : 'none';
            return false;
        }

        function changeRole(role, btnElement) {
            currentRole = role;
            document.querySelectorAll('.role-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');

            const formContent = document.getElementById('form-content');
            formContent.classList.add('fade-out');

            setTimeout(() => {
                aplicarConfigRol(role, true);
                formContent.classList.remove('fade-out');
            }, 220);
        }

        function togglePassword() {
            const pwdInput = document.getElementById('input-password');
            const btn = document.getElementById('toggle-pwd-btn');
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                btn.title = 'Ocultar contraseña';
                btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
            } else {
                pwdInput.type = 'password';
                btn.title = 'Mostrar contraseña';
                btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
            }
        }

        function actualizarIconoTemaLogin() {
            const btn = document.getElementById('loginThemeToggle');
            if (!btn) return;
            const isDark = document.body.classList.contains('dark-mode');
            btn.title = isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
            btn.innerHTML = isDark
                ? `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>`
                : `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>`;
        }

        document.addEventListener('DOMContentLoaded', () => {
            aplicarConfigRol(currentRole, false);
            actualizarIconoTemaLogin();

            const themeBtn = document.getElementById('loginThemeToggle');
            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    document.body.classList.toggle('dark-mode');
                    const isDark = document.body.classList.contains('dark-mode');
                    localStorage.setItem('martinie_theme', isDark ? 'dark' : 'light');
                    actualizarIconoTemaLogin();
                });
            }
        });
    </script>
</body>
</html>