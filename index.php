<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TaskController.php';

$defaultAction = isset($_SESSION['user_id']) ? 'tasks' : 'login';
$action = $_GET['action'] ?? $defaultAction;

$authController = new AuthController();
$taskController = new TaskController();

switch ($action) {
    // --- AUTHENTIFICATION ---
    case 'register':
        $authController->register();
        break;

    case 'login':
        $authController->login();
        break;

    case 'logout':
        $authController->logout();
        break;

    // --- GESTION DES TÂCHES (CRUD) ---
    case 'tasks':
        $taskController->index();
        break;

    case 'task_create':
        $taskController->create();
        break;

    case 'task_edit':
        $taskController->edit();
        break;

    case 'task_status':
        $taskController->updateStatus();
        break;

    case 'task_delete':
        $taskController->delete();
        break;

        // Endpoints JSON Asynchrones(AJAX / FETCH) 
    case 'api_tasks':
        $taskController->apiList();
        break;

    case 'api_task_status':
        $taskController->apiUpdateStatus();
        break;

    case 'api_task_delete':
        $taskController->apiDelete();
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable.';
        break;
}