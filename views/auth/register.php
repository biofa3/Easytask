<?php require __DIR__ . '/../layout/header.php'; ?>

<!-- Formulaire d'inscription avec Bootstrap 5, affichant les champs pour le nom d'utilisateur, l'adresse email et le mot de passe, ainsi qu'un bouton de soumission. Le formulaire inclut également un jeton CSRF pour la sécurité. -->
<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card shadow-sm border-0 p-4">
            <h1 class="h4 text-center mb-1">Créer un compte</h1>
            <p class="text-muted text-center small mb-4">Rejoignez EasyTask pour organiser vos tâches</p>
<!-- Affiche un message d'erreur si la variable $error n'est pas vide, en utilisant htmlspecialchars() pour éviter les attaques XSS. -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

<!-- Affiche un message de succès si l'utilisateur vient de créer son compte, en utilisant htmlspecialchars() pour éviter les attaques XSS.-->
            <form method="POST" action="index.php?action=register">
                <!-- Jeton CSRF obligatoire -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <!--Affiche un champs pour le nom d'utilisateur, l'adresse email et le mot de passe, avec des validations HTML5 -->
                <div class="mb-3">
                    <label for="username" class="form-label">Nom d'utilisateur</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                    <div class="form-text">6 caractères minimum.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
            </form>

            
            <p class="text-center small mt-3 mb-0">
                Déjà un compte ? <a href="index.php?action=login">Se connecter</a>
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>