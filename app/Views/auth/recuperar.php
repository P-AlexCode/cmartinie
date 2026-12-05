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
    <title>Recuperar Acceso - <?= Security::e($nombreColegio) ?></title>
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
                <h2>Recuperación de Acceso</h2>
                <p>Exclusivo para cuenta administrativa de Directivo. Te enviaremos un enlace temporal a tu correo registrado.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="auth-error" role="alert"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($exito)): ?>
                <div class="auth-success" role="status"><?= Security::e($exito) ?></div>
            <?php endif; ?>

            <form action="/recuperar-acceso" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="input-group">
                    <label for="recIdentificador">Usuario o Correo de Directivo</label>
                    <input type="text" name="identificador" id="recIdentificador" placeholder="Ej. direccion o direccion@gmail.com" required>
                </div>

                <button type="submit" class="btn-submit">Enviar enlace de recuperación</button>

                <div style="margin-top: 20px; text-align: center;">
                    <a href="/login" class="forgot-link">&larr; Volver al inicio de sesión</a>
                </div>
            </form>
        </div>

        <div class="image-section" style="--login-bg: url('<?= Security::e($bgLogin) ?>');">
            <div class="decorative-overlay"></div>
        </div>
    </div>
</body>
</html>