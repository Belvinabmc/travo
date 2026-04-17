<?php

class Decision
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getAllByProject(int $projectId): array
    {
        $sql = "SELECT d.*, u.name AS author_name
                FROM decisions d
                JOIN users u ON u.id = d.user_id
                WHERE d.project_id = :project_id
                ORDER BY d.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['project_id' => $projectId]);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT d.*, u.name AS author_name
                FROM decisions d
                JOIN users u ON u.id = d.user_id
                WHERE d.id = :id
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getLogsByDecisionId(int $decisionId): array
    {
        $sql = "SELECT dl.*, u.name AS actor_name
                FROM decision_logs dl
                JOIN users u ON u.id = dl.user_id
                WHERE dl.decision_id = :decision_id
                ORDER BY dl.created_at ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['decision_id' => $decisionId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO decisions (project_id, user_id, title, description, status)
                VALUES (:project_id, :user_id, :title, :description, 'draft')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'project_id'  => $data['project_id'],
            'user_id'     => $data['user_id'],
            'title'       => $data['title'],
            'description' => $data['description'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateContent(int $id, string $title, string $description): bool
    {
        $sql = "UPDATE decisions
                SET title = :title, description = :description
                WHERE id = :id AND status = 'draft'";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute(['id' => $id, 'title' => $title, 'description' => $description]);
    }

    public function transition(int $decisionId, int $userId, ?string $fromStatus, string $toStatus, string $message, ?string $responseComment = null, ?string $validatedAt = null): void
    {
        $this->pdo->beginTransaction();

        try {
            $fields = "status = :to_status";
            $params = ['id' => $decisionId, 'to_status' => $toStatus];

            if ($responseComment !== null) {
                $fields .= ", response_comment = :response_comment";
                $params['response_comment'] = $responseComment;
            }
            if ($validatedAt !== null) {
                $fields .= ", validated_at = :validated_at";
                $params['validated_at'] = $validatedAt;
            }

            $this->pdo->prepare("UPDATE decisions SET {$fields} WHERE id = :id")->execute($params);

            $this->pdo->prepare(
                "INSERT INTO decision_logs (decision_id, user_id, from_status, to_status, message)
                 VALUES (:decision_id, :user_id, :from_status, :to_status, :message)"
            )->execute([
                'decision_id' => $decisionId,
                'user_id'     => $userId,
                'from_status' => $fromStatus,
                'to_status'   => $toStatus,
                'message'     => $message,
            ]);

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}