<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;
?>
<section class="page-intro page-intro-row">
    <div>
        <p class="eyebrow">Catálogo</p>
        <h1>Tiendas</h1>
        <p class="text-secondary">Consulta y administra las tiendas registradas.</p>
    </div>
    <a class="btn btn-primary" href="?page=store-create">Nueva tienda</a>
</section>
<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>ID</th><th>Nombre</th><th>Ciudad</th><th>País</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($stores as $store): ?>
                <tr>
                    <td><?= Html::escape((string) $store['id_tienda']) ?></td>
                    <td><strong><?= Html::escape((string) $store['nombre_tienda']) ?></strong></td>
                    <td><?= Html::escape((string) $store['ciudad']) ?>, <?= Html::escape((string) $store['estado']) ?></td>
                    <td><?= Html::escape((string) $store['pais']) ?></td>
                    <td class="text-end action-cell">
                        <a class="btn btn-sm btn-light" href="?page=store-edit&id=<?= rawurlencode((string) $store['id_tienda']) ?>">Editar</a>
                        <form class="d-inline" action="?action=store-delete&id=<?= rawurlencode((string) $store['id_tienda']) ?>" method="post" onsubmit="return confirm('¿Eliminar esta tienda?');">
                            <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($stores === []): ?>
                <tr><td class="empty-state" colspan="5">Todavía no hay tiendas registradas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
