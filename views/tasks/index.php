<?php
/** @var array $tasks */
/** @var array $stats */
/** @var ?string $flash */
/** @var string $view */

require __DIR__ . '/../layout/header.php';

$currentView   = $view ?? 'list';
$currentStatus = $_GET['status'] ?? '';
$currentSearch = $_GET['search'] ?? '';
$currentSort   = $_GET['sort'] ?? 'due_date';

function statusBadgeClass(string $status): string {
    return match ($status) {
        'en cours' => 'badge-status-progress',
        'terminée' => 'badge-status-done',
        default    => 'badge-status-todo',
    };
}

function priorityBadgeClass(string $priority): string {
    return match ($priority) {
        'haute' => 'badge-prio-haute',
        'basse' => 'badge-prio-basse',
        default => 'badge-prio-normale',
    };
}

$baseQuery = ($currentSearch !== '' ? '&search=' . urlencode($currentSearch) : '')
           . '&sort=' . urlencode($currentSort);
$listUrl   = 'index.php?action=tasks&view=list' . $baseQuery;
$kanbanUrl = 'index.php?action=tasks&view=kanban' . $baseQuery;
?>

<div id="tasks-app"
     data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
     data-view="<?= htmlspecialchars($currentView, ENT_QUOTES, 'UTF-8') ?>"
     data-current-status="<?= htmlspecialchars($currentStatus, ENT_QUOTES, 'UTF-8') ?>"
     data-current-search="<?= htmlspecialchars($currentSearch, ENT_QUOTES, 'UTF-8') ?>"
     data-current-sort="<?= htmlspecialchars($currentSort, ENT_QUOTES, 'UTF-8') ?>">

    <!-- En-tête de page avec sélecteur Liste / Tableau -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">
                <?= $currentView === 'kanban' ? 'Suivi par statut' : 'Mes tâches' ?>
            </h1>
            <p id="header-stats-summary" class="text-muted small mb-0">
                <?= $stats['total'] ?> tâche(s) au total, <?= $stats['terminée'] ?> terminée(s)
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group bg-white rounded-3 shadow-sm" role="group" aria-label="Mode d'affichage">
                <a href="<?= $listUrl ?>"
                   class="btn btn-sm px-3 py-2 <?= $currentView === 'list' ? 'btn-dark' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-list-ul me-1"></i> Liste
                </a>
                <a href="<?= $kanbanUrl ?>"
                   class="btn btn-sm px-3 py-2 <?= $currentView === 'kanban' ? 'btn-dark' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-kanban me-1"></i> Tableau
                </a>
            </div>

            <a href="index.php?action=task_create" class="btn btn-et-primary rounded-3 px-3 py-2 fw-medium">
                <i class="bi bi-plus-lg me-1"></i> Nouvelle tâche
            </a>
        </div>
    </div>

    <!-- Zone de notifications (PHP flash + retours AJAX) -->
    <div id="ajax-alert-container">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4 cartes de statistiques + progression -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-et p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold">Total</div>
                <div id="stat-total" class="fs-3 fw-bold mt-1"><?= $stats['total'] ?></div>
                <div class="progress mt-2" style="height: 6px;">
                    <div id="stat-progress-bar" class="progress-bar" style="width: <?= $stats['percent'] ?>%; background-color: var(--et-primary);"></div>
                </div>
                <div id="stat-percent" class="text-muted small mt-1"><?= $stats['percent'] ?> % terminé</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-et p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold">À faire</div>
                <div id="stat-todo" class="fs-3 fw-bold mt-1 text-secondary"><?= $stats['à faire'] ?></div>
                <div class="text-muted small mt-2">À planifier</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-et p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold">En cours</div>
                <div id="stat-in-progress" class="fs-3 fw-bold mt-1 text-warning"><?= $stats['en cours'] ?></div>
                <div class="text-muted small mt-2">En progression</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-et p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold">Terminées</div>
                <div id="stat-done" class="fs-3 fw-bold mt-1 text-success"><?= $stats['terminée'] ?></div>
                <div class="text-muted small mt-2">Finalisées</div>
            </div>
        </div>
    </div>

    <!-- Barre de filtres, recherche et tri en temps réel -->
    <div class="card-et p-3 mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <?php if ($currentView === 'list'): ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php
                    $tabs = [
                        ''         => ['id' => 'tab-count-all',      'label' => 'Toutes (' . $stats['total'] . ')'],
                        'à faire'  => ['id' => 'tab-count-todo',     'label' => 'À faire (' . $stats['à faire'] . ')'],
                        'en cours' => ['id' => 'tab-count-progress', 'label' => 'En cours (' . $stats['en cours'] . ')'],
                        'terminée' => ['id' => 'tab-count-done',     'label' => 'Terminée (' . $stats['terminée'] . ')'],
                    ];
                    foreach ($tabs as $value => $tabInfo):
                        $isActive = ($currentStatus === $value);
                        $url = 'index.php?action=tasks&view=list'
                             . ($value !== '' ? '&status=' . urlencode($value) : '')
                             . $baseQuery;
                    ?>
                        <a href="<?= $url ?>"
                           id="<?= $tabInfo['id'] ?>"
                           data-status="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                           class="btn btn-sm rounded-pill px-3 js-status-tab <?= $isActive ? 'btn-dark' : 'btn-outline-secondary' ?>">
                            <?= $tabInfo['label'] ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-muted small">
                    <i class="bi bi-arrows-move me-1"></i>
                    Faites glisser une carte d'une colonne à l'autre pour mettre à jour son statut en direct.
                </div>
            <?php endif; ?>

            <form id="filter-form" method="GET" action="index.php" class="d-flex flex-column flex-sm-row gap-2">
                <input type="hidden" name="action" value="tasks">
                <input type="hidden" name="view" value="<?= htmlspecialchars($currentView, ENT_QUOTES, 'UTF-8') ?>">

                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text"
                           id="search-input"
                           name="search"
                           class="form-control"
                           placeholder="Rechercher en direct..."
                           value="<?= htmlspecialchars($currentSearch, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <select id="sort-select" name="sort" class="form-select form-select-sm">
                    <option value="due_date" <?= $currentSort === 'due_date' ? 'selected' : '' ?>>Trier : Échéance</option>
                    <option value="priority" <?= $currentSort === 'priority' ? 'selected' : '' ?>>Trier : Priorité</option>
                    <option value="created_at" <?= $currentSort === 'created_at' ? 'selected' : '' ?>>Trier : Plus récentes</option>
                </select>
            </form>
        </div>
    </div>

    <?php if ($currentView === 'kanban'): ?>
        <!-- VUE KANBAN (3 COLONNES) -->
        <?php
        $kanbanColumns = [
            'à faire'  => ['label' => 'À faire',  'dot' => 'status-dot-todo',     'listId' => 'kanban-list-todo',     'countId' => 'kanban-count-todo',     'items' => []],
            'en cours' => ['label' => 'En cours', 'dot' => 'status-dot-progress', 'listId' => 'kanban-list-progress', 'countId' => 'kanban-count-progress', 'items' => []],
            'terminée' => ['label' => 'Terminée', 'dot' => 'status-dot-done',     'listId' => 'kanban-list-done',     'countId' => 'kanban-count-done',     'items' => []],
        ];

        foreach ($tasks as $t) {
            $normalizedStatus = mb_strtolower(trim((string) ($t['status'] ?? '')));
            $targetCol = isset($kanbanColumns[$normalizedStatus]) ? $normalizedStatus : 'à faire';
            $kanbanColumns[$targetCol]['items'][] = $t;
        }
        ?>

        <div class="row g-3">
            <?php foreach ($kanbanColumns as $colStatus => $colData): ?>
                <div class="col-12 col-lg-4">
                    <div class="kanban-column p-3 d-flex flex-column"
                         data-status="<?= htmlspecialchars($colStatus, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="status-dot <?= $colData['dot'] ?>"></span>
                                <h2 class="h6 fw-bold mb-0"><?= $colData['label'] ?></h2>
                                <span id="<?= $colData['countId'] ?>" class="badge bg-white text-dark border rounded-pill">
                                    <?= count($colData['items']) ?>
                                </span>
                            </div>
                            <a href="index.php?action=task_create&status=<?= urlencode($colStatus) ?>"
                               class="btn btn-sm btn-light border rounded-circle"
                               title="Ajouter dans <?= $colData['label'] ?>">
                                <i class="bi bi-plus"></i>
                            </a>
                        </div>

                        <div id="<?= $colData['listId'] ?>" class="d-flex flex-column gap-2 flex-grow-1">
                            <?php if (empty($colData['items'])): ?>
                                <div class="text-center text-muted small py-5 border border-dashed rounded-3 bg-white bg-opacity-50">
                                    Aucune tâche « <?= htmlspecialchars($colStatus, ENT_QUOTES, 'UTF-8') ?> »
                                </div>
                            <?php else: ?>
                                <?php foreach ($colData['items'] as $t): ?>
                                    <?php $isDone = ($t['status'] === 'terminée'); ?>
                                    <div class="kanban-card p-3 shadow-xs"
                                         draggable="true"
                                         data-task-id="<?= (int) $t['id'] ?>"
                                         data-task-status="<?= htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8') ?>">

                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="fw-semibold <?= $isDone ? 'task-done-title' : '' ?>">
                                                <?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <span class="badge rounded-pill <?= priorityBadgeClass($t['priority']) ?>">
                                                <?= htmlspecialchars(ucfirst($t['priority']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>

                                        <?php if (!empty($t['description'])): ?>
                                            <p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                <?= htmlspecialchars($t['description'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                                            <div class="small text-muted">
                                                <?php if (!empty($t['due_date'])): ?>
                                                    <i class="bi bi-calendar3 me-1"></i>
                                                    <?= htmlspecialchars(date('d/m/Y', strtotime($t['due_date'])), ENT_QUOTES, 'UTF-8') ?>
                                                <?php else: ?>
                                                    <span>Sans échéance</span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="d-flex align-items-center gap-1">
                                                <select aria-label="Déplacer la tâche"
                                                        data-task-id="<?= (int) $t['id'] ?>"
                                                        class="form-select form-select-sm py-0 px-2 border-0 bg-light small js-status-select"
                                                        style="width: auto;">
                                                    <option value="à faire" <?= $t['status'] === 'à faire' ? 'selected' : '' ?>>à faire</option>
                                                    <option value="en cours" <?= $t['status'] === 'en cours' ? 'selected' : '' ?>>en cours</option>
                                                    <option value="terminée" <?= $t['status'] === 'terminée' ? 'selected' : '' ?>>terminée</option>
                                                </select>

                                                <a href="index.php?action=task_edit&id=<?= (int) $t['id'] ?>"
                                                   class="btn btn-sm btn-link text-secondary p-1"
                                                   title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <button type="button"
                                                        class="btn btn-sm btn-link text-danger p-1"
                                                        title="Supprimer"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteTaskModal"
                                                        data-task-id="<?= (int) $t['id'] ?>"
                                                        data-task-title="<?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <a href="index.php?action=task_create&status=<?= urlencode($colStatus) ?>"
                           class="btn btn-outline-secondary btn-sm w-100 mt-3 rounded-3 bg-white">
                            <i class="bi bi-plus-lg me-1"></i> Ajouter une tâche
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- VUE LISTE CLASSIQUE -->
        <div id="tasks-list-container">
            <?php if (empty($tasks)): ?>
                <div class="card-et p-5 text-center">
                    <i class="bi bi-clipboard-check fs-1 text-muted"></i>
                    <h2 class="h5 mt-3">Aucune tâche trouvée</h2>
                    <p class="text-muted small mb-3">
                        Créez votre première tâche ou modifiez vos filtres de recherche.
                    </p>
                    <a href="index.php?action=task_create" class="btn btn-et-primary btn-sm rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Ajouter une tâche
                    </a>
                </div>
            <?php else: ?>
                <div class="card-et overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">Tâche</th>
                                    <th>Priorité</th>
                                    <th>Statut rapide</th>
                                    <th>Échéance</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $t): ?>
                                    <?php $isDone = ($t['status'] === 'terminée'); ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-semibold <?= $isDone ? 'task-done-title' : '' ?>">
                                                <?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <?php if (!empty($t['description'])): ?>
                                                <div class="text-muted small text-truncate" style="max-width: 380px;">
                                                    <?= htmlspecialchars($t['description'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill px-3 py-2 fw-medium <?= priorityBadgeClass($t['priority']) ?>">
                                                <?= htmlspecialchars(ucfirst($t['priority']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                        <td>
                                            <select aria-label="Changer le statut"
                                                    data-task-id="<?= (int) $t['id'] ?>"
                                                    class="form-select form-select-sm rounded-pill border-0 fw-medium js-status-select <?= statusBadgeClass($t['status']) ?>"
                                                    style="width: auto; cursor: pointer;">
                                                <option value="à faire" <?= $t['status'] === 'à faire' ? 'selected' : '' ?>>à faire</option>
                                                <option value="en cours" <?= $t['status'] === 'en cours' ? 'selected' : '' ?>>en cours</option>
                                                <option value="terminée" <?= $t['status'] === 'terminée' ? 'selected' : '' ?>>terminée</option>
                                            </select>
                                        </td>

                                        <td class="small text-muted">
                                            <?php if (!empty($t['due_date'])): ?>
                                                <i class="bi bi-calendar3 me-1"></i>
                                                <?= htmlspecialchars(date('d/m/Y', strtotime($t['due_date'])), ENT_QUOTES, 'UTF-8') ?>
                                            <?php else: ?>
                                                <span>—</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-end pe-4">
                                            <div class="btn-group btn-group-sm">
                                                <a href="index.php?action=task_edit&id=<?= (int) $t['id'] ?>"
                                                   class="btn btn-outline-secondary"
                                                   title="Modifier">
                                                    <i class="bi bi-pencil"></i> Modifier
                                                </a>
                                                <button type="button"
                                                        class="btn btn-outline-danger"
                                                        title="Supprimer"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteTaskModal"
                                                        data-task-id="<?= (int) $t['id'] ?>"
                                                        data-task-title="<?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Modale de confirmation de suppression -->
    <div class="modal fade" id="deleteTaskModal" tabindex="-1" aria-labelledby="deleteTaskModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4 p-2">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deleteTaskModalLabel">
                        <i class="bi bi-exclamation-triangle me-1"></i> Supprimer cette tâche ?
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-2">
                        Cette action est définitive et retirera la tâche de votre liste :
                    </p>
                    <div class="p-3 bg-light rounded-3 border">
                        <strong id="deleteTaskTitle"></strong>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Annuler</button>
                    <form id="deleteTaskForm" method="POST" action="index.php?action=task_delete" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" id="deleteTaskId" value="">
                        <button type="submit" class="btn btn-danger rounded-3">Supprimer définitivement</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/tasks.js"></script>

<?php require __DIR__ . '/../layout/footer.php'; ?>