<?php

class DecisionService
{
    private const TRANSITIONS = [
        'draft'    => ['pending', 'cancelled'],
        'pending'  => ['approved', 'rejected', 'cancelled'],
        'approved' => [],
        'rejected' => ['draft'],
        'cancelled'=> [],
    ];

    private const MESSAGES = [
        'draft->pending'    => 'Décision envoyée en validation.',
        'draft->cancelled'  => 'Décision annulée avant soumission.',
        'pending->approved' => 'Décision approuvée.',
        'pending->rejected' => 'Décision refusée.',
        'pending->cancelled'=> 'Décision annulée en cours de validation.',
        'rejected->draft'   => 'Décision ramenée en brouillon pour retravail.',
    ];

    private Decision $decisionModel;

    public function __construct()
    {
        $this->decisionModel = new Decision();
    }

    public function create(int $projectId, int $userId, string $title, string $description): int
    {
        $decisionId = $this->decisionModel->create([
            'project_id'  => $projectId,
            'user_id'     => $userId,
            'title'       => $title,
            'description' => $description,
        ]);

        $this->decisionModel->transition(
            $decisionId, $userId,
            null, 'draft',
            'Décision créée en brouillon.'
        );

        return $decisionId;
    }

    public function updateContent(array $decision, string $title, string $description): void
    {
        if ($decision['status'] !== 'draft') {
            throw new RuntimeException('Seul un brouillon peut être modifié.');
        }

        $this->decisionModel->updateContent((int) $decision['id'], $title, $description);
    }

    public function transition(array $decision, int $userId, string $toStatus, ?string $responseComment = null): void
    {
        $fromStatus = $decision['status'];

        if (!$this->canTransition($fromStatus, $toStatus)) {
            throw new RuntimeException("Transition '{$fromStatus}' → '{$toStatus}' non autorisée.");
        }

        $message     = self::MESSAGES["{$fromStatus}->{$toStatus}"] ?? 'Changement de statut.';
        $validatedAt = ($toStatus === 'approved') ? date('Y-m-d H:i:s') : null;

        $this->decisionModel->transition(
            (int) $decision['id'],
            $userId,
            $fromStatus,
            $toStatus,
            $message,
            $responseComment,
            $validatedAt
        );
    }

    public function availableActions(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }
}