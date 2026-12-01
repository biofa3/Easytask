<?php
declare(strict_types=1); // Active le typage strict pour éviter les conversions implicites dangereuses

// Définition de la classe Database pour gérer la connexion à la base de données
class Database {
    private static ?Database $instance = null; // Instance unique de la classe Database
    private PDO $connection; // Propriété pour stocker la connexion PDO

    // Constructeur privé pour empêcher l'instanciation directe
    private function __construct() {
        $host = 'localhost';
        $dbName = 'easytask';
        $username = 'root';
        $password = '';

        // Tentative de connexion à la base de données avec PDO
        try {
            $this->connection = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $username, $password);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    // Méthode pour obtenir l'instance unique de la classe Database
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Méthode pour obtenir la connexion PDO
    public function getConnection(): PDO {
        return $this->connection;
    }
}
