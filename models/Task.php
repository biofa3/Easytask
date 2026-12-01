<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class Task
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Récupère toutes les tâches d'un utilisateur avec filtres optionnels (statut, recherche, tri)
     */
    public function getAllByUser(
        int $userId,
        ?string $status = null,
        ?string $search = null,
        string $sort = 'due_date'
    ): array {
        $sql = "SELECT * FROM tasks WHERE user_id = ?";
        $params = [$userId];

        // Filtre par statut si demandé
        $allowedStatuses = ['à faire', 'en cours', 'terminée'];
        if ($status !== null && in_array($status, $allowedStatuses, true)) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        // Recherche par mot-clé dans le titre ou la description
        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (title LIKE ? OR description LIKE ?)";
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
        }

        // Tri sécurisé via liste blanche (jamais d'injection SQL dans ORDER BY)
        switch ($sort) {
            case 'created_at':
                $sql .= " ORDER BY created_at DESC";
                break;
            case 'priority':
                $sql .= " ORDER BY FIELD(priority, 'haute', 'normale', 'basse'), due_date ASC";
                break;
            case 'due_date':
            default:
                // Place les tâches sans date d'échéance à la fin
                $sql .= " ORDER BY (due_date IS NULL) ASC, due_date ASC, created_at DESC";
                break;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère une tâche précise en vérifiant qu'elle appartient bien à l'utilisateur connecté
     */
    public function getById(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Crée une nouvelle tâche
     */
    public function create(
        int $userId,
        string $title,
        ?string $description,
        string $status,
        string $priority,
        ?string $dueDate
    ): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO tasks (user_id, title, description, status, priority, due_date)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            $userId,
            $title,
            $description ?: null,
            $status,
            $priority,
            $dueDate ?: null
        ]);
    }

    /**
     * Met à jour une tâche existante (vérification de user_id incluse)
     */
    public function update(
        int $id,
        int $userId,
        string $title,
        ?string $description,
        string $status,
        string $priority,
        ?string $dueDate
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE tasks
             SET title = ?, description = ?, status = ?, priority = ?, due_date = ?
             WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([
            $title,
            $description ?: null,
            $status,
            $priority,
            $dueDate ?: null,
            $id,
            $userId
        ]);
    }

    /**
     * Change uniquement le statut d'une tâche (action rapide depuis la liste)
     */
    public function updateStatus(int $id, int $userId, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([$status, $id, $userId]);
    }

    /**
     * Supprime une tâche (vérification de user_id incluse)
     */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        return $stmt->execute([$id, $userId]);
    }

    /**
     * Calcule les compteurs et le pourcentage de progression pour le tableau de bord
     */
    public function getStats(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT status, COUNT(*) AS total FROM tasks WHERE user_id = ? GROUP BY status"
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stats = [
            'total'    => 0,
            'à faire'  => 0,
            'en cours' => 0,
            'terminée' => 0,
            'percent'  => 0
        ];

        foreach ($rows as $row) {
            $count = (int) $row['total'];
            $stats['total'] += $count;
            if (isset($stats[$row['status']])) {
                $stats[$row['status']] = $count;
            }
        }

        if ($stats['total'] > 0) {
            $stats['percent'] = (int) round(($stats['terminée'] / $stats['total']) * 100);
        }

        return $stats;
    }
}