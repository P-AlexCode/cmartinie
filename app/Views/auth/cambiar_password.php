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
    <title>Actualiza tu Contraseña - <?= Security::e($nombreColegio) ?></title>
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
                    <img class="login-logo-img" src="<?= Security::e($logoLogin) ?>" alt="Logotipo de <?= Security::e($nombreColegio) ?>">
                    <h1><?= Security::e($nombreColegio) ?></h1>
                </div>
            </div>

            <div class="header">
                <h2>Actualiza tu Contraseña</h2>
                <p>Hola <strong><?= Security::e($nombreUsuario) ?></strong>. Por seguridad, cambia tu contraseña temporal antes de continuar.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="auth-error" role="alert"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <form action="/cambiar-password-obligatorio" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="input-group">
                    <label for="pwdObligNueva">Nueva Contraseña (mínimo 6 caracteres)</label>
                    <input type="password" name="password_nueva" id="pwdObligNueva" minlength="6" placeholder="••••••••" required>
                </div>

                <div class="input-group">
                    <label for="pwdObligConf">Confirmar Nueva Contraseña</label>
                    <input type="password" name="password_confirma" id="pwdObligConf" minlength="6" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn-submit">Guardar y Entrar a la Plataforma</button>
            </form>

            <form action="/logout" method="POST" style="margin-top: 18px; text-align: center;">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <button type="submit" class="forgot-link" style="background: none; border: none; cursor: pointer; font-size: 13.5px;">
                    Cerrar sesión
                </button>
            </form>
        </div>

        <div class="image-section" style="--login-bg: url('<?= Security::e($bgLogin) ?>');">
            <div class="decorative-overlay"></div>
        </div>
    </div>
</body>
</html>