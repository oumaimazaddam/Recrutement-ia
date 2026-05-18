<?php
// admin/dashboard.php — VERSION ENRICHIE avec Statistiques IA
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/../includes/header.php';

if ($_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ─── STATISTIQUES GLOBALES ────────────────────────────────────────────────
$total_users       = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$total_entreprises = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'entreprise'")->fetchColumn();
$total_candidats   = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'candidat'")->fetchColumn();
$total_offres      = $pdo->query("SELECT COUNT(*) FROM offres_emploi")->fetchColumn();
$total_candidatures= $pdo->query("SELECT COUNT(*) FROM candidatures")->fetchColumn();
$total_entretiens  = $pdo->query("SELECT COUNT(*) FROM entretiens")->fetchColumn();

// ─── STATISTIQUES IA ──────────────────────────────────────────────────────

// Score moyen global de compatibilité
$score_moyen = $pdo->query("
    SELECT ROUND(AVG(score_compatibilite), 1)
    FROM candidatures
    WHERE score_compatibilite > 0
")->fetchColumn() ?? 0;

// Distribution des scores (tranches)
$stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN score_compatibilite >= 80 THEN 1 ELSE 0 END) AS excellent,
        SUM(CASE WHEN score_compatibilite >= 60 AND score_compatibilite < 80 THEN 1 ELSE 0 END) AS bon,
        SUM(CASE WHEN score_compatibilite >= 40 AND score_compatibilite < 60 THEN 1 ELSE 0 END) AS moyen,
        SUM(CASE WHEN score_compatibilite > 0 AND score_compatibilite < 40 THEN 1 ELSE 0 END) AS faible,
        SUM(CASE WHEN score_compatibilite = 0 OR score_compatibilite IS NULL THEN 1 ELSE 0 END) AS non_analyse
    FROM candidatures
");
$dist_scores = $stmt->fetch(PDO::FETCH_ASSOC);

// Taux d'acceptation global
$taux_acceptation = $total_candidatures > 0
    ? round(($pdo->query("SELECT COUNT(*) FROM candidatures WHERE statut = 'accepte'")->fetchColumn() / $total_candidatures) * 100, 1)
    : 0;

// Taux de refus
$taux_refus = $total_candidatures > 0
    ? round(($pdo->query("SELECT COUNT(*) FROM candidatures WHERE statut = 'refuse'")->fetchColumn() / $total_candidatures) * 100, 1)
    : 0;

// Taux entretien
$taux_entretien = $total_candidatures > 0
    ? round(($pdo->query("SELECT COUNT(*) FROM candidatures WHERE statut = 'entretien'")->fetchColumn() / $total_candidatures) * 100, 1)
    : 0;

// Top offres avec meilleur score moyen
$stmt = $pdo->query("
    SELECT o.titre, u.nom AS entreprise,
           ROUND(AVG(c.score_compatibilite), 0) AS score_moyen,
           COUNT(c.id) AS nb_candidatures,
           SUM(CASE WHEN c.statut = 'accepte' THEN 1 ELSE 0 END) AS nb_acceptes
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users u ON o.entreprise_id = u.id
    WHERE c.score_compatibilite > 0
    GROUP BY o.id
    HAVING nb_candidatures >= 1
    ORDER BY score_moyen DESC
    LIMIT 5
");
$top_offres_ia = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Candidats avec meilleur score moyen (les plus compatibles)
$stmt = $pdo->query("
    SELECT u.nom, u.email,
           ROUND(AVG(c.score_compatibilite), 0) AS score_moyen,
           COUNT(c.id) AS nb_candidatures,
           SUM(CASE WHEN c.statut = 'accepte' THEN 1 ELSE 0 END) AS nb_acceptes
    FROM candidatures c
    JOIN users u ON c.candidat_id = u.id
    WHERE c.score_compatibilite > 0
    GROUP BY c.candidat_id
    ORDER BY score_moyen DESC
    LIMIT 5
");
$top_candidats_ia = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Évolution des candidatures (7 derniers jours)
$stmt = $pdo->query("
    SELECT DATE(date_candidature) AS jour, COUNT(*) AS nb
    FROM candidatures
    WHERE date_candidature >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date_candidature)
    ORDER BY jour ASC
");
$evolution_7j = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Candidatures par statut
$stmt = $pdo->query("SELECT statut, COUNT(*) as nb FROM candidatures GROUP BY statut");
$candidatures_par_statut = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Offres par type de contrat
$stmt = $pdo->query("SELECT type_contrat, COUNT(*) as nb FROM offres_emploi GROUP BY type_contrat");
$offres_par_contrat = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Top 5 entreprises
$stmt = $pdo->query("
    SELECT u.nom, COUNT(o.id) as nb_offres, COUNT(c.id) as nb_candidatures
    FROM users u
    LEFT JOIN offres_emploi o ON u.id = o.entreprise_id
    LEFT JOIN candidatures c ON o.id = c.offre_id
    WHERE u.role = 'entreprise'
    GROUP BY u.id ORDER BY nb_candidatures DESC LIMIT 5
");
$top_entreprises = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dernières candidatures
$stmt = $pdo->query("
    SELECT c.*, u.nom as candidat_nom, o.titre as offre_titre, e.nom as entreprise_nom
    FROM candidatures c
    JOIN users u ON c.candidat_id = u.id
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users e ON o.entreprise_id = e.id
    ORDER BY c.date_candidature DESC LIMIT 10
");
$dernieres_candidatures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── GESTION UTILISATEURS ────────────────────────────────────────────────
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['admin_action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id > 0) {
        switch ($action) {
            case 'activer':
                $pdo->prepare("UPDATE users SET est_actif = 1 WHERE id = ?")->execute([$user_id]);
                $success_msg = 'Utilisateur activé.';
                break;
            case 'suspendre':
                $pdo->prepare("UPDATE users SET est_actif = 0 WHERE id = ?")->execute([$user_id]);
                $success_msg = 'Utilisateur suspendu.';
                break;
            case 'changer_role':
                $nouveau_role = $_POST['nouveau_role'] ?? '';
                if (in_array($nouveau_role, ['candidat', 'entreprise', 'admin'])) {
                    $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$nouveau_role, $user_id]);
                    $success_msg = 'Rôle mis à jour.';
                }
                break;
        }
    }
}

// Filtre utilisateurs
$role_filter = $_GET['role'] ?? 'tous';
$search_user = trim($_GET['search_user'] ?? '');
$where_users = ["role != 'admin'"];
$params_users = [];
if ($role_filter !== 'tous') { $where_users[] = "role = ?"; $params_users[] = $role_filter; }
if ($search_user !== '')     { $where_users[] = "(nom LIKE ? OR email LIKE ?)"; $params_users[] = "%$search_user%"; $params_users[] = "%$search_user%"; }
$stmt = $pdo->prepare("
    SELECT id, nom, email, role, est_actif, created_at,
           (SELECT COUNT(*) FROM offres_emploi WHERE entreprise_id = users.id) as nb_offres,
           (SELECT COUNT(*) FROM candidatures WHERE candidat_id = users.id) as nb_candidatures
    FROM users WHERE " . implode(' AND ', $where_users) . " ORDER BY created_at DESC LIMIT 50
");
$stmt->execute($params_users);
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── HELPERS ─────────────────────────────────────────────────────────────
function roleBadge(string $role): string {
    return match($role) {
        'admin'      => '<span class="bg-purple-100 text-purple-700 px-2 py-1 rounded-full text-xs font-semibold">👑 Admin</span>',
        'entreprise' => '<span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-semibold">🏢 Entreprise</span>',
        'candidat'   => '<span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-semibold">👤 Candidat</span>',
        default      => '<span class="bg-gray-100 text-gray-600 px-2 py-1 rounded-full text-xs">Inconnu</span>',
    };
}
function statutBadge(bool $actif): string {
    return $actif
        ? '<span class="bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full text-xs font-semibold">✅ Actif</span>'
        : '<span class="bg-red-100 text-red-600 px-2 py-1 rounded-full text-xs font-semibold">❌ Suspendu</span>';
}

function scoreColorClass(int $s): string {
    if ($s >= 80) return 'text-emerald-600 bg-emerald-50';
    if ($s >= 60) return 'text-indigo-600 bg-indigo-50';
    if ($s >= 40) return 'text-amber-600 bg-amber-50';
    return 'text-red-500 bg-red-50';
}

// Données pour les graphiques JS
$labels_7j  = array_map(fn($r) => date('d/m', strtotime($r['jour'])), $evolution_7j);
$data_7j    = array_column($evolution_7j, 'nb');
$dist_labels = ['≥80% Excellent', '60-79% Bon', '40-59% Moyen', '<40% Faible', 'Non analysé'];
$dist_data   = [
    (int)($dist_scores['excellent']    ?? 0),
    (int)($dist_scores['bon']          ?? 0),
    (int)($dist_scores['moyen']        ?? 0),
    (int)($dist_scores['faible']       ?? 0),
    (int)($dist_scores['non_analyse']  ?? 0),
];
$statut_data = [
    (int)($candidatures_par_statut['en_attente'] ?? 0),
    (int)($candidatures_par_statut['entretien']  ?? 0),
    (int)($candidatures_par_statut['accepte']    ?? 0),
    (int)($candidatures_par_statut['refuse']     ?? 0),
];
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">

    <!-- ══ EN-TÊTE ══════════════════════════════════════════════════════════ -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">🛡️ Administration</h1>
            <p class="text-gray-500 mt-1">Supervision et gestion de la plateforme RecruitIA</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500">Connecté en tant que</span>
            <span class="bg-purple-100 text-purple-700 px-3 py-1.5 rounded-xl text-sm font-semibold">
                <?= htmlspecialchars($_SESSION['user_nom'] ?? 'Admin') ?>
            </span>
        </div>
    </div>

    <!-- ══ ALERTES ══════════════════════════════════════════════════════════ -->
    <?php if ($success_msg): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-4 rounded-2xl flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span class="font-medium"><?= htmlspecialchars($success_msg) ?></span>
    </div>
    <?php endif; ?>

    <!-- ══ STATS GLOBALES ════════════════════════════════════════════════════ -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <?php
        $stats = [
            ['👥 Utilisateurs',  $total_users,        'bg-blue-500',   'fa-users'],
            ['🏢 Entreprises',   $total_entreprises,  'bg-indigo-500', 'fa-building'],
            ['👤 Candidats',     $total_candidats,    'bg-green-500',  'fa-user'],
            ['📋 Offres',        $total_offres,       'bg-amber-500',  'fa-briefcase'],
            ['📝 Candidatures',  $total_candidatures, 'bg-pink-500',   'fa-file-lines'],
            ['📅 Entretiens',    $total_entretiens,   'bg-violet-500', 'fa-calendar-check'],
        ];
        foreach ($stats as [$label, $val, $bg, $icon]):
        ?>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 <?= $bg ?> rounded-xl flex items-center justify-center text-white">
                    <i class="fa-solid <?= $icon ?>"></i>
                </div>
                <span class="text-2xl font-bold text-gray-800"><?= $val ?></span>
            </div>
            <p class="text-xs text-gray-500"><?= $label ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════
         🤖 BLOC STATISTIQUES IA
    ══════════════════════════════════════════════════════════════════════ -->

    <!-- Titre section -->
    <div class="flex items-center gap-3 mb-5">
        <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-violet-600 rounded-xl flex items-center justify-center text-white text-lg">
            🤖
        </div>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Statistiques IA — Matching</h2>
            <p class="text-gray-400 text-sm">Analyse des performances du moteur de matching intelligent</p>
        </div>
    </div>

    <!-- KPIs IA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">

        <!-- Score moyen global -->
        <div class="bg-gradient-to-br from-indigo-600 to-violet-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-indigo-100 text-sm font-medium">Score IA moyen</span>
                <span class="text-3xl">🎯</span>
            </div>
            <div class="text-5xl font-bold mb-1"><?= $score_moyen ?>%</div>
            <p class="text-indigo-200 text-xs">Sur toutes les candidatures analysées</p>
            <div class="mt-3 h-1.5 bg-white/20 rounded-full overflow-hidden">
                <div class="h-full bg-white rounded-full" style="width: <?= $score_moyen ?>%"></div>
            </div>
        </div>

        <!-- Taux d'acceptation -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-gray-500 text-sm">Taux d'acceptation</span>
                <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center text-xl">✅</div>
            </div>
            <div class="text-4xl font-bold text-emerald-600 mb-1"><?= $taux_acceptation ?>%</div>
            <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: <?= $taux_acceptation ?>%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Des candidatures aboutissent</p>
        </div>

        <!-- Taux d'entretien -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-gray-500 text-sm">Passent en entretien</span>
                <div class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center text-xl">📅</div>
            </div>
            <div class="text-4xl font-bold text-indigo-600 mb-1"><?= $taux_entretien ?>%</div>
            <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-500 rounded-full" style="width: <?= $taux_entretien ?>%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Des candidatures sélectionnées</p>
        </div>

        <!-- Taux de refus -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-gray-500 text-sm">Taux de refus</span>
                <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center text-xl">❌</div>
            </div>
            <div class="text-4xl font-bold text-red-500 mb-1"><?= $taux_refus ?>%</div>
            <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-red-400 rounded-full" style="width: <?= $taux_refus ?>%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Des candidatures refusées</p>
        </div>
    </div>

    <!-- Graphiques IA -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

        <!-- Distribution des scores — Camembert -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-800 mb-1 flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-indigo-500"></i>
                Distribution des scores IA
            </h3>
            <p class="text-xs text-gray-400 mb-4">Répartition par tranche de compatibilité</p>
            <div class="relative h-52 flex items-center justify-center">
                <canvas id="chartDistribution"></canvas>
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-700"><?= array_sum($dist_data) ?></div>
                        <div class="text-xs text-gray-400">total</div>
                    </div>
                </div>
            </div>
            <div class="mt-3 space-y-1.5">
                <?php
                $dist_colors_text = ['text-emerald-600','text-indigo-600','text-amber-600','text-red-500','text-gray-400'];
                $dist_colors_dot  = ['bg-emerald-500','bg-indigo-500','bg-amber-400','bg-red-400','bg-gray-300'];
                foreach ($dist_labels as $i => $lbl):
                ?>
                <div class="flex items-center justify-between text-xs">
                    <span class="flex items-center gap-1.5 text-gray-600">
                        <span class="w-2 h-2 rounded-full <?= $dist_colors_dot[$i] ?>"></span>
                        <?= $lbl ?>
                    </span>
                    <span class="font-bold <?= $dist_colors_text[$i] ?>"><?= $dist_data[$i] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Statuts candidatures — Barre -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-800 mb-1 flex items-center gap-2">
                <i class="fa-solid fa-chart-bar text-violet-500"></i>
                Entonnoir de recrutement
            </h3>
            <p class="text-xs text-gray-400 mb-4">Pipeline des candidatures par statut</p>
            <canvas id="chartStatuts" height="200"></canvas>

            <!-- Entonnoir visuel -->
            <div class="mt-4 space-y-2">
                <?php
                $entonnoir = [
                    ['En attente', $statut_data[0], 'bg-amber-400',   $total_candidatures],
                    ['Entretien',  $statut_data[1], 'bg-indigo-500',  $total_candidatures],
                    ['Accepté',    $statut_data[2], 'bg-emerald-500', $total_candidatures],
                    ['Refusé',     $statut_data[3], 'bg-red-400',     $total_candidatures],
                ];
                foreach ($entonnoir as [$lbl, $val, $color, $total]):
                    $pct = $total > 0 ? round(($val / $total) * 100) : 0;
                ?>
                <div>
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span><?= $lbl ?></span>
                        <span class="font-semibold"><?= $val ?> (<?= $pct ?>%)</span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full <?= $color ?> rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Évolution 7 jours -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-800 mb-1 flex items-center gap-2">
                <i class="fa-solid fa-chart-line text-emerald-500"></i>
                Activité — 7 derniers jours
            </h3>
            <p class="text-xs text-gray-400 mb-4">Nombre de nouvelles candidatures par jour</p>
            <?php if (empty($evolution_7j)): ?>
            <div class="flex items-center justify-center h-40 text-gray-300 flex-col gap-2">
                <i class="fa-solid fa-chart-line text-4xl"></i>
                <p class="text-sm">Aucune donnée</p>
            </div>
            <?php else: ?>
            <canvas id="chartEvolution" height="180"></canvas>
            <div class="mt-3 flex justify-between text-xs text-gray-400">
                <span>Total sur 7j : <strong class="text-indigo-600"><?= array_sum($data_7j) ?></strong></span>
                <span>Moy. : <strong class="text-indigo-600"><?= count($data_7j) > 0 ? round(array_sum($data_7j)/count($data_7j), 1) : 0 ?>/j</strong></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top offres + Top candidats IA -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Top offres par score IA -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-trophy text-amber-500"></i>
                Top offres — Meilleur matching IA
            </h3>
            <?php if (empty($top_offres_ia)): ?>
            <div class="text-center py-8 text-gray-300">
                <i class="fa-solid fa-robot text-4xl mb-2"></i>
                <p class="text-sm">Aucune analyse IA disponible</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($top_offres_ia as $i => $offre):
                    $medals = ['🥇','🥈','🥉','4️⃣','5️⃣'];
                    $score  = (int)$offre['score_moyen'];
                ?>
                <div class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition">
                    <span class="text-xl w-8 text-center flex-shrink-0"><?= $medals[$i] ?></span>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm truncate"><?= htmlspecialchars($offre['titre']) ?></p>
                        <p class="text-xs text-gray-400 flex items-center gap-2 mt-0.5">
                            <span><?= htmlspecialchars($offre['entreprise']) ?></span>
                            <span>·</span>
                            <span><?= $offre['nb_candidatures'] ?> candidature(s)</span>
                            <?php if ($offre['nb_acceptes'] > 0): ?>
                            <span>·</span>
                            <span class="text-emerald-600 font-medium"><?= $offre['nb_acceptes'] ?> accepté(s)</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <div class="w-16 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full <?= $score >= 75 ? 'bg-emerald-500' : ($score >= 55 ? 'bg-indigo-500' : 'bg-amber-400') ?>"
                                 style="width:<?= $score ?>%"></div>
                        </div>
                        <span class="text-sm font-bold <?= $score >= 75 ? 'text-emerald-600' : ($score >= 55 ? 'text-indigo-600' : 'text-amber-600') ?>">
                            <?= $score ?>%
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Top candidats par score IA -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-star text-indigo-500"></i>
                Top candidats — Meilleur profil IA
            </h3>
            <?php if (empty($top_candidats_ia)): ?>
            <div class="text-center py-8 text-gray-300">
                <i class="fa-solid fa-users text-4xl mb-2"></i>
                <p class="text-sm">Aucune analyse IA disponible</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php
                $gradients = ['from-indigo-500 to-violet-500','from-emerald-500 to-teal-500','from-amber-400 to-orange-500','from-pink-500 to-rose-500','from-violet-500 to-purple-500'];
                foreach ($top_candidats_ia as $i => $cand):
                    $score = (int)$cand['score_moyen'];
                    $grad  = $gradients[$i % count($gradients)];
                ?>
                <div class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition">
                    <div class="w-9 h-9 bg-gradient-to-br <?= $grad ?> rounded-xl flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                        <?= strtoupper(substr($cand['nom'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm truncate"><?= htmlspecialchars($cand['nom']) ?></p>
                        <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-2">
                            <span><?= $cand['nb_candidatures'] ?> candidature(s)</span>
                            <?php if ($cand['nb_acceptes'] > 0): ?>
                            <span>·</span>
                            <span class="text-emerald-600 font-medium"><?= $cand['nb_acceptes'] ?> accepté(s)</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <div class="text-center">
                            <div class="relative w-12 h-12">
                                <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                                    <circle cx="18" cy="18" r="15" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                                    <circle cx="18" cy="18" r="15" fill="none"
                                            stroke="<?= $score >= 75 ? '#10b981' : ($score >= 55 ? '#6366f1' : '#f59e0b') ?>"
                                            stroke-width="3" stroke-linecap="round"
                                            stroke-dasharray="<?= ($score / 100) * 94 ?> 94"/>
                                </svg>
                                <span class="absolute inset-0 flex items-center justify-center text-xs font-bold text-gray-700">
                                    <?= $score ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══ STATS GLOBALES (existantes) ══════════════════════════════════════ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">📊 Candidatures par statut</h3>
            <div class="space-y-3">
                <?php
                $statut_labels = [
                    'en_attente' => ['En attente', 'bg-amber-500'],
                    'entretien'  => ['Entretien',  'bg-indigo-500'],
                    'accepte'    => ['Accepté',    'bg-emerald-500'],
                    'refuse'     => ['Refusé',     'bg-red-500'],
                ];
                $max_val = max(array_values($candidatures_par_statut) + [1]);
                foreach ($statut_labels as $key => [$label, $color]):
                    $val = $candidatures_par_statut[$key] ?? 0;
                    $pct = $max_val > 0 ? ($val / $max_val * 100) : 0;
                ?>
                <div class="flex items-center gap-3">
                    <span class="w-24 text-sm text-gray-600"><?= $label ?></span>
                    <div class="flex-1 bg-gray-100 rounded-full h-6 overflow-hidden">
                        <div class="<?= $color ?> h-full rounded-full" style="width:<?= $pct ?>%">
                            <span class="text-white text-xs font-bold px-2 leading-6"><?= $val ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">📋 Offres par contrat</h3>
            <div class="space-y-3">
                <?php
                $contrat_colors = ['CDI'=>'bg-emerald-500','CDD'=>'bg-blue-500','Freelance'=>'bg-amber-500','Stage'=>'bg-purple-500'];
                $max_offres = max(array_values($offres_par_contrat) + [1]);
                foreach ($offres_par_contrat as $contrat => $nb):
                    $color = $contrat_colors[$contrat] ?? 'bg-gray-500';
                    $pct   = ($nb / $max_offres * 100);
                ?>
                <div class="flex items-center gap-3">
                    <span class="w-24 text-sm text-gray-600"><?= $contrat ?></span>
                    <div class="flex-1 bg-gray-100 rounded-full h-6 overflow-hidden">
                        <div class="<?= $color ?> h-full rounded-full" style="width:<?= $pct ?>%">
                            <span class="text-white text-xs font-bold px-2 leading-6"><?= $nb ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($offres_par_contrat)): ?>
                <p class="text-gray-400 text-center py-4">Aucune offre publiée</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TOP ENTREPRISES -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-8">
        <h3 class="text-lg font-bold text-gray-800 mb-4">🏆 Top 5 entreprises les plus actives</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-gray-100">
                    <tr>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Entreprise</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Offres</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Candidatures</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Taux conversion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($top_entreprises as $ent):
                        $conversion = $ent['nb_offres'] > 0 ? round($ent['nb_candidatures'] / $ent['nb_offres'], 1) : 0;
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-4 font-medium text-gray-800"><?= htmlspecialchars($ent['nom']) ?></td>
                        <td class="py-3 px-4 text-center text-gray-600"><?= $ent['nb_offres'] ?></td>
                        <td class="py-3 px-4 text-center"><span class="bg-indigo-100 text-indigo-700 px-2 py-1 rounded-full text-xs font-bold"><?= $ent['nb_candidatures'] ?></span></td>
                        <td class="py-3 px-4 text-center text-gray-600"><?= $conversion ?> cand/offre</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- GESTION UTILISATEURS -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <h3 class="text-lg font-bold text-gray-800">👥 Gestion des utilisateurs</h3>
            <form method="GET" class="flex gap-3">
                <select name="role" class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400">
                    <option value="tous">Tous les rôles</option>
                    <option value="entreprise" <?= $role_filter === 'entreprise' ? 'selected' : '' ?>>Entreprises</option>
                    <option value="candidat"   <?= $role_filter === 'candidat'   ? 'selected' : '' ?>>Candidats</option>
                </select>
                <input type="text" name="search_user" value="<?= htmlspecialchars($search_user) ?>"
                       placeholder="Rechercher..."
                       class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-400">
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-sm hover:bg-indigo-700 transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if ($role_filter !== 'tous' || $search_user): ?>
                <a href="dashboard.php" class="text-gray-500 hover:text-gray-700 px-3 py-2 text-sm">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                <?php endif; ?>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-gray-100">
                    <tr>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Utilisateur</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Rôle</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Statut</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Activité</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Inscription</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($utilisateurs as $user): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-gray-400 to-gray-600 rounded-lg flex items-center justify-center text-white text-xs font-bold">
                                    <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($user['nom']) ?></p>
                                    <p class="text-xs text-gray-400"><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center"><?= roleBadge($user['role']) ?></td>
                        <td class="py-3 px-4 text-center"><?= statutBadge((bool)$user['est_actif']) ?></td>
                        <td class="py-3 px-4 text-center text-xs text-gray-500">
                            <?= $user['role'] === 'entreprise' ? $user['nb_offres'].' offre(s)' : $user['nb_candidatures'].' cand.' ?>
                        </td>
                        <td class="py-3 px-4 text-center text-xs text-gray-500">
                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center justify-center gap-1">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="admin_action" value="<?= $user['est_actif'] ? 'suspendre' : 'activer' ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" title="<?= $user['est_actif'] ? 'Suspendre' : 'Activer' ?>"
                                            class="p-2 rounded-lg transition <?= $user['est_actif'] ? 'bg-red-100 hover:bg-red-200 text-red-600' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-600' ?>">
                                        <i class="fa-solid <?= $user['est_actif'] ? 'fa-ban' : 'fa-check' ?> text-xs"></i>
                                    </button>
                                </form>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="admin_action" value="changer_role">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <select name="nouveau_role" onchange="this.form.submit()"
                                            class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 focus:outline-none cursor-pointer">
                                        <option value="candidat"   <?= $user['role'] === 'candidat'   ? 'selected' : '' ?>>Candidat</option>
                                        <option value="entreprise" <?= $user['role'] === 'entreprise' ? 'selected' : '' ?>>Entreprise</option>
                                    </select>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($utilisateurs)): ?>
                    <tr><td colspan="6" class="py-8 text-center text-gray-400">Aucun utilisateur trouvé</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- DERNIÈRES CANDIDATURES -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">📝 Dernières candidatures</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-gray-100">
                    <tr>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Candidat</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Offre</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Entreprise</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Score IA</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Statut</th>
                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-400 uppercase">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($dernieres_candidatures as $cand):
                        $sc    = statutConfig($cand['statut'] ?? 'en_attente');
                        $score = (int)($cand['score_compatibilite'] ?? 0);
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-4 text-sm text-gray-800 font-medium"><?= htmlspecialchars($cand['candidat_nom']) ?></td>
                        <td class="py-3 px-4 text-sm text-gray-600"><?= htmlspecialchars($cand['offre_titre']) ?></td>
                        <td class="py-3 px-4 text-sm text-gray-600"><?= htmlspecialchars($cand['entreprise_nom']) ?></td>
                        <td class="py-3 px-4 text-center">
                            <?php if ($score > 0): ?>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold <?= scoreColorClass($score) ?>">
                                <?= $score ?>%
                            </span>
                            <?php else: ?>
                            <span class="text-xs text-gray-300 italic">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold <?= $sc['bg'] ?> <?= $sc['text'] ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $sc['dot'] ?>"></span>
                                <?= $sc['label'] ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center text-xs text-gray-500">
                            <?= date('d/m H:i', strtotime($cand['date_candidature'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ══ CHART.JS ══════════════════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
Chart.defaults.font.family = "'Inter', 'Arial', sans-serif";

// ─── 1. Camembert distribution des scores ──────────────────────────────────
const ctxDist = document.getElementById('chartDistribution');
if (ctxDist) {
    new Chart(ctxDist, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($dist_labels) ?>,
            datasets: [{
                data: <?= json_encode($dist_data) ?>,
                backgroundColor: ['#10b981','#6366f1','#f59e0b','#ef4444','#d1d5db'],
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 6,
            }]
        },
        options: {
            cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ` ${ctx.label} : ${ctx.raw} candidature(s)`
                    }
                }
            }
        }
    });
}

// ─── 2. Barres statuts ─────────────────────────────────────────────────────
const ctxStatuts = document.getElementById('chartStatuts');
if (ctxStatuts) {
    new Chart(ctxStatuts, {
        type: 'bar',
        data: {
            labels: ['En attente','Entretien','Accepté','Refusé'],
            datasets: [{
                data: <?= json_encode($statut_data) ?>,
                backgroundColor: ['#fbbf24','#6366f1','#10b981','#f87171'],
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } },
                    grid: { color: '#f3f4f6' }
                },
                x: {
                    ticks: { font: { size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });
}

// ─── 3. Courbe évolution 7 jours ───────────────────────────────────────────
const ctxEvo = document.getElementById('chartEvolution');
if (ctxEvo && <?= json_encode(!empty($evolution_7j)) ?>) {
    new Chart(ctxEvo, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels_7j) ?>,
            datasets: [{
                label: 'Candidatures',
                data: <?= json_encode($data_7j) ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.08)',
                borderWidth: 2.5,
                pointBackgroundColor: '#6366f1',
                pointRadius: 4,
                pointHoverRadius: 6,
                tension: 0.4,
                fill: true,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } },
                    grid: { color: '#f3f4f6' }
                },
                x: {
                    ticks: { font: { size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>