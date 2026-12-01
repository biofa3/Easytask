<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EasyTask — Gestionnaire de tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-easytask sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-dark" href="index.php">
            <span class="brand-dot"></span> EasyTask
        </a>

        <div class="d-flex align-items-center gap-3">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="index.php?action=tasks" class="text-decoration-none text-secondary small fw-medium d-none d-sm-inline">
                    Mes tâches
                </a>
                <span class="text-muted small d-none d-md-inline">
                    Bonjour, <strong class="text-dark"><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <a href="index.php?action=logout" class="btn btn-outline-secondary btn-sm rounded-3">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            <?php else: ?>
                <a href="index.php?action=login" class="btn btn-outline-secondary btn-sm rounded-3">Connexion</a>
                <a href="index.php?action=register" class="btn btn-et-primary btn-sm rounded-3">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">