<?php
declare(strict_types=1); // Active le typage strict pour éviter les conversions implicites dangereuses

// Inclusion du modèle User pour communiquer avec la table `users` en base de données
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    // Propriété qui stocke l'instance du modèle User
    private \User $userModel;

    // Constructeur appelé automatiquement quand on fait `new AuthController()` dans index.php
    public function __construct()
    {
        $this->userModel = new \User();
    }

    /**
     * Vérifie que le jeton CSRF envoyé par le formulaire correspond à celui de la session.
     * Empêche un site malveillant d'envoyer un formulaire à la place de l'utilisateur.
     */
    private function checkCsrf(): void
    {
        // Récupère le jeton envoyé par le formulaire (chaîne vide s'il est absent)
        $csrfToken = $_POST['csrf_token'] ?? '';

        // Vérifie que le jeton existe en session et qu'il est strictement identique (comparaison sécurisée)
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            http_response_code(403); // Renvoie le statut HTTP "Accès interdit"
            die('Erreur de sécurité (CSRF) : requête invalide.');
        }
    }

    /**
     * Gère l'affichage du formulaire (GET) et la création du compte (POST)
     * Route : index.php?action=register
     */
    public function register(): void
    {
        // Si l'utilisateur est déjà connecté, inutile de s'inscrire : on le renvoie vers ses tâches
        if (isset($_SESSION['user_id'])) {
            header('Location: index.php?action=tasks');
            exit; // Toujours arrêter le script après une redirection
        }

        // Variable initialisée à null pour éviter une erreur "Undefined variable" dans la vue HTML
        $error = null;

        // Si le formulaire a été soumis (méthode POST)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // 1. Contrôle de sécurité CSRF avant tout traitement
            $this->checkCsrf();

            // 2. Récupération et nettoyage des données (trim supprime les espaces avant/après)
            $username = trim($_POST['username'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? ''; // On ne fait pas de trim() sur un mot de passe

            // 3. Validation des données côté serveur (indispensable même si on met `required` en HTML)
            if (empty($username) || empty($email) || empty($password)) {
                $error = 'Tous les champs sont obligatoires.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Veuillez saisir une adresse email valide.';
            } elseif (strlen($password) < 6) {
                $error = 'Le mot de passe doit contenir au moins 6 caractères.';
            } elseif ($this->userModel->getUserByEmail($email) !== null) {
                // Empêche un crash SQL sur la contrainte UNIQUE de la colonne `email`
                $error = 'Un compte existe déjà avec cette adresse email.';
            } else {
                // 4. Tout est valide : on enregistre l'utilisateur en BDD (le modèle hache le mot de passe)
                $created = $this->userModel->createUser($username, $email, $password);

                if ($created) {
                    // Redirection vers la page de connexion avec un paramètre pour afficher un message de succès
                    header('Location: index.php?action=login&registered=1');
                    exit;
                } else {
                    $error = 'Une erreur technique est survenue lors de la création du compte.';
                }
            }
        }

        // 5. Chargement de la vue HTML (elle aura automatiquement accès à la variable $error)
        require __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Gère l'affichage du formulaire (GET) et la vérification des identifiants (POST)
     * Route : index.php?action=login
     */
    public function login(): void
    {
        // Si déjà connecté, on redirige directement vers le tableau de bord
        if (isset($_SESSION['user_id'])) {
            header('Location: index.php?action=tasks');
            exit;
        }

        $error = null;

        // Affiche un bandeau vert si l'utilisateur vient juste de créer son compte
        $success = isset($_GET['registered'])
            ? 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.'
            : null;

        // Si le formulaire de connexion est soumis
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            // On cherche l'utilisateur en base de données via son email
            $user = $this->userModel->getUserByEmail($email);

            // password_verify() compare le mot de passe saisi avec le hash stocké en BDD
            if ($user !== null && password_verify($password, $user['password'])) {
                // SÉCURITÉ : régénère l'identifiant de session pour prévenir le vol/fixation de session
                session_regenerate_id(true);

                // Stocke les infos minimales utiles en session (jamais le mot de passe !)
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];

                header('Location: index.php?action=tasks');
                exit;
            } else {
                // Message volontairement générique pour ne pas indiquer si l'email existe ou non
                $error = 'Adresse email ou mot de passe incorrect.';
            }
        }

        // Chargement de la vue (elle a accès à $error et $success)
        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * DÉCONNEXION : supprime la session en cours et renvoie vers la page de connexion
     * Route : index.php?action=logout
     */
    public function logout(): void
    {
        session_unset();   // Vide toutes les variables de $_SESSION
        session_destroy(); // Détruit la session sur le serveur

        header('Location: index.php?action=login');
        exit;
    }
}