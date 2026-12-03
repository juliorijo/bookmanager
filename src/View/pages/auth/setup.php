<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;
?>
<section class="auth-card">
    <p class="eyebrow">Configuración inicial</p>
    <h1>Crear el primer administrador</h1>
    <p class="text-secondary">Este formulario solo está disponible mientras no exista una cuenta de administrador y esté configurado el secreto inicial.</p>
    <?php if (isset($message)): ?>
        <div class="alert alert-warning"><?= Html::escape($message) ?></div>
    <?php endif; ?>
    <form action="?action=setup" method="post">
        <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
        <div class="mb-3">
            <label class="form-label" for="setup_token">Secreto de configuración de un solo uso</label>
            <input class="form-control" id="setup_token" name="setup_token" type="password" required autocomplete="off">
        </div>
        <div class="mb-3">
            <label class="form-label" for="admin_id">Administrador</label>
            <input class="form-control" id="admin_id" name="admin_id" maxlength="100" required autocomplete="username">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Contraseña</label>
            <input class="form-control" id="password" name="password" type="password" minlength="12" required autocomplete="new-password">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirmar contraseña</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary w-100" type="submit">Crear administrador</button>
    </form>
</section>
