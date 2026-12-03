<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;
?>
<section class="auth-card">
    <p class="eyebrow">Acceso de administración</p>
    <h1>Iniciar sesión</h1>
    <p class="text-secondary">Ingresa con la cuenta de administrador configurada para esta librería.</p>
    <?php if (isset($message)): ?>
        <div class="alert alert-warning"><?= Html::escape($message) ?></div>
    <?php endif; ?>
    <form action="?action=login" method="post">
        <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
        <div class="mb-3">
            <label class="form-label" for="admin_id">Administrador</label>
            <input class="form-control" id="admin_id" name="admin_id" maxlength="100" required autocomplete="username">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Contraseña</label>
            <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary w-100" type="submit">Iniciar sesión</button>
    </form>
    <?php if (!empty($setupAvailable)): ?>
        <p class="small text-secondary mt-3 mb-0">¿Primera configuración? <a href="?page=setup">Crear el primer administrador</a></p>
    <?php endif; ?>
</section>
