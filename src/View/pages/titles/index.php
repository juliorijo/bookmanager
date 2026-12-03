<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;
?>
<section class="page-intro page-intro-row">
    <div>
        <p class="eyebrow">Catálogo</p>
        <h1>Títulos</h1>
        <p class="text-secondary">Consulta y administra los títulos y sus publicadores.</p>
    </div>
    <a class="btn btn-primary" href="?page=title-create">Nuevo título</a>
</section>
<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>ID</th><th>Título</th><th>Tipo</th><th>Precio</th><th>Publicador</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($titles as $book): ?>
                <tr>
                    <td><?= Html::escape((string) $book['id_titulo']) ?></td>
                    <td><strong><?= Html::escape((string) $book['titulo']) ?></strong><div class="small text-secondary"><?= Html::escape((string) $book['notas']) ?></div></td>
                    <td><?= Html::escape((string) $book['tipo']) ?></td>
                    <td><?= $book['precio'] === null ? '—' : '$' . Html::escape(number_format((float) $book['precio'], 2)) ?></td>
                    <td><?= Html::escape((string) $book['id_pub']) ?></td>
                    <td class="text-end action-cell">
                        <a class="btn btn-sm btn-light" href="?page=title-edit&id=<?= rawurlencode((string) $book['id_titulo']) ?>">Editar</a>
                        <form class="d-inline" action="?action=title-delete&id=<?= rawurlencode((string) $book['id_titulo']) ?>" method="post" onsubmit="return confirm('¿Eliminar este título?');">
                            <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($titles === []): ?>
                <tr><td class="empty-state" colspan="6">Todavía no hay títulos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
