<?php

use BookManager\Config\AppConfig;
use BookManager\Controller\AuthController;
use BookManager\Controller\DashboardController;
use BookManager\Controller\StoreController;
use BookManager\Controller\TitleController;
use BookManager\Database\ConnectionFactory;
use BookManager\Repository\AdminRepository;
use BookManager\Repository\PublisherRepository;
use BookManager\Repository\StoreRepository;
use BookManager\Repository\TitleRepository;
use BookManager\Security\Auth;
use BookManager\Security\Csrf;

require dirname(__DIR__) . '/bootstrap.php';

$pdo = ConnectionFactory::create(AppConfig::fromEnvironment());
$admins = new AdminRepository($pdo);
$stores = new StoreRepository($pdo);
$titles = new TitleRepository($pdo);
$publishers = new PublisherRepository($pdo);
$auth = new Auth($admins);
$setupSecretValue = getenv('BOOKMANAGER_SETUP_TOKEN');
$setupSecret = $setupSecretValue !== false && $setupSecretValue !== '' ? $setupSecretValue : null;
$authController = new AuthController($admins, $auth, $setupSecret);
$dashboardController = new DashboardController($auth, $stores, $titles);
$storeController = new StoreController($auth, $stores);
$titleController = new TitleController($auth, $titles, $publishers);

$render = static function (array $response) use ($auth): void {
    http_response_code($response['status'] ?? 200);
    $page = $response['page'] ?? 'error';
    $title = $response['title'] ?? 'BookManager';
    $activePage = $response['active'] ?? '';
    $data = $response['data'] ?? [];
    $message = $data['message'] ?? null;
    $csrfToken = Csrf::token();
    extract($data, EXTR_SKIP);

    $pagePath = __DIR__ . '/../src/View/pages/' . $page . '.php';
    if (!is_file($pagePath)) {
        http_response_code(404);
        $pagePath = __DIR__ . '/../src/View/pages/error.php';
        $message = 'La página solicitada no existe.';
    }

    ob_start();
    require $pagePath;
    $pageContent = ob_get_clean();
    require __DIR__ . '/../src/View/layout.php';
};

$respond = static function (array $response) use ($render): void {
    if (isset($response['redirect'])) {
        header('Location: ' . $response['redirect'], true, 303);
        return;
    }
    $render($response);
};

$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'home';
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : null;
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

if ($action === 'setup' && $admins->count() !== 0) {
    $render(['page' => 'error', 'title' => 'No disponible', 'status' => 404, 'data' => ['message' => 'La configuración inicial ya está cerrada.']]);
    return;
}
if ($action === 'setup' && ($setupSecret === null || strlen($setupSecret) < 32)) {
    $render(['page' => 'error', 'title' => 'No disponible', 'status' => 404, 'data' => ['message' => 'La configuración inicial no está habilitada.']]);
    return;
}

if ($action === 'setup' || $action === 'login') {
    if ($method !== 'POST') {
        $render(['page' => 'error', 'title' => 'Método no permitido', 'status' => 405, 'data' => ['message' => 'Esta acción requiere una solicitud POST.']]);
        return;
    }

    if (!Csrf::verify($csrfToken)) {
        $authPage = $action === 'setup' ? 'auth/setup' : 'auth/login';
        $render([
            'page' => $authPage,
            'title' => $action === 'setup' ? 'Primer administrador' : 'Iniciar sesión',
            'status' => 403,
            'data' => [
                'message' => 'La solicitud no superó la verificación de seguridad.',
                'setupAvailable' => $action === 'login' && $admins->count() === 0 && $setupSecret !== null && strlen($setupSecret) >= 32,
            ],
        ]);
        return;
    }
    if ($action === 'setup'
        && (!is_string($_POST['setup_token'] ?? null) || !hash_equals($setupSecret, $_POST['setup_token']))
    ) {
        $render(['page' => 'error', 'title' => 'Solicitud no completada', 'status' => 403, 'data' => ['message' => 'El secreto de configuración no es válido.']]);
        return;
    }
    if ($action === 'setup'
        && (!is_string($_POST['setup_token'] ?? null) || !hash_equals($setupSecret, $_POST['setup_token']))
    ) {
        $render(['page' => 'error', 'title' => 'Solicitud no completada', 'status' => 403, 'data' => ['message' => 'El secreto de configuración no es válido.']]);
        return;
    }

    $result = $action === 'setup'
        ? $authController->setup($method, $_POST, $csrfToken)
        : $authController->login($method, $_POST, $csrfToken);
    if ($result['success']) {
        $respond(['redirect' => '?page=login']);
        return;
    }
    $render([
        'page' => $action === 'setup' ? 'auth/setup' : 'auth/login',
        'title' => $action === 'setup' ? 'Primer administrador' : 'Iniciar sesión',
        'status' => 422,
        'data' => [
            'message' => $result['message'],
            'setupAvailable' => $action === 'login' && $admins->count() === 0 && $setupSecret !== null && strlen($setupSecret) >= 32,
        ],
    ]);
    return;
}

if ($page === 'setup') {
    if ($admins->count() !== 0 || $setupSecret === null || strlen($setupSecret) < 32) {
        $render(['page' => 'error', 'title' => 'No disponible', 'status' => 404, 'data' => ['message' => 'La configuración inicial no está habilitada.']]);
        return;
    }
    $render(['page' => 'auth/setup', 'title' => 'Primer administrador']);
    return;
}

if ($page === 'login' && $action === '') {
    if ($auth->check()) {
        $respond(['redirect' => '?page=home']);
        return;
    }
    $render([
        'page' => 'auth/login',
        'title' => 'Iniciar sesión',
        'data' => ['setupAvailable' => $admins->count() === 0 && $setupSecret !== null && strlen($setupSecret) >= 32],
    ]);
    return;
}

if (!$auth->check()) {
    $respond(['redirect' => '?page=login']);
    return;
}

if ($action !== '') {
    switch ($action) {
        case 'logout':
            if ($method !== 'POST') {
                $render(['page' => 'error', 'title' => 'Método no permitido', 'status' => 405, 'data' => ['message' => 'Esta acción requiere una solicitud POST.']]);
                return;
            }
            if (!Csrf::verify($csrfToken)) {
                $render(['page' => 'error', 'title' => 'Solicitud no completada', 'status' => 403, 'data' => ['message' => 'La solicitud no superó la verificación de seguridad.']]);
                return;
            }
            $result = $authController->logout($method, $csrfToken);
            if ($result['success']) {
                $respond(['redirect' => '?page=login']);
                return;
            }
            $render(['page' => 'error', 'title' => 'Solicitud no completada', 'status' => 403, 'data' => ['message' => $result['message']]]);
            return;
        case 'store-save':
            $respond($storeController->save($method, $id, $_POST, $csrfToken));
            return;
        case 'store-delete':
            $respond($storeController->delete($method, $id ?? '', $csrfToken));
            return;
        case 'title-save':
            $respond($titleController->save($method, $id, $_POST, $csrfToken));
            return;
        case 'title-delete':
            $respond($titleController->delete($method, $id ?? '', $csrfToken));
            return;
        default:
            $render(['page' => 'error', 'title' => 'No encontrado', 'status' => 404, 'data' => ['message' => 'La acción solicitada no existe.']]);
            return;
    }
}

switch ($page) {
    case 'home':
        $respond($dashboardController->home());
        return;
    case 'stores':
        $respond($storeController->index());
        return;
    case 'store-create':
        $respond($storeController->form());
        return;
    case 'store-edit':
        $respond($storeController->form($id));
        return;
    case 'titles':
        $respond($titleController->index());
        return;
    case 'title-create':
        $respond($titleController->form());
        return;
    case 'title-edit':
        $respond($titleController->form($id));
        return;
    default:
        $render(['page' => 'error', 'title' => 'No encontrado', 'status' => 404, 'data' => ['message' => 'La página solicitada no existe.']]);
}
