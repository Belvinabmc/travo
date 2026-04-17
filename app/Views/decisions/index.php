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
?>

<section class="space-y-8">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">
                Décisions chantier
            </p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">
                <?php echo htmlspecialchars($project['title']); ?>
            </h1>
            <p class="mt-3 text-slate-600">
                Liste des décisions liées à ce chantier.
            </p>
        </div>

        <div class="flex gap-3">
            <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>"
               class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Retour au chantier
            </a>
            <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>/decisions/create"
               class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                Nouvelle décision
            </a>
        </div>
    </div>

    <div class="space-y-4">
        <?php if (empty($decisions)): ?>
            <div class="rounded-2xl bg-white p-6 shadow ring-1 ring-slate-200">
                <p class="text-slate-600">Aucune décision pour ce chantier.</p>
            </div>
        <?php else: ?>
            <?php foreach ($decisions as $decision): ?>
                <a href="<?php echo BASE_URL; ?>/projects/<?php echo (int) $project['id']; ?>/decisions/<?php echo (int) $decision['id']; ?>"
                   class="flex items-center justify-between rounded-2xl bg-white p-6 shadow ring-1 ring-slate-200 transition hover:ring-blue-400">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            <?php echo htmlspecialchars($decision['title']); ?>
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Par <?php echo htmlspecialchars($decision['author_name']); ?>
                            · <?php echo date('d/m/Y', strtotime($decision['created_at'])); ?>
                        </p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold <?php echo $statusColors[$decision['status']] ?? ''; ?>">
                        <?php echo $statusLabels[$decision['status']] ?? $decision['status']; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>