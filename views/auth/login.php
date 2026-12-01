<?php require __DIR__ . '/../layout/header.php'; ?>

<!-- Formulaire de connexion avec Bootstrap 5, affichant les champs pour l'adresse email et le mot de passe, ainsi qu'un bouton de soumission. Le formulaire inclut également un jeton CSRF pour la sécurité. -->
<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card shadow-sm border-0 p-4">
            <h1 class="h4 text-center mb-1">Connexion</h1>
            <p class="text-muted text-center small mb-4">Accédez à votre espace EasyTask</p>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=login">
                <!-- Jeton CSRF obligatoire -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Se connecter</button>
            </form>

            <p class="text-center small mt-3 mb-0">
                Pas encore de compte ? <a href="index.php?action=register">Créer un compte</a>
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>