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
    <title>Nueva Contraseña - <?= Security::e($nombreColegio) ?></title>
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
                <h2>Restablecer Contraseña</h2>
                <?php if ($tokenValido): ?>
                    <p>Define una nueva contraseña para la cuenta de <strong><?= Security::e($nombreCuenta) ?></strong>.</p>
                <?php else: ?>
                    <p>El enlace de recuperación no es válido o ya expiró.</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($error)): ?>
                <div class="auth-error" role="alert"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <?php if ($tokenValido): ?>
                <form action="/restablecer-password" method="POST" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="token" value="<?= Security::e($token) ?>">

                    <div class="input-group">
                        <label for="pwdNueva">Nueva Contraseña (mínimo 8 caracteres)</label>
                        <input type="password" name="password_nueva" id="pwdNueva" minlength="8" placeholder="••••••••" required>
                    </div>

                    <div class="input-group">
                        <label for="pwdConfirma">Confirmar Nueva Contraseña</label>
                        <input type="password" name="password_confirma" id="pwdConfirma" minlength="8" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn-submit">Guardar nueva contraseña</button>
                </form>
            <?php else: ?>
                <a href="/recuperar-acceso" class="btn-submit" style="display: block; text-align: center; text-decoration: none;">
                    Solicitar nuevo enlace
                </a>
            <?php endif; ?>

            <div style="margin-top: 20px; text-align: center;">
                <a href="/login" class="forgot-link">&larr; Volver al inicio de sesión</a>
            </div>
        </div>

        <div class="image-section" style="--login-bg: url('<?= Security::e($bgLogin) ?>');">
            <div class="decorative-overlay"></div>
        </div>
    </div>
</body>
</html>