<?php

use BookManager\Security\Html;
?>
<section class="page-intro">
    <p class="eyebrow">Panel de control</p>
    <h1>Inicio</h1>
    <p class="text-secondary">Administra las tiendas y los títulos de tu librería desde un solo lugar.</p>
</section>
<div class="row g-3">
    <div class="col-md-6">
        <a class="summary-card" href="?page=stores">
            <span class="summary-label">Tiendas</span>
            <strong><?= Html::escape((string) $storeCount) ?></strong>
            <span>Ver y administrar tiendas</span>
        </a>
    </div>
    <div class="col-md-6">
        <a class="summary-card" href="?page=titles">
            <span class="summary-label">Títulos</span>
            <strong><?= Html::escape((string) $titleCount) ?></strong>
            <span>Ver y administrar títulos</span>
        </a>
    </div>
</div>
