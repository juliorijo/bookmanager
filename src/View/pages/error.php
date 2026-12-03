<?php

use BookManager\Security\Html;
?>
<section class="page-intro">
    <p class="eyebrow">BookManager</p>
    <h1><?= Html::escape($title) ?></h1>
    <p class="text-secondary"><?= Html::escape(isset($message) ? $message : 'La solicitud no se pudo completar.') ?></p>
    <?php if ($auth->check()): ?>
        <a class="btn btn-primary" href="?page=home">Volver a Inicio</a>
    <?php else: ?>
        <a class="btn btn-primary" href="?page=login">Ir a iniciar sesión</a>
    <?php endif; ?>
</section>
