<?php
// entreprise/analyse_ia.php
require_once __DIR__ . '/../includes/header.php';

// ─── Récupération des offres de cette entreprise ───────────────────────────
$stmt = $pdo->prepare("
    SELECT o.id, o.titre, o.type_contrat, o.localisation, o.competences_requises,
           COUNT(c.id) AS nb_candidatures
    FROM offres_emploi o
    LEFT JOIN candidatures c ON c.offre_id = o.id
    WHERE o.entreprise_id = ?
    GROUP BY o.id
    ORDER BY o.date_publication DESC
");
$stmt->execute([$_SESSION['user_id']]);
$offres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Offre sélectionnée ────────────────────────────────────────────────────
$offre_id = isset($_GET['offre_id']) ? (int)$_GET['offre_id'] : ($offres[0]['id'] ?? null);

$offre_selectionnee = null;
$candidatures       = [];

if ($offre_id) {
    $stmt = $pdo->prepare("SELECT * FROM offres_emploi WHERE id = ? AND entreprise_id = ?");
    $stmt->execute([$offre_id, $_SESSION['user_id']]);
    $offre_selectionnee = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($offre_selectionnee) {
        $stmt = $pdo->prepare("
            SELECT c.*,
                   u.nom   AS candidat_nom,
                   u.email AS candidat_email
            FROM candidatures c
            JOIN users u ON u.id = c.candidat_id
            WHERE c.offre_id = ?
            ORDER BY c.date_candidature DESC
        ");
        $stmt->execute([$offre_id]);
        $candidatures = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($candidatures as &$cand) {
            $cand['candidat_tel']      = null;
            $cand['competences']       = null;
            $cand['experience_annees'] = null;
            $cand['formation']         = null;
            $cand['resume_profil']     = null;
            $cand['cv_fichier']        = null;
            $cand['lettre_motivation']   = $cand['lettre_motivation'] ?? null;

            try {
                $stmtCv = $pdo->prepare("
                    SELECT titre, resume, competences, experience, formation, cv_path
                    FROM profils_candidats
                    WHERE user_id = ?
                    LIMIT 1
                ");
                $stmtCv->execute([$cand['candidat_id']]);
                $cv = $stmtCv->fetch(PDO::FETCH_ASSOC);
                if ($cv) {
                    $cand['competences']       = $cv['competences'] ?? null;
                    $cand['experience_annees'] = $cv['experience']  ?? null;
                    $cand['formation']         = $cv['formation']   ?? null;
                    $cand['resume_profil']     = $cv['resume']      ?? null;
                    $cand['cv_fichier']        = $cv['cv_path']     ?? null;
                }
            } catch (PDOException $e) {
                // table inexistante, on continue
            }

            // ✅ Vérifier si un entretien est déjà planifié pour cette candidature
            try {
                $stmtEnt = $pdo->prepare("
                    SELECT id, date_entretien, type_entretien, statut
                    FROM entretiens
                    WHERE candidature_id = ?
                    ORDER BY created_at DESC
                    LIMIT 1
                ");
                $stmtEnt->execute([$cand['id']]);
                $cand['entretien'] = $stmtEnt->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (PDOException $e) {
                $cand['entretien'] = null;
            }
        }
        unset($cand);
    }
}

$total_offres       = count($offres);
$total_candidatures = array_sum(array_column($offres, 'nb_candidatures'));

function statutBadge(string $statut): string {
    return match($statut) {
        'en_attente' => 'bg-amber-100 text-amber-700',
        'accepte'    => 'bg-emerald-100 text-emerald-700',
        'refuse'     => 'bg-red-100 text-red-700',
        'entretien'  => 'bg-indigo-100 text-indigo-700',
        default      => 'bg-gray-100 text-gray-600',
    };
}
function statutLabel(string $statut): string {
    return match($statut) {
        'en_attente' => 'En attente',
        'accepte'    => 'Accepté',
        'refuse'     => 'Refusé',
        'entretien'  => 'Entretien',
        default      => ucfirst($statut),
    };
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">

    <!-- EN-TÊTE -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 mb-10">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="dashboard.php" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <span class="text-4xl">🤖</span>
                <h1 class="text-4xl font-bold text-gray-800">Analyse IA des candidatures</h1>
            </div>
            <p class="text-gray-500 text-lg ml-10">
                Matching intelligent · Scoring automatique · Recommandations
            </p>
        </div>
        <a href="../pages/offre/create.php"
           class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-7 py-3.5 rounded-2xl font-semibold flex items-center gap-2 hover:shadow-xl transition-all hover:scale-105 whitespace-nowrap">
            <i class="fa-solid fa-plus"></i> Nouvelle offre
        </a>
    </div>

    <!-- STATS RAPIDES -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-10">
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-14 h-14 bg-indigo-100 rounded-2xl flex items-center justify-center text-3xl">📋</div>
            <div>
                <p class="text-gray-400 text-sm">Offres actives</p>
                <p class="text-4xl font-bold text-indigo-600"><?= $total_offres ?></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-14 h-14 bg-violet-100 rounded-2xl flex items-center justify-center text-3xl">👥</div>
            <div>
                <p class="text-gray-400 text-sm">Candidatures reçues</p>
                <p class="text-4xl font-bold text-violet-600"><?= $total_candidatures ?></p>
            </div>
        </div>
        <div class="bg-gradient-to-br from-indigo-600 to-violet-600 rounded-2xl p-6 shadow-md flex items-center gap-5">
            <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center text-3xl">🤖</div>
            <div>
                <p class="text-indigo-100 text-sm">Score IA moyen</p>
                <p class="text-4xl font-bold text-white" id="score-moyen-global">—</p>
            </div>
        </div>
    </div>

    <?php if (empty($offres)): ?>
    <div class="bg-white rounded-3xl p-16 text-center border border-dashed border-gray-200 shadow-sm">
        <div class="text-7xl mb-6">📭</div>
        <h2 class="text-2xl font-semibold text-gray-700 mb-2">Aucune offre publiée</h2>
        <p class="text-gray-400 mb-8">Publiez une offre pour commencer à recevoir des candidatures.</p>
        <a href="../pages/offre/create.php"
           class="inline-block bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-10 py-4 rounded-2xl font-semibold hover:shadow-xl transition">
            Publier ma première offre →
        </a>
    </div>

    <?php else: ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- COLONNE GAUCHE : Sélecteur d'offres -->
        <div class="lg:col-span-4">
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden sticky top-6">
                <div class="p-6 border-b border-gray-100 bg-gray-50">
                    <h2 class="font-semibold text-gray-700 flex items-center gap-2">
                        <i class="fa-solid fa-briefcase text-indigo-500"></i>
                        Mes offres
                    </h2>
                    <p class="text-xs text-gray-400 mt-1">Sélectionnez une offre pour analyser ses candidatures</p>
                </div>
                <div class="divide-y divide-gray-50 max-h-[60vh] overflow-y-auto">
                    <?php foreach ($offres as $offre): ?>
                    <a href="?offre_id=<?= $offre['id'] ?>"
                       class="block p-5 hover:bg-indigo-50 transition-all <?= $offre['id'] == $offre_id ? 'bg-indigo-50 border-l-4 border-indigo-500' : 'border-l-4 border-transparent' ?>">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-gray-800 text-sm truncate">
                                    <?= htmlspecialchars($offre['titre']) ?>
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    <?= htmlspecialchars($offre['localisation'] ?? '') ?>
                                    <?php if ($offre['type_contrat']): ?>
                                     · <?= htmlspecialchars($offre['type_contrat']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="flex-shrink-0 bg-indigo-100 text-indigo-700 text-xs font-bold px-2.5 py-1 rounded-full">
                                <?= $offre['nb_candidatures'] ?>
                            </span>
                        </div>
                        <?php if ($offre['id'] == $offre_id): ?>
                        <div class="mt-2 flex items-center gap-1 text-indigo-600 text-xs font-medium">
                            <i class="fa-solid fa-circle-dot text-[10px]"></i> Sélectionnée
                        </div>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- COLONNE DROITE : Analyse IA -->
        <div class="lg:col-span-8">

            <?php if (!$offre_selectionnee): ?>
            <div class="bg-white rounded-3xl p-14 text-center border border-dashed border-gray-200 shadow-sm">
                <div class="text-6xl mb-4">👈</div>
                <p class="text-gray-400 text-lg">Sélectionnez une offre à gauche pour lancer l'analyse IA</p>
            </div>

            <?php elseif (empty($candidatures)): ?>
            <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100 mb-6">
                <h2 class="text-2xl font-semibold text-gray-800 mb-1">
                    <?= htmlspecialchars($offre_selectionnee['titre']) ?>
                </h2>
            </div>
            <div class="bg-white rounded-3xl p-14 text-center border border-dashed border-gray-200 shadow-sm">
                <div class="text-6xl mb-4">📭</div>
                <p class="text-gray-400 text-lg">Aucune candidature reçue pour cette offre</p>
            </div>

            <?php else: ?>

            <!-- Info offre -->
            <div class="bg-white rounded-3xl p-7 shadow-sm border border-gray-100 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">
                            <?= htmlspecialchars($offre_selectionnee['titre']) ?>
                        </h2>
                        <p class="text-gray-500 mt-1 flex items-center gap-2 flex-wrap">
                            <?php if ($offre_selectionnee['localisation']): ?>
                            <span><i class="fa-solid fa-location-dot text-xs mr-1"></i><?= htmlspecialchars($offre_selectionnee['localisation']) ?></span>
                            <?php endif; ?>
                            <?php if ($offre_selectionnee['type_contrat']): ?>
                            <span class="bg-indigo-100 text-indigo-700 text-xs px-2.5 py-0.5 rounded-full font-medium">
                                <?= htmlspecialchars($offre_selectionnee['type_contrat']) ?>
                            </span>
                            <?php endif; ?>
                            <span class="text-gray-400 text-sm"><?= count($candidatures) ?> candidature(s)</span>
                        </p>
                        <?php if ($offre_selectionnee['competences_requises']): ?>
                        <p class="text-xs text-gray-400 mt-2">
                            <i class="fa-solid fa-tags mr-1"></i>
                            <?= htmlspecialchars($offre_selectionnee['competences_requises']) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <button onclick="analyserTous()"
                            id="btn-analyser-tous"
                            class="flex-shrink-0 bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-7 py-3.5 rounded-2xl font-semibold hover:shadow-lg transition-all hover:scale-105 flex items-center gap-2">
                        <i class="fa-solid fa-robot"></i>
                        <span id="btn-analyser-label">Analyser tous les CV</span>
                    </button>
                </div>

                <div id="progress-bar-wrap" class="mt-5 hidden">
                    <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                        <span>Analyse IA en cours…</span>
                        <span id="progress-count">0 / <?= count($candidatures) ?></span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div id="progress-bar"
                             class="h-full bg-gradient-to-r from-indigo-500 to-violet-500 rounded-full transition-all duration-500"
                             style="width:0%"></div>
                    </div>
                </div>
            </div>

            <!-- Tableau de bord IA -->
            <div id="ia-dashboard" class="hidden mb-6">
                <div class="grid grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm text-center">
                        <p class="text-xs text-gray-400 mb-1">Score moyen</p>
                        <p class="text-3xl font-bold text-indigo-600" id="stat-score-moyen">—</p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm text-center">
                        <p class="text-xs text-gray-400 mb-1">Profils recommandés</p>
                        <p class="text-3xl font-bold text-emerald-600" id="stat-recommandes">—</p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm text-center">
                        <p class="text-xs text-gray-400 mb-1">À éviter</p>
                        <p class="text-3xl font-bold text-red-500" id="stat-eviter">—</p>
                    </div>
                </div>
            </div>

            <!-- Cartes candidatures -->
            <div id="candidatures-list" class="space-y-5">

                <?php foreach ($candidatures as $idx => $c): ?>
                <?php
                    $initiales = strtoupper(substr($c['candidat_nom'] ?? '?', 0, 1));
                    $couleurs  = [
                        'from-indigo-500 to-violet-500',
                        'from-violet-500 to-purple-500',
                        'from-purple-500 to-pink-500',
                        'from-pink-500 to-rose-500',
                        'from-emerald-500 to-teal-500'
                    ];
                    $grad = $couleurs[$idx % count($couleurs)];
                ?>
                <div class="candidature-card bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden transition-all hover:shadow-md"
                     data-id="<?= $c['id'] ?>"
                     data-nom="<?= htmlspecialchars($c['candidat_nom'] ?? 'Candidat') ?>"
                     data-competences="<?= htmlspecialchars($c['competences'] ?? '') ?>"
                     data-experience="<?= htmlspecialchars($c['experience_annees'] ?? '') ?>"
                     data-formation="<?= htmlspecialchars($c['formation'] ?? '') ?>"
                     data-resume="<?= htmlspecialchars($c['resume_profil'] ?? '') ?>"
                     data-offre-titre="<?= htmlspecialchars($offre_selectionnee['titre']) ?>"
                     data-offre-competences="<?= htmlspecialchars($offre_selectionnee['competences_requises'] ?? '') ?>"
                     data-lettre-motivation="<?= htmlspecialchars($c['lettre_motivation'] ?? '') ?>">

                    <!-- En-tête -->
                    <div class="p-6">
                        <div class="flex items-start gap-4">
                            <div class="w-14 h-14 bg-gradient-to-br <?= $grad ?> rounded-2xl flex items-center justify-center text-white text-xl font-bold flex-shrink-0">
                                <?= $initiales ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-800">
                                            <?= htmlspecialchars($c['candidat_nom'] ?? 'Candidat') ?>
                                        </h3>
                                        <p class="text-gray-500 text-sm mt-0.5">
                                            <?= htmlspecialchars($c['candidat_email'] ?? '') ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="<?= statutBadge($c['statut'] ?? 'en_attente') ?> text-xs font-semibold px-3 py-1.5 rounded-full">
                                            <?= statutLabel($c['statut'] ?? 'en_attente') ?>
                                        </span>
                                        <span class="text-xs text-gray-400">
                                            <?= date('d/m/Y', strtotime($c['date_candidature'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if (!empty($c['competences'])): ?>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <?php foreach (array_slice(explode(',', $c['competences']), 0, 5) as $comp): ?>
                                        <?php if (trim($comp)): ?>
                                        <span class="bg-gray-100 text-gray-600 text-xs px-2.5 py-1 rounded-full">
                                            <?= htmlspecialchars(trim($comp)) ?>
                                        </span>
                                        <?php endif; ?>
                                        <?php if (!empty($c['lettre_motivation'])): ?>
                                         <div class="mt-2 flex items-center gap-1.5 text-xs text-violet-600 font-medium">
                                         <i class="fa-solid fa-envelope-open-text"></i>
                                          Lettre de motivation fournie
                                        </div>
                                       <?php endif; ?>
                                        
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>

                                <div class="mt-3 flex flex-wrap gap-4 text-sm text-gray-500">
                                    <?php if (!empty($c['experience_annees'])): ?>
                                    <span class="flex items-center gap-1">
                                        <i class="fa-solid fa-briefcase text-xs text-indigo-400"></i>
                                        <?= htmlspecialchars($c['experience_annees']) ?> an(s)
                                    </span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['formation'])): ?>
                                    <span class="flex items-center gap-1">
                                        <i class="fa-solid fa-graduation-cap text-xs text-violet-400"></i>
                                        <?= htmlspecialchars($c['formation']) ?>
                                    </span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['cv_fichier'])): ?>
                                    <a href="../<?= htmlspecialchars($c['cv_fichier']) ?>"
                                       target="_blank"
                                       class="flex items-center gap-1 text-indigo-500 hover:text-indigo-700 font-medium transition">
                                        <i class="fa-solid fa-file-pdf text-xs"></i> Voir CV
                                    </a>
                                    <?php endif; ?>
                                </div>

                                <!-- ✅ Entretien déjà planifié -->
                                <?php if (!empty($c['entretien'])): ?>
                                <div class="mt-3 flex items-center gap-2 p-3 bg-indigo-50 rounded-xl border border-indigo-100">
                                    <i class="fa-solid fa-calendar-check text-indigo-500"></i>
                                    <div class="text-sm">
                                        <span class="font-medium text-indigo-700">Entretien planifié :</span>
                                        <span class="text-indigo-600 ml-1">
                                            <?= date('d/m/Y à H:i', strtotime($c['entretien']['date_entretien'])) ?>
                                        </span>
                                        <span class="text-indigo-400 ml-1">
                                            (<?= htmlspecialchars($c['entretien']['type_entretien']) ?>)
                                        </span>
                                    </div>
                                    <a href="inviter_entretien.php?candidature_id=<?= $c['id'] ?>"
                                       class="ml-auto text-xs text-indigo-500 hover:text-indigo-700 font-medium underline">
                                        Modifier
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Zone IA -->
                    <div class="ia-zone border-t border-gray-100">

                        <!-- État initial -->
                        <div class="ia-initial px-6 py-4 flex items-center justify-between gap-4">
                            <p class="text-sm text-gray-400 italic">
                                <i class="fa-solid fa-robot mr-1 opacity-50"></i>
                                Analyse IA non effectuée
                            </p>
                            <button onclick="analyserCandidature(this)"
                                    class="btn-analyser bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-sm font-semibold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                Analyser
                            </button>
                        </div>

                        <!-- État chargement -->
                        <div class="ia-loading hidden px-6 py-5">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-violet-500 flex items-center justify-center animate-spin">
                                    <i class="fa-solid fa-robot text-white text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-700">Analyse IA en cours…</p>
                                    <p class="text-xs text-gray-400 loading-text">Lecture du profil candidat</p>
                                </div>
                                <div class="ml-auto flex gap-1">
                                    <div class="w-2 h-2 bg-indigo-400 rounded-full animate-bounce" style="animation-delay:0s"></div>
                                    <div class="w-2 h-2 bg-violet-400 rounded-full animate-bounce" style="animation-delay:.15s"></div>
                                    <div class="w-2 h-2 bg-purple-400 rounded-full animate-bounce" style="animation-delay:.3s"></div>
                                </div>
                            </div>
                            <div class="mt-3 h-1 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-indigo-400 to-violet-400 rounded-full loading-bar" style="width:0%"></div>
                            </div>
                        </div>

                        <!-- Résultat IA -->
                        <div class="ia-result hidden px-6 py-5">

                            <div class="flex items-center gap-4 mb-5">
                                <div class="score-circle w-20 h-20 rounded-2xl flex flex-col items-center justify-center text-white font-bold flex-shrink-0">
                                    <span class="text-3xl score-value">—</span>
                                    <span class="text-xs opacity-80">/ 100</span>
                                </div>
                                <div class="flex-1">
                                    <div class="recommendation-badge inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-semibold mb-2"></div>
                                    <p class="ia-summary text-sm text-gray-600 leading-relaxed"></p>
                                </div>
                            </div>

                            <div class="criteria-grid grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5"></div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                                <div>
                                    <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-2 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-check"></i> Points forts
                                    </p>
                                    <ul class="points-forts space-y-1.5"></ul>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-red-600 uppercase tracking-wide mb-2 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-xmark"></i> Points faibles
                                    </p>
                                    <ul class="points-faibles space-y-1.5"></ul>
                                </div>
                            </div>

                            <!-- ✅ Actions recruteur avec bouton entretien corrigé -->
                            <div class="flex flex-wrap gap-2 pt-4 border-t border-gray-100">

                                <!-- Bouton invitation entretien → redirige vers inviter_entretien.php -->
                                <a href="inviter_entretien.php?candidature_id=<?= $c['id'] ?>"
                                   class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                                    <i class="fa-solid fa-calendar-check"></i>
                                    <?= !empty($c['entretien']) ? 'Modifier l\'entretien' : 'Inviter à un entretien' ?>
                                </a>

                                <!-- Accepter / Refuser via POST -->
                                <form method="POST" action="update_statut.php" class="contents">
                                    <input type="hidden" name="candidature_id" value="<?= $c['id'] ?>">
                                    <input type="hidden" name="redirect" value="analyse_ia.php?offre_id=<?= $offre_id ?>">
                                    <button type="submit" name="statut" value="accepte"
                                            class="bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                                        <i class="fa-solid fa-check"></i> Accepter
                                    </button>
                                    <button type="submit" name="statut" value="refuse"
                                            class="bg-gray-100 hover:bg-red-50 text-gray-600 hover:text-red-600 text-sm font-semibold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                                        <i class="fa-solid fa-xmark"></i> Refuser
                                    </button>
                                </form>

                                <button onclick="reanalyser(this)"
                                        class="ml-auto bg-gray-50 hover:bg-gray-100 text-gray-500 text-sm px-4 py-2.5 rounded-xl transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-rotate-right text-xs"></i> Ré-analyser
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>

            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
const GEMINI_PROXY = '../gemini_proxy.php';

function scoreColor(score) {
    if (score >= 80) return { bg: 'from-emerald-500 to-teal-500',  text: '#059669' };
    if (score >= 60) return { bg: 'from-indigo-500 to-violet-500', text: '#4f46e5' };
    if (score >= 40) return { bg: 'from-amber-400 to-orange-400',  text: '#d97706' };
    return            { bg: 'from-red-400 to-rose-500',            text: '#ef4444' };
}

function recommendationBadge(score) {
    if (score >= 80) return { icon:'🌟', label:'Fortement recommandé', cls:'bg-emerald-100 text-emerald-700' };
    if (score >= 60) return { icon:'👍', label:'Recommandé',           cls:'bg-indigo-100 text-indigo-700'  };
    if (score >= 40) return { icon:'🤔', label:'À considérer',         cls:'bg-amber-100 text-amber-700'    };
    return                   { icon:'❌', label:'Non recommandé',       cls:'bg-red-100 text-red-700'        };
}

const loadingMessages = [
    'Lecture du profil candidat…',
    'Analyse des compétences…',
    'Comparaison avec l\'offre…',
    'Calcul du score de matching…',
    'Génération des recommandations…',
];

function animateLoading(loadingZone) {
    const textEl = loadingZone.querySelector('.loading-text');
    const barEl  = loadingZone.querySelector('.loading-bar');
    let i = 0, pct = 0;
    const iv = setInterval(() => {
        if (!loadingZone.classList.contains('hidden')) {
            if (textEl && i < loadingMessages.length) textEl.textContent = loadingMessages[i++];
            pct = Math.min(pct + 18, 90);
            if (barEl) barEl.style.width = pct + '%';
        }
    }, 800);
    return iv;
}

function buildPrompt(card) {
    const nom          = card.dataset.nom;
    const competences  = card.dataset.competences      || 'Non renseigné';
    const experience   = card.dataset.experience       || 'Non renseigné';
    const formation    = card.dataset.formation        || 'Non renseigné';
    const resume       = card.dataset.resume           || 'Non renseigné';
    const lettre       = card.dataset.lettreMotivation || '';
    const offreTitre   = card.dataset.offreTitre;
    const offComp      = card.dataset.offreCompetences || 'Non renseigné';

    const lettreSection = lettre
        ? `Lettre de motivation : ${lettre}`
        : `Lettre de motivation : Non fournie`;

    return `Tu es un expert RH senior. Analyse la compatibilité entre ce candidat et cette offre d'emploi.

OFFRE D'EMPLOI : "${offreTitre}"
Compétences requises : ${offComp}

PROFIL CANDIDAT : ${nom}
Compétences : ${competences}
Expérience : ${experience} an(s)
Formation : ${formation}
Résumé : ${resume}
${lettreSection}

Réponds UNIQUEMENT avec un JSON valide (sans markdown, sans bloc de code) avec cette structure exacte :
{
  "score_global": <entier 0-100>,
  "scores_details": {
    "competences": <entier 0-100>,
    "experience": <entier 0-100>,
    "formation": <entier 0-100>,
    "motivation": <entier 0-100>
  },
  "recommandation": "<Fortement recommandé|Recommandé|À considérer|Non recommandé>",
  "resume_analyse": "<2-3 phrases synthétiques sur la compatibilité>",
  "points_forts": ["<point 1>", "<point 2>", "<point 3>"],
  "points_faibles": ["<point 1>", "<point 2>"]
}`;
}

async function callIA(prompt) {
    const resp = await fetch(GEMINI_PROXY, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: prompt, max_tokens: 1000 })
    });

    if (!resp.ok) {
        const errData = await resp.json().catch(() => ({}));
        throw new Error('Erreur proxy: ' + (errData.error || resp.status));
    }

    const data = await resp.json();

    if (!data.success) throw new Error(data.error || 'Erreur inconnue du proxy');

    let text = data.text || '';
    if (!text) throw new Error('Réponse IA vide');

    text = text.replace(/```json\s*/gi, '').replace(/```/g, '').trim();
    const jsonMatch = text.match(/\{[\s\S]*\}/);
    if (jsonMatch) text = jsonMatch[0];

    return JSON.parse(text);
}

function afficherResultat(card, result) {
    const zone = card.querySelector('.ia-zone');
    zone.querySelector('.ia-initial').classList.add('hidden');
    zone.querySelector('.ia-loading').classList.add('hidden');
    zone.querySelector('.ia-result').classList.remove('hidden');

    const score  = result.score_global ?? 0;
    const colors = scoreColor(score);
    const rec    = recommendationBadge(score);

    const circle = zone.querySelector('.score-circle');
    circle.className = `score-circle w-20 h-20 rounded-2xl flex flex-col items-center justify-center text-white font-bold flex-shrink-0 bg-gradient-to-br ${colors.bg}`;
    zone.querySelector('.score-value').textContent = score;

    const badge = zone.querySelector('.recommendation-badge');
    badge.className = `recommendation-badge inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-semibold mb-2 ${rec.cls}`;
    badge.innerHTML = `${rec.icon} ${rec.label}`;

    zone.querySelector('.ia-summary').textContent = result.resume_analyse ?? '';

    const criteriaGrid = zone.querySelector('.criteria-grid');
    criteriaGrid.innerHTML = '';
    const details = result.scores_details ?? {};
    const criteriaLabels = {
        competences: { label: 'Compétences', icon: '🛠️' },
        experience:  { label: 'Expérience',  icon: '💼' },
        formation:   { label: 'Formation',   icon: '🎓' },
        motivation:  { label: 'Motivation',  icon: '🔥' },
    };
    for (const [key, cfg] of Object.entries(criteriaLabels)) {
        const val = details[key] ?? 0;
        const col = scoreColor(val);
        criteriaGrid.insertAdjacentHTML('beforeend', `
            <div class="bg-gray-50 rounded-xl p-3 text-center">
                <div class="text-lg mb-1">${cfg.icon}</div>
                <div class="text-xl font-bold" style="color:${col.text}">${val}</div>
                <div class="text-xs text-gray-400 mt-0.5">${cfg.label}</div>
                <div class="mt-1.5 h-1 bg-gray-200 rounded-full overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r ${col.bg}" style="width:${val}%"></div>
                </div>
            </div>
        `);
    }

    zone.querySelector('.points-forts').innerHTML = (result.points_forts ?? []).map(p =>
        `<li class="flex items-start gap-2 text-sm text-gray-700">
            <i class="fa-solid fa-check text-emerald-500 mt-0.5 flex-shrink-0 text-xs"></i>${escHtml(p)}
         </li>`
    ).join('');

    zone.querySelector('.points-faibles').innerHTML = (result.points_faibles ?? []).map(p =>
        `<li class="flex items-start gap-2 text-sm text-gray-700">
            <i class="fa-solid fa-xmark text-red-400 mt-0.5 flex-shrink-0 text-xs"></i>${escHtml(p)}
         </li>`
    ).join('');

    card.dataset.iaScore = score;
}

async function analyserCandidature(btn) {
    const card = btn.closest('.candidature-card');
    await _lanceAnalyse(card);
    updateStats();
}

async function _lanceAnalyse(card) {
    const zone = card.querySelector('.ia-zone');
    zone.querySelector('.ia-initial').classList.add('hidden');
    zone.querySelector('.ia-loading').classList.remove('hidden');
    zone.querySelector('.ia-result').classList.add('hidden');

    const iv = animateLoading(zone.querySelector('.ia-loading'));

    try {
        const result = await callIA(buildPrompt(card));
        clearInterval(iv);
        const bar = zone.querySelector('.loading-bar');
        if (bar) bar.style.width = '100%';
        await new Promise(r => setTimeout(r, 300));
        afficherResultat(card, result);
    } catch(e) {
        clearInterval(iv);
        zone.querySelector('.ia-loading').classList.add('hidden');
        zone.querySelector('.ia-initial').classList.remove('hidden');
        zone.querySelector('.ia-initial').innerHTML = `
            <div class="flex items-center gap-3 w-full">
                <p class="text-sm text-red-500 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Erreur d'analyse. Réessayez.
                </p>
                <button onclick="analyserCandidature(this)"
                        class="btn-analyser ml-auto bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                    <i class="fa-solid fa-rotate-right"></i> Réessayer
                </button>
            </div>`;
        console.error('Erreur IA:', e);
    }
}

async function reanalyser(btn) {
    const card = btn.closest('.candidature-card');
    await _lanceAnalyse(card);
    updateStats();
}

async function analyserTous() {
    const cards    = [...document.querySelectorAll('.candidature-card')];
    const btnLabel = document.getElementById('btn-analyser-label');
    const btnEl    = document.getElementById('btn-analyser-tous');
    const progWrap = document.getElementById('progress-bar-wrap');
    const progBar  = document.getElementById('progress-bar');
    const progCnt  = document.getElementById('progress-count');

    btnEl.disabled = true;
    btnEl.classList.add('opacity-60', 'cursor-not-allowed');
    btnLabel.textContent = 'Analyse en cours…';
    progWrap.classList.remove('hidden');

    let done = 0;
    const total = cards.length;
    const batchSize = 3;

    for (let i = 0; i < cards.length; i += batchSize) {
        const batch = cards.slice(i, i + batchSize);
        await Promise.all(batch.map(async card => {
            try { await _lanceAnalyse(card); } catch(e) {}
            done++;
            progBar.style.width = Math.round((done / total) * 100) + '%';
            progCnt.textContent = `${done} / ${total}`;
        }));
    }

    btnEl.disabled = false;
    btnEl.classList.remove('opacity-60', 'cursor-not-allowed');
    btnLabel.textContent = 'Ré-analyser tous';
    updateStats();
    setTimeout(() => progWrap.classList.add('hidden'), 2000);
}

function updateStats() {
    const cards  = [...document.querySelectorAll('.candidature-card[data-ia-score]')];
    if (!cards.length) return;
    const scores = cards.map(c => +c.dataset.iaScore);
    const avg    = Math.round(scores.reduce((a,b) => a+b, 0) / scores.length);
    document.getElementById('stat-score-moyen').textContent = avg + '%';
    document.getElementById('stat-recommandes').textContent = scores.filter(s => s >= 60).length;
    document.getElementById('stat-eviter').textContent      = scores.filter(s => s < 40).length;
    document.getElementById('ia-dashboard').classList.remove('hidden');
    document.getElementById('score-moyen-global').textContent = avg + '%';
}

function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>