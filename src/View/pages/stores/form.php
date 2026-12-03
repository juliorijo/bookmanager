<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;

$fields = [
    'id_tienda' => ['ID de tienda', 4],
    'nombre_tienda' => ['Nombre', 40],
    'direcc_tienda' => ['Dirección', 40],
    'ciudad' => ['Ciudad', 15],
    'estado' => ['Estado', 2],
    'pais' => ['País', 3],
    'cod_postal' => ['Código postal', 5],
    'terminos' => ['Términos de pago', 6],
];
?>
<section class="page-intro">
    <p class="eyebrow">Tiendas</p>
    <h1><?= $isEdit ? 'Editar tienda' : 'Nueva tienda' ?></h1>
    <p class="text-secondary">Completa los campos requeridos del registro.</p>
</section>
<?php if (isset($message)): ?><div class="alert alert-warning"><?= Html::escape($message) ?></div><?php endif; ?>
<form class="form-card" action="?action=store-save<?= $isEdit ? '&amp;id=' . rawurlencode((string) $values['id_tienda']) : '' ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
    <div class="row g-3">
        <?php foreach ($fields as $field => [$label, $length]): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= Html::escape($field) ?>"><?= Html::escape($label) ?></label>
                <input class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= Html::escape($field) ?>" name="<?= Html::escape($field) ?>" maxlength="<?= $length ?>" value="<?= Html::escape((string) ($values[$field] ?? '')) ?>" required<?= $isEdit && $field === 'id_tienda' ? ' readonly' : '' ?>>
                <?php if (isset($errors[$field])): ?><div class="invalid-feedback"><?= Html::escape($errors[$field]) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <a class="btn btn-light" href="?page=stores">Cancelar</a>
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear tienda' ?></button>
    </div>
</form>
