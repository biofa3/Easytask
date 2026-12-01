<?php
declare(strict_types=1); // Active le typage strict pour éviter les conversions implicites dangereuses

// Inclusion du fichier de configuration de la base de données
require_once __DIR__ . '/../config/Database.php'; 

// Définition de la classe User pour gérer les opérations liées aux utilisateurs
class User {
    private PDO $db; // Déclaration de la propriété $db avec le type PDO

    // Constructeur pour initialiser la connexion à la base de données
    public function __construct() {
        $this->db = \Database::getInstance()->getConnection(); // Utilisation de l'instance de Database pour obtenir la connexion PDO
    }

    // Méthode pour créer un nouvel utilisateur dans la base de données
    public function createUser(string $username, string $email, string $password): bool {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        return $stmt->execute([$username, $email, $hashedPassword]);
    }

    // Méthode pour récupérer un utilisateur par son email
    public function getUserByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null; // Retourne null si aucun utilisateur n'est trouvé
    }


}