<?php
$statusColors = [
    'draft'     => 'bg-slate-100 text-slate-700',
    'pending'   => 'bg-yellow-100 text-yellow-800',
    'approved'  => 'bg-green-100 text-green-800',
    'rejected'  => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-slate-200 text-slate-500',
];
$statusLabels = [
    'draft'     => 'Brouillon',
    'pending'   => 'En attente',
    'approved'  => 'Approuvée',
    'rejected'  => 'Refusée',
    'cancelled' => 'Annulée',
];
$actionConfig = [
    'pending'   => ['label' => 'Envoyer en validation', 'class' => 'bg-blue-600 hover:bg-blue-700'],
    'approved'  => ['label' => 'Approuver',             'class' => 'bg-green-600 hover:bg-green-700'],
    'rejected'  => ['label' => 'Refuser',               'class' => 'bg-red-600 hover:bg-red-700'],
    'cancelled' => ['label' => 'Annuler',               'class' => 'bg-slate-500 hover:bg-slate-600'],
    'draft'     => ['label' => 'Remettre en brouillon', 'class' => 'bg-amber-500 hover:bg-amber-600'],
];
?>

<section class="space-y-6">

    <div class="rounded-3xl bg-white p-8 shadow-lg ring-1 ring-slate-200">
        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">
                    <?php echo htmlspecialchars($project['title']); ?> · Décision
                </p>
                <h1 class="mt-2 text-3xl font-bold text-slate-900">
                    <?php echo htmlspecialchars($decision['title']); ?>
                </h1>
                <p class="mt-4 max-w-3xl text-slate-600 leading-8">
                    <?php echo nl2br(htmlspecialchars($decision['description'])); ?>
                </p>
            </div>
            <span class="inline-flex h-fit rounded-full px-4 py-2 text-sm font-semibold <?php echo $statusColors[$decision['status']] ?? ''; ?>">
                <?php echo $statusLabels[$decision['status']] ?? $decision['status']; ?>
            </span>
        </div>

        <ul class="mt-6 space-y-2 text-slate-600 text-sm">
            <li><strong>Auteur :</strong> <?php echo htmlspecialchars($decision['author_name']); ?></li>
            <li><strong>Créée le :</strong> <?php echo date('d/m/Y à H:i', strtotime($decision['created_at'])); ?></li>
            <?php if ($decision['validated_at']): ?>
                <li><strong>Validée le :</strong> <?php echo date('d/m/Y à H:i', strtotime($decision['validated_at'])); ?></li>
            <?php endif; ?>
        </ul>

        <?php if ($decision['response_comment']): ?>
            <div class="mt-6 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200">
                <p class="text-sm font-semibold text-slate-700">Commentaire de réponse</p>
                <p class="mt-1 text-slate-600"><?php echo nl2br(htmlspecialchars($decision['response_comment'])); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($actions) || $decision['status'] === 'draft'): ?>
        <div class="rounded-3xl bg-white p-6 shadow-lg ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-slate-900">Actions</h2>

            <div class="mt-5 flex flex-wrap gap-4">

                <?php if ($decision['status'] === 'draft'): ?>
                    <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>/decisions/<?php echo (int) $decision['id']; ?>/edit"
                       class="inline-flex rounded-xl bg-amber-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-amber-600">
                        Modifier
                    </a>
                <?php endif; ?>

                <?php foreach ($actions as $toStatus): ?>
                    <?php $btn = $actionConfig[$toStatus] ?? ['label' => $toStatus, 'class' => 'bg-slate-500']; ?>
                    <form action="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>/decisions/<?php echo (int) $decision['id']; ?>/transition"
                          method="POST"
                          onsubmit="return confirm('Confirmer : <?php echo htmlspecialchars($btn['label']); ?> ?')">
                        <input type="hidden" name="to_status" value="<?php echo htmlspecialchars($toStatus); ?>">

                        <?php if (in_array($toStatus, ['approved', 'rejected'], true)): ?>
                            <textarea
                                name="response_comment"
                                placeholder="Commentaire (optionnel)"
                                rows="2"
                                class="mb-2 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            ></textarea>
                        <?php endif; ?>

                        <button type="submit"
                                class="inline-flex w-full justify-center rounded-xl px-5 py-3 text-sm font-semibold text-white transition <?php echo $btn['class']; ?>">
                            <?php echo htmlspecialchars($btn['label']); ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="rounded-3xl bg-white p-6 shadow-lg ring-1 ring-slate-200">
        <h2 class="text-xl font-bold text-slate-900">Historique</h2>

        <?php if (empty($logs)): ?>
            <p class="mt-4 text-slate-600">Aucun événement enregistré.</p>
        <?php else: ?>
            <ol class="relative ml-3 mt-6 space-y-6 border-l border-slate-200">
                <?php foreach ($logs as $log): ?>
                    <li class="ml-4">
                        <div class="absolute -left-1.5 h-3 w-3 rounded-full bg-blue-600 ring-2 ring-white"></div>
                        <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($log['message']); ?></p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            <?php if ($log['from_status']): ?>
                                <?php echo htmlspecialchars($log['from_status']); ?> →
                            <?php endif; ?>
                            <strong><?php echo htmlspecialchars($log['to_status']); ?></strong>
                            · par <?php echo htmlspecialchars($log['actor_name']); ?>
                            · <?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?>
                        </p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>

    <div class="flex flex-wrap gap-4">
        <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>/decisions"
           class="inline-flex rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            ← Retour aux décisions
        </a>
        <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>"
           class="inline-flex rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">
            Retour au chantier
        </a>
    </div>
</section>