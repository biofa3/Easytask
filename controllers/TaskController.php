<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Task.php';

class TaskController
{
    private Task $taskModel;

    // Listes blanches pour sécuriser les valeurs de statut et de priorité
    private const ALLOWED_STATUSES   = ['à faire', 'en cours', 'terminée'];
    private const ALLOWED_PRIORITIES = ['basse', 'normale', 'haute'];

    public function __construct()
    {
        $this->taskModel = new Task();
    }

    /**
     * SÉCURITÉ : Vérifie que l'utilisateur est connecté et renvoie son ID
     */
    private function requireAuth(): int
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        return (int) $_SESSION['user_id'];
    }

    /**
     * SÉCURITÉ : Vérifie le jeton CSRF sur les requêtes POST
     */
    private function checkCsrf(): void
    {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            http_response_code(403);
            die('Erreur de sécurité (CSRF) : requête invalide.');
        }
    }

    /**
     * LISTE / TABLEAU KANBAN : affiche les tâches, filtres, recherche et statistiques
     * Route : index.php?action=tasks&view=list|kanban
     */
    public function index(): void
    {
        $userId = $this->requireAuth();

        $view   = ($_GET['view'] ?? 'list') === 'kanban' ? 'kanban' : 'list';
        // En vue Kanban, on affiche les 3 colonnes simultanément (on ignore le filtre par statut unique)
        $status = ($view === 'kanban') ? null : ($_GET['status'] ?? null);
        $search = $_GET['search'] ?? null;
        $sort   = $_GET['sort'] ?? 'due_date';

        // Récupération des tâches filtrées et des compteurs du tableau de bord
        $tasks = $this->taskModel->getAllByUser($userId, $status, $search, $sort);
        $stats = $this->taskModel->getStats($userId);

        // Message flash éventuel (après création, modification ou suppression)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        require __DIR__ . '/../views/tasks/index.php';
    }

    /**
     * CRÉATION : affiche le formulaire (GET) et enregistre une nouvelle tâche (POST)
     * Route : index.php?action=task_create
     */
    public function create(): void
    {
        $userId = $this->requireAuth();
        $error  = null;
        $task   = null; // Indique à la vue form.php qu'on est en mode création

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $title       = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status      = $_POST['status'] ?? 'à faire';
            $priority    = $_POST['priority'] ?? 'normale';
            $dueDate     = trim($_POST['due_date'] ?? '');

            // Validation côté serveur
            if ($title === '') {
                $error = 'Le titre de la tâche est obligatoire.';
            } elseif (!in_array($status, self::ALLOWED_STATUSES, true)) {
                $error = 'Statut invalide.';
            } elseif (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
                $error = 'Priorité invalide.';
            } else {
                $this->taskModel->create(
                    $userId,
                    $title,
                    $description !== '' ? $description : null,
                    $status,
                    $priority,
                    $dueDate !== '' ? $dueDate : null
                );

                $_SESSION['flash'] = 'Tâche créée avec succès.';
                header('Location: index.php?action=tasks');
                exit;
            }
        }

        require __DIR__ . '/../views/tasks/form.php';
    }

    /**
     * MODIFICATION : affiche la tâche existante (GET) et enregistre les changements (POST)
     * Route : index.php?action=task_edit&id=12
     */
    public function edit(): void
    {
        $userId = $this->requireAuth();
        $id     = (int) ($_GET['id'] ?? 0);

        // Vérifie que la tâche existe ET appartient bien à l'utilisateur connecté
        $task = $this->taskModel->getById($id, $userId);
        if ($task === null) {
            http_response_code(404);
            die('Tâche introuvable.');
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $title       = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status      = $_POST['status'] ?? 'à faire';
            $priority    = $_POST['priority'] ?? 'normale';
            $dueDate     = trim($_POST['due_date'] ?? '');

            if ($title === '') {
                $error = 'Le titre de la tâche est obligatoire.';
            } elseif (!in_array($status, self::ALLOWED_STATUSES, true)) {
                $error = 'Statut invalide.';
            } elseif (!in_array($priority, self::ALLOWED_PRIORITIES, true)) {
                $error = 'Priorité invalide.';
            } else {
                $this->taskModel->update(
                    $id,
                    $userId,
                    $title,
                    $description !== '' ? $description : null,
                    $status,
                    $priority,
                    $dueDate !== '' ? $dueDate : null
                );

                $_SESSION['flash'] = 'Tâche mise à jour.';
                header('Location: index.php?action=tasks');
                exit;
            }
        }

        require __DIR__ . '/../views/tasks/form.php';
    }

    /**
     * CHANGEMENT RAPIDE DE STATUT (POST depuis la liste ou le drag-and-drop Kanban)
     * Route : index.php?action=task_status
     */
    public function updateStatus(): void
    {
        $userId = $this->requireAuth();
        $redirectView = ($_POST['view'] ?? 'list') === 'kanban' ? '&view=kanban' : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $id     = (int) ($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';

            if ($id > 0 && in_array($status, self::ALLOWED_STATUSES, true)) {
                $this->taskModel->updateStatus($id, $userId, $status);
                $_SESSION['flash'] = 'Statut mis à jour.';
            }
        }

        header('Location: index.php?action=tasks' . $redirectView);
        exit;
    }

    /**
     * SUPPRESSION (POST uniquement, déclenchée par la modale de confirmation)
     * Route : index.php?action=task_delete
     */
    public function delete(): void
    {
        $userId = $this->requireAuth();
        $redirectView = ($_POST['view'] ?? 'list') === 'kanban' ? '&view=kanban' : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $this->taskModel->delete($id, $userId);
                $_SESSION['flash'] = 'Tâche supprimée.';
            }
        }

        header('Location: index.php?action=tasks' . $redirectView);
        exit;
    }
}