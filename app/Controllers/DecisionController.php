<?php

class DecisionController extends Controller
{
    private Project $projectModel;
    private Decision $decisionModel;
    private DecisionService $service;

    public function __construct()
    {
        $this->projectModel  = new Project();
        $this->decisionModel = new Decision();
        $this->service       = new DecisionService();
    }

    public function index($projectId): void
    {
        $userId  = $this->requireAuth();
        $project = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $decisions = $this->decisionModel->getAllByProject((int) $projectId);

        $this->view('decisions/index', [
            'project'   => $project,
            'decisions' => $decisions,
        ]);
    }

    public function show($projectId, $decisionId): void
    {
        $userId  = $this->requireAuth();
        $project = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $decision = $this->decisionModel->getById((int) $decisionId);

        if (!$decision || (int) $decision['project_id'] !== (int) $project['id']) {
            $this->notFound();
        }

        $logs    = $this->decisionModel->getLogsByDecisionId((int) $decisionId);
        $actions = $this->service->availableActions($decision['status']);

        $this->view('decisions/show', [
            'project'  => $project,
            'decision' => $decision,
            'logs'     => $logs,
            'actions'  => $actions,
        ]);
    }

    public function create($projectId): void
    {
        $userId  = $this->requireAuth();
        $project = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $this->view('decisions/create', ['project' => $project]);
    }

    public function store($projectId): void
    {
        $userId  = $this->requireAuth();
        $project = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $validator = Validator::make($_POST, [
            'title'       => 'required|min:3',
            'description' => 'required|min:5',
        ]);

        if ($validator->fails()) {
            Notification::setFlash('error', $validator->firstError());
            $this->redirect('/projects/' . (int) $projectId . '/decisions/create');
        }

        $data = $validator->validated();

        $decisionId = $this->service->create((int) $projectId, $userId, $data['title'], $data['description']);

        Notification::setFlash('success', 'Décision créée en brouillon.');
        $this->redirect('/projects/' . (int) $projectId . '/decisions/' . $decisionId);
    }

    public function edit($projectId, $decisionId): void
    {
        $userId   = $this->requireAuth();
        $project  = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $decision = $this->decisionModel->getById((int) $decisionId);

        if (!$decision || (int) $decision['project_id'] !== (int) $project['id']) {
            $this->notFound();
        }

        if ($decision['status'] !== 'draft') {
            Notification::setFlash('error', 'Seul un brouillon peut être modifié.');
            $this->redirect('/projects/' . (int) $projectId . '/decisions/' . (int) $decisionId);
        }

        $this->view('decisions/edit', ['project' => $project, 'decision' => $decision]);
    }

    public function update($projectId, $decisionId): void
    {
        $userId   = $this->requireAuth();
        $project  = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $decision = $this->decisionModel->getById((int) $decisionId);

        if (!$decision || (int) $decision['project_id'] !== (int) $project['id']) {
            $this->notFound();
        }

        $validator = Validator::make($_POST, [
            'title'       => 'required|min:3',
            'description' => 'required|min:5',
        ]);

        if ($validator->fails()) {
            Notification::setFlash('error', $validator->firstError());
            $this->redirect('/projects/' . (int) $projectId . '/decisions/' . (int) $decisionId . '/edit');
        }

        $data = $validator->validated();

        try {
            $this->service->updateContent($decision, $data['title'], $data['description']);
            Notification::setFlash('success', 'Décision mise à jour.');
        } catch (RuntimeException $e) {
            Notification::setFlash('error', $e->getMessage());
        }

        $this->redirect('/projects/' . (int) $projectId . '/decisions/' . (int) $decisionId);
    }

    public function transition($projectId, $decisionId): void
    {
        $userId   = $this->requireAuth();
        $project  = $this->projectModel->getByIdForUser((int) $projectId, $userId);

        if (!$project) {
            $this->notFound();
        }

        $decision = $this->decisionModel->getById((int) $decisionId);

        if (!$decision || (int) $decision['project_id'] !== (int) $project['id']) {
            $this->notFound();
        }

        $toStatus        = trim($_POST['to_status'] ?? '');
        $responseComment = trim($_POST['response_comment'] ?? '') ?: null;

        try {
            $this->service->transition($decision, $userId, $toStatus, $responseComment);
            Notification::setFlash('success', 'Statut mis à jour.');
        } catch (RuntimeException $e) {
            Notification::setFlash('error', $e->getMessage());
        }

        $this->redirect('/projects/' . (int) $projectId . '/decisions/' . (int) $decisionId);
    }
}