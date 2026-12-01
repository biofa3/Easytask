<?php
/** @var ?array $task */
/** @var ?string $error */

require __DIR__ . '/../layout/header.php';

$isEdit      = ($task !== null);
$pageTitle   = $isEdit ? 'Modifier la tâche' : 'Nouvelle tâche';
$formAction  = $isEdit
    ? 'index.php?action=task_edit&id=' . (int) $task['id']
    : 'index.php?action=task_create';

// Valeurs pré-remplies (en édition ou après une erreur de validation)
$titleVal    = $_POST['title']       ?? ($task['title']       ?? '');
$descVal     = $_POST['description'] ?? ($task['description'] ?? '');
$dueDateVal  = $_POST['due_date']    ?? ($task['due_date']    ?? '');
$allowedStatuses = ['à faire', 'en cours', 'terminée'];
$defaultStatus   = in_array($_GET['status'] ?? '', $allowedStatuses, true) ? $_GET['status'] : 'à faire';
$statusVal       = $_POST['status'] ?? ($task['status'] ?? $defaultStatus);
$priorityVal = $_POST['priority']    ?? ($task['priority']    ?? 'normale');
?>

<div class="mb-3">
    <a href="index.php?action=tasks" class="text-decoration-none text-secondary small">
        <i class="bi bi-arrow-left me-1"></i> Retour à mes tâches
    </a>
</div>

<div class="row g-4">
    <!-- Colonne principale : Formulaire -->
    <div class="col-12 col-lg-8">
        <div class="card-et p-4">
            <h1 class="h4 fw-bold mb-1"><?= $pageTitle ?></h1>
            <p class="text-muted small mb-4">
                Renseignez les informations de la tâche puis enregistrez. Les champs marqués d'un * sont obligatoires.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger rounded-3" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= $formAction ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="title" class="form-label fw-medium">Titre de la tâche *</label>
                    <input type="text"
                           class="form-control"
                           id="title"
                           name="title"
                           placeholder="Ex. : Préparer la réunion de suivi"
                           value="<?= htmlspecialchars($titleVal, ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-medium">
                        Description <span class="text-muted fw-normal">(facultatif)</span>
                    </label>
                    <textarea class="form-control"
                              id="description"
                              name="description"
                              rows="4"
                              placeholder="Décrivez la tâche, ajoutez des étapes ou des notes utiles..."><?= htmlspecialchars($descVal, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-4">
                        <label for="due_date" class="form-label fw-medium">Échéance</label>
                        <input type="date"
                               class="form-control"
                               id="due_date"
                               name="due_date"
                               value="<?= htmlspecialchars($dueDateVal, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="status" class="form-label fw-medium">Statut</label>
                        <select class="form-select" id="status" name="status">
                            <option value="à faire" <?= $statusVal === 'à faire' ? 'selected' : '' ?>>À faire</option>
                            <option value="en cours" <?= $statusVal === 'en cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="terminée" <?= $statusVal === 'terminée' ? 'selected' : '' ?>>Terminée</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="priority" class="form-label fw-medium">Priorité</label>
                        <select class="form-select" id="priority" name="priority">
                            <option value="basse" <?= $priorityVal === 'basse' ? 'selected' : '' ?>>Basse</option>
                            <option value="normale" <?= $priorityVal === 'normale' ? 'selected' : '' ?>>Normale</option>
                            <option value="haute" <?= $priorityVal === 'haute' ? 'selected' : '' ?>>Haute</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="index.php?action=tasks" class="btn btn-outline-secondary rounded-3 px-4">Annuler</a>
                    <button type="submit" class="btn btn-et-primary rounded-3 px-4 fw-medium">
                        <i class="bi bi-check-lg me-1"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>

        <!-- Zone sensible uniquement en mode édition (fidèle aux maquettes) -->
        <?php if ($isEdit): ?>
            <div class="card-et border-danger-subtle p-4 mt-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div>
                        <h2 class="h6 fw-bold text-danger mb-1">Supprimer la tâche</h2>
                        <p class="text-muted small mb-0">
                            Cette action est définitive et retire la tâche de votre liste.
                        </p>
                    </div>
                    <button type="button"
                            class="btn btn-outline-danger btn-sm rounded-3"
                            data-bs-toggle="modal"
                            data-bs-target="#editDeleteModal">
                        <i class="bi bi-trash me-1"></i> Supprimer la tâche
                    </button>
                </div>
            </div>

            <div class="modal fade" id="editDeleteModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow rounded-4 p-2">
                        <div class="modal-header border-0 pb-0">
                            <h3 class="modal-title h5 fw-bold text-danger">Supprimer cette tâche ?</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small mb-0">
                                La tâche <strong><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></strong> sera définitivement supprimée.
                            </p>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Annuler</button>
                            <form method="POST" action="index.php?action=task_delete" class="m-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                <button type="submit" class="btn btn-danger rounded-3">Supprimer définitivement</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Colonne latérale : Conseils EasyTask -->
    <div class="col-12 col-lg-4">
        <div class="card-et p-4">
            <h2 class="h6 fw-bold mb-3">
                <i class="bi bi-lightbulb text-warning me-1"></i> Bon à savoir
            </h2>
            <ul class="small text-muted ps-3 mb-0 d-flex flex-column gap-2">
                <li>Commencez le titre par un verbe d'action (<em>Finaliser</em>, <em>Préparer</em>, <em>Relire</em>).</li>
                <li>La description et l'échéance restent facultatives.</li>
                <li>Vous pouvez changer le statut à tout moment directement depuis votre tableau de bord.</li>
            </ul>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>