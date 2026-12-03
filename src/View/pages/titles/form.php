<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;

$fields = [
    'id_titulo' => ['ID de título', 6],
    'titulo' => ['Título', 60],
    'tipo' => ['Tipo', 15],
];
?>
<section class="page-intro">
    <p class="eyebrow">Títulos</p>
    <h1><?= $isEdit ? 'Editar título' : 'Nuevo título' ?></h1>
    <p class="text-secondary">Selecciona un publicador existente y completa los detalles del título.</p>
</section>
<?php if (isset($message)): ?><div class="alert alert-warning"><?= Html::escape($message) ?></div><?php endif; ?>
<form class="form-card" action="?action=title-save<?= $isEdit ? '&amp;id=' . rawurlencode((string) $values['id_titulo']) : '' ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
    <div class="row g-3">
        <?php foreach ($fields as $field => [$label, $length]): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= Html::escape($field) ?>"><?= Html::escape($label) ?></label>
                <input class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= Html::escape($field) ?>" name="<?= Html::escape($field) ?>" maxlength="<?= $length ?>" value="<?= Html::escape((string) ($values[$field] ?? '')) ?>" required<?= $isEdit && $field === 'id_titulo' ? ' readonly' : '' ?>>
                <?php if (isset($errors[$field])): ?><div class="invalid-feedback"><?= Html::escape($errors[$field]) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="col-md-6">
            <label class="form-label" for="id_pub">Publicador</label>
            <select class="form-select<?= isset($errors['id_pub']) ? ' is-invalid' : '' ?>" id="id_pub" name="id_pub" required>
                <option value="">Selecciona un publicador</option>
                <?php foreach ($publishers as $publisher): ?>
                    <option value="<?= Html::escape((string) $publisher['id_pub']) ?>"<?= (string) ($values['id_pub'] ?? '') === (string) $publisher['id_pub'] ? ' selected' : '' ?>><?= Html::escape((string) $publisher['id_pub'] . ' — ' . $publisher['nombre_pub']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['id_pub'])): ?><div class="invalid-feedback d-block"><?= Html::escape($errors['id_pub']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="precio">Precio</label>
            <input class="form-control<?= isset($errors['precio']) ? ' is-invalid' : '' ?>" id="precio" name="precio" type="number" step="0.01" min="0" value="<?= Html::escape((string) ($values['precio'] ?? '')) ?>">
            <?php if (isset($errors['precio'])): ?><div class="invalid-feedback"><?= Html::escape($errors['precio']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="avance">Avance</label>
            <input class="form-control<?= isset($errors['avance']) ? ' is-invalid' : '' ?>" id="avance" name="avance" type="number" step="0.01" value="<?= Html::escape((string) ($values['avance'] ?? '')) ?>">
            <?php if (isset($errors['avance'])): ?><div class="invalid-feedback"><?= Html::escape($errors['avance']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="total_ventas">Ventas totales</label>
            <input class="form-control<?= isset($errors['total_ventas']) ? ' is-invalid' : '' ?>" id="total_ventas" name="total_ventas" type="number" step="1" value="<?= Html::escape((string) ($values['total_ventas'] ?? '')) ?>">
            <?php if (isset($errors['total_ventas'])): ?><div class="invalid-feedback"><?= Html::escape($errors['total_ventas']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="fecha_pub">Fecha de publicación</label>
            <input class="form-control<?= isset($errors['fecha_pub']) ? ' is-invalid' : '' ?>" id="fecha_pub" name="fecha_pub" type="datetime-local" value="<?= Html::escape((string) ($values['fecha_pub'] ?? '')) ?>" required>
            <?php if (isset($errors['fecha_pub'])): ?><div class="invalid-feedback"><?= Html::escape($errors['fecha_pub']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="contrato">Contrato</label>
            <select class="form-select<?= isset($errors['contrato']) ? ' is-invalid' : '' ?>" id="contrato" name="contrato" required>
                <option value="">Selecciona una opción</option>
                <option value="1"<?= (string) ($values['contrato'] ?? '') === '1' ? ' selected' : '' ?>>Sí</option>
                <option value="0"<?= (string) ($values['contrato'] ?? '') === '0' ? ' selected' : '' ?>>No</option>
            </select>
            <?php if (isset($errors['contrato'])): ?><div class="invalid-feedback"><?= Html::escape($errors['contrato']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="notas">Notas</label>
            <textarea class="form-control<?= isset($errors['notas']) ? ' is-invalid' : '' ?>" id="notas" name="notas" rows="4" maxlength="255"><?= Html::escape((string) ($values['notas'] ?? '')) ?></textarea>
            <?php if (isset($errors['notas'])): ?><div class="invalid-feedback"><?= Html::escape($errors['notas']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="form-actions">
        <a class="btn btn-light" href="?page=titles">Cancelar</a>
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear título' ?></button>
    </div>
</form>
