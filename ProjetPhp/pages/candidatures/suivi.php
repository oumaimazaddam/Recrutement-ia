<?php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../entreprise/dashboard.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT 
        c.id, c.statut, c.score_compatibilite, c.date_candidature,
        o.titre as offre_titre, o.type_contrat, o.salaire_min,
        u.nom as nom_entreprise
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users u ON o.entreprise_id = u.id
    WHERE c.candidat_id = ?
    ORDER BY c.date_candidature DESC
");
$stmt->execute([$_SESSION['user_id']]);
$candidatures = $stmt->fetchAll();

$total      = count($candidatures);
$en_attente = count(array_filter($candidatures, fn($c) => $c['statut'] === 'en_attente'));
$entretiens = count(array_filter($candidatures, fn($c) => $c['statut'] === 'entretien'));
$acceptees  = count(array_filter($candidatures, fn($c) => $c['statut'] === 'accepte'));
$refusees   = count(array_filter($candidatures, fn($c) => $c['statut'] === 'refuse'));
$taux_reponse = $total > 0 ? round((($acceptees + $refusees) / $total) * 100) : 0;
?>

<div class="max-w-6xl mx-auto">

    
    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">📋 Suivi de mes candidatures</h1>
            <p class="text-gray-500 mt-2">Suivez l'évolution de toutes vos candidatures en temps réel</p>
        </div>
        <a href="../../candidat/dashboard.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>


    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-10">
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100 text-center">
            <p class="text-4xl font-bold text-gray-800"><?= $total ?></p>
            <p class="text-gray-500 text-sm mt-1">Total</p>
        </div>
        <div class="bg-amber-50 rounded-3xl p-6 shadow-sm border border-amber-100 text-center">
            <p class="text-4xl font-bold text-amber-600"><?= $en_attente ?></p>
            <p class="text-amber-600 text-sm mt-1">En attente</p>
        </div>
        <div class="bg-indigo-50 rounded-3xl p-6 shadow-sm border border-indigo-100 text-center">
            <p class="text-4xl font-bold text-indigo-600"><?= $entretiens ?></p>
            <p class="text-indigo-600 text-sm mt-1">Entretiens</p>
        </div>
        <div class="bg-emerald-50 rounded-3xl p-6 shadow-sm border border-emerald-100 text-center">
            <p class="text-4xl font-bold text-emerald-600"><?= $acceptees ?></p>
            <p class="text-emerald-600 text-sm mt-1">Acceptées</p>
        </div>
        <div class="bg-red-50 rounded-3xl p-6 shadow-sm border border-red-100 text-center">
            <p class="text-4xl font-bold text-red-500"><?= $refusees ?></p>
            <p class="text-red-500 text-sm mt-1">Refusées</p>
        </div>
    </div>

    
    <div class="bg-white rounded-3xl p-6 shadow-sm mb-8 border border-gray-100">
        <div class="flex justify-between items-center mb-3">
            <p class="font-medium text-gray-700">Taux de réponse des entreprises</p>
            <p class="font-bold text-indigo-600"><?= $taux_reponse ?>%</p>
        </div>
        <div class="w-full bg-gray-100 rounded-full h-3">
            <div class="bg-gradient-to-r from-indigo-500 to-violet-500 h-3 rounded-full transition-all"
                 style="width: <?= $taux_reponse ?>%"></div>
        </div>
        <p class="text-xs text-gray-400 mt-2">
            <?= $acceptees + $refusees ?> réponse(s) reçue(s) sur <?= $total ?> candidature(s)
        </p>
    </div>

    
    <div class="flex gap-3 mb-6 flex-wrap">
        <button onclick="filtrer('tous')" id="filtre-tous"
                class="filtre-btn px-5 py-2 rounded-full text-sm font-medium bg-indigo-600 text-white transition">
            Toutes (<?= $total ?>)
        </button>
        <button onclick="filtrer('en_attente')" id="filtre-en_attente"
                class="filtre-btn px-5 py-2 rounded-full text-sm font-medium bg-white border border-gray-200 text-gray-600 hover:border-amber-400 hover:text-amber-600 transition">
            En attente (<?= $en_attente ?>)
        </button>
        <button onclick="filtrer('entretien')" id="filtre-entretien"
                class="filtre-btn px-5 py-2 rounded-full text-sm font-medium bg-white border border-gray-200 text-gray-600 hover:border-indigo-400 hover:text-indigo-600 transition">
            Entretiens (<?= $entretiens ?>)
        </button>
        <button onclick="filtrer('accepte')" id="filtre-accepte"
                class="filtre-btn px-5 py-2 rounded-full text-sm font-medium bg-white border border-gray-200 text-gray-600 hover:border-emerald-400 hover:text-emerald-600 transition">
            Acceptées (<?= $acceptees ?>)
        </button>
        <button onclick="filtrer('refuse')" id="filtre-refuse"
                class="filtre-btn px-5 py-2 rounded-full text-sm font-medium bg-white border border-gray-200 text-gray-600 hover:border-red-400 hover:text-red-500 transition">
            Refusées (<?= $refusees ?>)
        </button>
    </div>

    
    <?php if (empty($candidatures)): ?>
        <div class="text-center py-20 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
            <i class="fa-solid fa-paper-plane text-7xl mb-6 opacity-20"></i>
            <p class="text-xl mb-2">Aucune candidature pour le moment</p>
            <p class="text-sm mb-6">Commencez par postuler à des offres</p>
            <a href="../offres.php"
               class="inline-block bg-indigo-600 text-white px-8 py-3 rounded-2xl font-medium hover:bg-indigo-700 transition">
                Voir les offres
            </a>
        </div>

    <?php else: ?>
        <div class="space-y-4" id="liste-candidatures">
            <?php foreach ($candidatures as $c):
                $config = match($c['statut']) {
                    'accepte'   => ['bg'=>'bg-emerald-50', 'border'=>'border-emerald-200','badge_bg'=>'bg-emerald-100','badge_text'=>'text-emerald-700','label'=>'Acceptée',   'icon'=>'fa-circle-check',    'dot'=>'bg-emerald-500'],
                    'refuse'    => ['bg'=>'bg-red-50',     'border'=>'border-red-200',    'badge_bg'=>'bg-red-100',    'badge_text'=>'text-red-600',   'label'=>'Refusée',    'icon'=>'fa-circle-xmark',    'dot'=>'bg-red-500'],
                    'entretien' => ['bg'=>'bg-indigo-50',  'border'=>'border-indigo-200', 'badge_bg'=>'bg-indigo-100', 'badge_text'=>'text-indigo-700','label'=>'Entretien',  'icon'=>'fa-calendar-check',  'dot'=>'bg-indigo-500'],
                    default     => ['bg'=>'bg-amber-50',   'border'=>'border-amber-100',  'badge_bg'=>'bg-amber-100',  'badge_text'=>'text-amber-700', 'label'=>'En attente', 'icon'=>'fa-clock',           'dot'=>'bg-amber-400'],
                };

                $diff = time() - strtotime($c['date_candidature']);
                if ($diff < 86400)      $temps = "Aujourd'hui";
                elseif ($diff < 172800) $temps = "Il y a 1 jour";
                elseif ($diff < 604800) $temps = "Il y a " . floor($diff/86400) . " jours";
                else                    $temps = date('d/m/Y', strtotime($c['date_candidature']));
            ?>
            <div class="candidature-item <?= $c['statut'] ?> bg-white rounded-3xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition">

                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div class="flex items-center gap-4 flex-1 min-w-0">
                        <div class="w-12 h-12 <?= $config['bg'] ?> border <?= $config['border'] ?> rounded-2xl flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid <?= $config['icon'] ?> <?= $config['badge_text'] ?> text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-gray-800 text-lg truncate">
                                <?= htmlspecialchars($c['offre_titre']) ?>
                            </h3>
                            <div class="flex items-center gap-3 mt-1 flex-wrap text-sm">
                                <span class="text-indigo-600 font-medium">
                                    <i class="fa-solid fa-building mr-1"></i>
                                    <?= htmlspecialchars($c['nom_entreprise']) ?>
                                </span>
                                <?php if ($c['type_contrat']): ?>
                                    <span class="text-gray-400">•</span>
                                    <span class="text-gray-500"><?= htmlspecialchars($c['type_contrat']) ?></span>
                                <?php endif; ?>
                                <?php if ($c['salaire_min']): ?>
                                    <span class="text-gray-400">•</span>
                                    <span class="text-emerald-600 font-medium"><?= number_format($c['salaire_min']) ?> TND</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 flex-shrink-0">
                        <?php if ($c['score_compatibilite'] > 0): ?>
                        <div class="text-center">
                            <div class="relative w-12 h-12">
                                <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                                    <circle cx="18" cy="18" r="15" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                                    <circle cx="18" cy="18" r="15" fill="none"
                                            stroke="<?= $c['score_compatibilite'] >= 70 ? '#10b981' : ($c['score_compatibilite'] >= 40 ? '#f59e0b' : '#ef4444') ?>"
                                            stroke-width="3" stroke-linecap="round"
                                            stroke-dasharray="<?= ($c['score_compatibilite'] / 100) * 94 ?> 94"/>
                                </svg>
                                <span class="absolute inset-0 flex items-center justify-center text-xs font-bold text-gray-700">
                                    <?= $c['score_compatibilite'] ?>%
                                </span>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">Match</p>
                        </div>
                        <?php endif; ?>

                        <span class="px-4 py-2 <?= $config['badge_bg'] ?> <?= $config['badge_text'] ?> rounded-full text-sm font-semibold flex items-center gap-2">
                            <span class="w-2 h-2 <?= $config['dot'] ?> rounded-full"></span>
                            <?= $config['label'] ?>
                        </span>

                        <div class="text-right hidden md:block">
                            <p class="text-xs text-gray-400">Envoyée</p>
                            <p class="text-sm font-medium text-gray-600"><?= $temps ?></p>
                        </div>
                    </div>
                </div>

                
                <div class="mt-5 pt-4 border-t border-gray-100">
                    <div class="flex items-center">

                        
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center">
                                <i class="fa-solid fa-check text-white text-xs"></i>
                            </div>
                            <p class="text-xs text-indigo-600 font-medium mt-1">Envoyée</p>
                        </div>

                        <div class="flex-1 h-1 <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'bg-indigo-400' : 'bg-gray-200' ?> mx-1"></div>

                        
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'bg-indigo-600' : 'bg-gray-200' ?> rounded-full flex items-center justify-center">
                                <i class="fa-solid fa-eye <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'text-white' : 'text-gray-400' ?> text-xs"></i>
                            </div>
                            <p class="text-xs <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'text-indigo-600 font-medium' : 'text-gray-400' ?> mt-1">Vue</p>
                        </div>

                        <div class="flex-1 h-1 <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'bg-indigo-400' : 'bg-gray-200' ?> mx-1"></div>

                        
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'bg-indigo-600' : 'bg-gray-200' ?> rounded-full flex items-center justify-center">
                                <i class="fa-solid fa-calendar-check <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'text-white' : 'text-gray-400' ?> text-xs"></i>
                            </div>
                            <p class="text-xs <?= in_array($c['statut'], ['entretien','accepte','refuse']) ? 'text-indigo-600 font-medium' : 'text-gray-400' ?> mt-1">Entretien</p>
                        </div>

                        <div class="flex-1 h-1 <?= $c['statut'] === 'accepte' ? 'bg-emerald-400' : ($c['statut'] === 'refuse' ? 'bg-red-400' : 'bg-gray-200') ?> mx-1"></div>

                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 <?= $c['statut'] === 'accepte' ? 'bg-emerald-500' : ($c['statut'] === 'refuse' ? 'bg-red-500' : 'bg-gray-200') ?> rounded-full flex items-center justify-center">
                                <i class="fa-solid <?= $c['statut'] === 'accepte' ? 'fa-thumbs-up text-white' : ($c['statut'] === 'refuse' ? 'fa-thumbs-down text-white' : 'fa-hourglass-half text-gray-400') ?> text-xs"></i>
                            </div>
                            <p class="text-xs <?= $c['statut'] === 'accepte' ? 'text-emerald-600 font-medium' : ($c['statut'] === 'refuse' ? 'text-red-500 font-medium' : 'text-gray-400') ?> mt-1">
                                <?= $c['statut'] === 'accepte' ? '✅ Acceptée' : ($c['statut'] === 'refuse' ? '❌ Refusée' : 'Décision') ?>
                            </p>
                        </div>

                    </div>
                </div>

                <?php if ($c['statut'] === 'entretien'): ?>
                <div class="mt-4 p-4 bg-indigo-50 border border-indigo-200 rounded-2xl flex items-center gap-3">
                    <i class="fa-solid fa-calendar-check text-indigo-500 text-xl flex-shrink-0"></i>
                    <div>
                        <p class="font-semibold text-indigo-700 text-sm">🎉 Vous êtes invité(e) à un entretien !</p>
                        <p class="text-indigo-600 text-xs mt-0.5">
                            Connectez-vous pour voir les détails de votre entretien avec <?= htmlspecialchars($c['nom_entreprise']) ?>.
                        </p>
                    </div>
                </div>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
function filtrer(statut) {
    document.querySelectorAll('.filtre-btn').forEach(btn => {
        btn.classList.remove('bg-indigo-600', 'text-white');
        btn.classList.add('bg-white', 'border', 'border-gray-200', 'text-gray-600');
    });
    const actif = document.getElementById('filtre-' + statut);
    actif.classList.add('bg-indigo-600', 'text-white');
    actif.classList.remove('bg-white', 'border', 'border-gray-200', 'text-gray-600');

    document.querySelectorAll('.candidature-item').forEach(item => {
        item.style.display = (statut === 'tous' || item.classList.contains(statut)) ? 'block' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>