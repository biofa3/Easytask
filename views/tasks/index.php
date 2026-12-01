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

// URLs pour basculer entre Liste et Tableau Kanban en conservant recherche et tri
$baseQuery = ($currentSearch !== '' ? '&search=' . urlencode($currentSearch) : '')
           . '&sort=' . urlencode($currentSort);
$listUrl   = 'index.php?action=tasks&view=list' . $baseQuery;
$kanbanUrl = 'index.php?action=tasks&view=kanban' . $baseQuery;
?>

<!-- En-tête de page avec sélecteur Liste / Tableau -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">
            <?= $currentView === 'kanban' ? 'Suivi par statut' : 'Mes tâches' ?>
        </h1>
        <p class="text-muted small mb-0">
            <?= $stats['total'] ?> tâche(s) au total, <?= $stats['terminée'] ?> terminée(s)
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- Boutons de bascule Liste / Kanban -->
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

<!-- Message flash -->
<?php if (!empty($flash)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
        <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

<!-- 4 cartes de statistiques + progression -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card-et p-3 h-100">
            <div class="text-muted small text-uppercase fw-semibold">Total</div>
            <div class="fs-3 fw-bold mt-1"><?= $stats['total'] ?></div>
            <div class="progress mt-2" style="height: 6px;">
                <div class="progress-bar" style="width: <?= $stats['percent'] ?>%; background-color: var(--et-primary);"></div>
            </div>
            <div class="text-muted small mt-1"><?= $stats['percent'] ?> % terminé</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-et p-3 h-100">
            <div class="text-muted small text-uppercase fw-semibold">À faire</div>
            <div class="fs-3 fw-bold mt-1 text-secondary"><?= $stats['à faire'] ?></div>
            <div class="text-muted small mt-2">À planifier</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-et p-3 h-100">
            <div class="text-muted small text-uppercase fw-semibold">En cours</div>
            <div class="fs-3 fw-bold mt-1 text-warning"><?= $stats['en cours'] ?></div>
            <div class="text-muted small mt-2">En progression</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-et p-3 h-100">
            <div class="text-muted small text-uppercase fw-semibold">Terminées</div>
            <div class="fs-3 fw-bold mt-1 text-success"><?= $stats['terminée'] ?></div>
            <div class="text-muted small mt-2">Finalisées</div>
        </div>
    </div>
</div>

<!-- Barre de filtres, recherche et tri -->
<div class="card-et p-3 mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <?php if ($currentView === 'list'): ?>
            <!-- Onglets de filtre par statut (en mode Liste) -->
            <div class="d-flex flex-wrap gap-2">
                <?php
                $tabs = [
                    ''         => 'Toutes (' . $stats['total'] . ')',
                    'à faire'  => 'À faire (' . $stats['à faire'] . ')',
                    'en cours' => 'En cours (' . $stats['en cours'] . ')',
                    'terminée' => 'Terminée (' . $stats['terminée'] . ')',
                ];
                foreach ($tabs as $value => $label):
                    $isActive = ($currentStatus === $value);
                    $url = 'index.php?action=tasks&view=list'
                         . ($value !== '' ? '&status=' . urlencode($value) : '')
                         . $baseQuery;
                ?>
                    <a href="<?= $url ?>"
                       class="btn btn-sm rounded-pill px-3 <?= $isActive ? 'btn-dark' : 'btn-outline-secondary' ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-muted small">
                <i class="bi bi-arrows-move me-1"></i>
                Faites glisser une carte d'une colonne à l'autre pour faire avancer vos tâches.
            </div>
        <?php endif; ?>

        <!-- Formulaire Recherche + Tri -->
        <form method="GET" action="index.php" class="d-flex flex-column flex-sm-row gap-2">
            <input type="hidden" name="action" value="tasks">
            <input type="hidden" name="view" value="<?= htmlspecialchars($currentView, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($currentView === 'list' && $currentStatus !== ''): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Rechercher une tâche..."
                       value="<?= htmlspecialchars($currentSearch, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="due_date" <?= $currentSort === 'due_date' ? 'selected' : '' ?>>Trier : Échéance</option>
                <option value="priority" <?= $currentSort === 'priority' ? 'selected' : '' ?>>Trier : Priorité</option>
                <option value="created_at" <?= $currentSort === 'created_at' ? 'selected' : '' ?>>Trier : Plus récentes</option>
            </select>

            <button type="submit" class="btn btn-sm btn-outline-secondary">Filtrer</button>
        </form>
    </div>
</div>

<?php if ($currentView === 'kanban'): ?>
    <!-- ========================================================= -->
    <!-- AFFICHAGE KANBAN (3 COLONNES PAR STATUT)                  -->
    <!-- ========================================================= -->
    <?php
    $kanbanColumns = [
        'à faire'  => ['label' => 'À faire',  'dot' => 'status-dot-todo',     'items' => []],
        'en cours' => ['label' => 'En cours', 'dot' => 'status-dot-progress', 'items' => []],
        'terminée' => ['label' => 'Terminée', 'dot' => 'status-dot-done',     'items' => []],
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

                    <!-- En-tête de la colonne -->
                    <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="status-dot <?= $colData['dot'] ?>"></span>
                            <h2 class="h6 fw-bold mb-0"><?= $colData['label'] ?></h2>
                            <span class="badge bg-white text-dark border rounded-pill">
                                <?= count($colData['items']) ?>
                            </span>
                        </div>
                        <a href="index.php?action=task_create&status=<?= urlencode($colStatus) ?>"
                           class="btn btn-sm btn-light border rounded-circle"
                           title="Ajouter dans <?= $colData['label'] ?>">
                            <i class="bi bi-plus"></i>
                        </a>
                    </div>

                    <!-- Liste des cartes de la colonne -->
                    <div class="d-flex flex-column gap-2 flex-grow-1">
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
                                            <!-- Changement rapide accessible (clavier / mobile) -->
                                            <form method="POST" action="index.php?action=task_status" class="m-0">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                                <input type="hidden" name="view" value="kanban">
                                                <select name="status"
                                                        aria-label="Déplacer la tâche"
                                                        class="form-select form-select-sm py-0 px-2 border-0 bg-light small"
                                                        style="width: auto;"
                                                        onchange="this.form.submit()">
                                                    <option value="à faire" <?= $t['status'] === 'à faire' ? 'selected' : '' ?>>à faire</option>
                                                    <option value="en cours" <?= $t['status'] === 'en cours' ? 'selected' : '' ?>>en cours</option>
                                                    <option value="terminée" <?= $t['status'] === 'terminée' ? 'selected' : '' ?>>terminée</option>
                                                </select>
                                            </form>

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

                    <!-- Bouton d'ajout en bas de colonne -->
                    <a href="index.php?action=task_create&status=<?= urlencode($colStatus) ?>"
                       class="btn btn-outline-secondary btn-sm w-100 mt-3 rounded-3 bg-white">
                        <i class="bi bi-plus-lg me-1"></i> Ajouter une tâche
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Formulaire invisible utilisé par le glisser-déposer (Drag & Drop) -->
    <form id="kanbanDragForm" method="POST" action="index.php?action=task_status" class="d-none">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id" id="dragTaskId" value="">
        <input type="hidden" name="status" id="dragTargetStatus" value="">
        <input type="hidden" name="view" value="kanban">
    </form>

<?php else: ?>
    <!-- ========================================================= -->
    <!-- AFFICHAGE LISTE CLASSIQUE                                 -->
    <!-- ========================================================= -->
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
                                    <form method="POST" action="index.php?action=task_status" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <input type="hidden" name="view" value="list">
                                        <select name="status"
                                                aria-label="Changer le statut"
                                                class="form-select form-select-sm rounded-pill border-0 fw-medium <?= statusBadgeClass($t['status']) ?>"
                                                style="width: auto; cursor: pointer;"
                                                onchange="this.form.submit()">
                                            <option value="à faire" <?= $t['status'] === 'à faire' ? 'selected' : '' ?>>à faire</option>
                                            <option value="en cours" <?= $t['status'] === 'en cours' ? 'selected' : '' ?>>en cours</option>
                                            <option value="terminée" <?= $t['status'] === 'terminée' ? 'selected' : '' ?>>terminée</option>
                                        </select>
                                    </form>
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
                <form method="POST" action="index.php?action=task_delete" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" id="deleteTaskId" value="">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($currentView, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-danger rounded-3">Supprimer définitivement</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Alimentation de la modale de suppression
    const deleteModal = document.getElementById('deleteTaskModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('deleteTaskId').value = button.getAttribute('data-task-id');
            document.getElementById('deleteTaskTitle').textContent = button.getAttribute('data-task-title');
        });
    }

    // 2. Glisser-déposer (Drag & Drop) entre colonnes Kanban
    let draggedTaskId = null;
    let draggedOriginStatus = null;

    document.querySelectorAll('.kanban-card').forEach(function (card) {
        card.addEventListener('dragstart', function () {
            draggedTaskId = card.getAttribute('data-task-id');
            draggedOriginStatus = card.getAttribute('data-task-status');
            card.classList.add('dragging');
        });

        card.addEventListener('dragend', function () {
            card.classList.remove('dragging');
        });
    });

    document.querySelectorAll('.kanban-column').forEach(function (column) {
        column.addEventListener('dragover', function (e) {
            e.preventDefault();
            column.classList.add('drag-over');
        });

        column.addEventListener('dragleave', function () {
            column.classList.remove('drag-over');
        });

        column.addEventListener('drop', function (e) {
            e.preventDefault();
            column.classList.remove('drag-over');

            const targetStatus = column.getAttribute('data-status');
            if (draggedTaskId && targetStatus && targetStatus !== draggedOriginStatus) {
                document.getElementById('dragTaskId').value = draggedTaskId;
                document.getElementById('dragTargetStatus').value = targetStatus;
                document.getElementById('kanbanDragForm').submit();
            }
        });
    });
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>