<?php

use BookManager\Security\Csrf;
use BookManager\Security\Html;

$authenticated = $auth->check();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::escape($title) ?> | BookManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<?php if ($authenticated): ?>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="?page=home">BookManager</a>
            <nav class="nav flex-column" aria-label="Navegación principal">
                <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="?page=home">Inicio</a>
                <a class="nav-link <?= $activePage === 'stores' ? 'active' : '' ?>" href="?page=stores">Tiendas</a>
                <a class="nav-link <?= $activePage === 'titles' ? 'active' : '' ?>" href="?page=titles">Títulos</a>
            </nav>
            <form class="logout-form" action="?action=logout" method="post">
                <input type="hidden" name="csrf_token" value="<?= Html::escape(Csrf::token()) ?>">
                <button class="btn btn-outline-secondary w-100" type="submit">Cerrar sesión</button>
            </form>
        </aside>
        <main class="main-content">
            <header class="page-header">
                <span>Administración de librería</span>
                <span class="status-pill">Sesión protegida</span>
            </header>
            <?= $pageContent ?>
        </main>
    </div>
<?php else: ?>
    <main class="auth-shell">
        <a class="brand auth-brand" href="?page=login">BookManager</a>
        <?= $pageContent ?>
    </main>
<?php endif; ?>
</body>
</html>
