<?php
// entreprise/candidatures.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/helpers.php';
if ($_SESSION['user_role'] !== 'entreprise') {
    header("Location: ../candidat/dashboard.php");
    exit();
}

// ─── Traitement changement de statut ──────────────────────────────────────
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_statut') {
    $candidature_id = (int)($_POST['candidature_id'] ?? 0);
    $nouveau_statut = $_POST['statut'] ?? '';
    $statuts_valides = ['en_attente', 'accepte', 'refuse', 'entretien'];

    if ($candidature_id > 0 && in_array($nouveau_statut, $statuts_valides)) {

        // Vérifier que la candidature appartient à cette entreprise
        $stmt = $pdo->prepare("
            SELECT c.id, c.candidat_id, o.titre AS offre_titre, u.nom AS entreprise_nom
            FROM candidatures c
            JOIN offres_emploi o ON c.offre_id = o.id
            JOIN users u         ON u.id = o.entreprise_id
            WHERE c.id = ? AND o.entreprise_id = ?
        ");
        $stmt->execute([$candidature_id, $_SESSION['user_id']]);
        $cand_info = $stmt->fetch();

        if ($cand_info) {

            // ✅ 1. Mettre à jour le statut EN PREMIER
            $stmt = $pdo->prepare("UPDATE candidatures SET statut = ? WHERE id = ?");
            $stmt->execute([$nouveau_statut, $candidature_id]);

            // ✅ 2. Si entretien → rediriger vers la page d'invitation
            if ($nouveau_statut === 'entretien') {
                header("Location: inviter_entretien.php?candidature_id=$candidature_id");
                exit();
            }

            // ✅ 3. Notifications pour accepte / refuse
            if (in_array($nouveau_statut, ['accepte', 'refuse'])) {
                $titre_notif = $nouveau_statut === 'accepte'
                    ? "✅ Candidature acceptée !"
                    : "❌ Candidature refusée";

                $message_notif = $nouveau_statut === 'accepte'
                    ? "Félicitations ! Votre candidature pour <strong>{$cand_info['offre_titre']}</strong> chez <strong>{$cand_info['entreprise_nom']}</strong> a été acceptée."
                    : "Votre candidature pour <strong>{$cand_info['offre_titre']}</strong> chez <strong>{$cand_info['entreprise_nom']}</strong> n'a pas été retenue.";

                try {
                    $stmtNotif = $pdo->prepare("
                        INSERT INTO notifications (user_id, titre, message, type)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmtNotif->execute([
                        $cand_info['candidat_id'],
                        $titre_notif,
                        $message_notif,
                        $nouveau_statut
                    ]);
                } catch (\Exception $e) {
                    error_log("Notification error: " . $e->getMessage());
                }
            }

            $success_msg = 'Statut mis à jour avec succès.';

        } else {
            $error_msg = 'Action non autorisée.';
        }
    }
}

// ─── Filtre actif ──────────────────────────────────────────────────────────
$filtre_statut = $_GET['statut'] ?? 'tous';
$filtre_offre  = isset($_GET['offre_id']) ? (int)$_GET['offre_id'] : 0;
$search        = trim($_GET['search'] ?? '');

// ─── Récupérer les offres pour le filtre ──────────────────────────────────
$stmt = $pdo->prepare("
    SELECT id, titre 
    FROM offres_emploi 
    WHERE entreprise_id = ? 
    ORDER BY titre
");
$stmt->execute([$_SESSION['user_id']]);
$offres_filtre = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Requête principale ────────────────────────────────────────────────────
$where  = ["o.entreprise_id = ?"];
$params = [$_SESSION['user_id']];

if ($filtre_statut !== 'tous') {
    $where[]  = "c.statut = ?";
    $params[] = $filtre_statut;
}
if ($filtre_offre > 0) {
    $where[]  = "c.offre_id = ?";
    $params[] = $filtre_offre;
}
if ($search !== '') {
    $where[]  = "(u.nom LIKE ? OR u.email LIKE ? OR o.titre LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereSQL = implode(' AND ', $where);

// ✅ AJOUT : LEFT JOIN entretiens pour afficher les entretiens planifiés
$stmt = $pdo->prepare("
    SELECT c.*,
          c.lettre_motivation,
           o.titre        AS offre_titre,
           o.type_contrat AS offre_contrat,
           u.nom          AS candidat_nom,
           u.email        AS candidat_email,
           e.date_entretien,
           e.lieu,
           e.type_entretien,
           e.id           AS entretien_id
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users u          ON c.candidat_id = u.id
    LEFT JOIN entretiens e ON e.candidature_id = c.id
    WHERE $whereSQL
    ORDER BY c.date_candidature DESC
");
$stmt->execute($params);
$candidatures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Compter par statut pour les badges ───────────────────────────────────
$stmt2 = $pdo->prepare("
    SELECT c.statut, COUNT(*) as nb
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    WHERE o.entreprise_id = ?
    GROUP BY c.statut
");
$stmt2->execute([$_SESSION['user_id']]);
$counts_raw = $stmt2->fetchAll(PDO::FETCH_ASSOC);
$counts = ['tous' => 0, 'en_attente' => 0, 'entretien' => 0, 'accepte' => 0, 'refuse' => 0];
foreach ($counts_raw as $row) {
    $counts[$row['statut']] = (int)$row['nb'];
    $counts['tous'] += (int)$row['nb'];
}

// ─── Helpers ───────────────────────────────────────────────────────────────




$avatarColors = [
    'from-indigo-500 to-violet-500',
    'from-violet-500 to-purple-500',
    'from-emerald-500 to-teal-500',
    'from-pink-500 to-rose-500',
    'from-amber-400 to-orange-500',
];
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">

    <!-- EN-TÊTE -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <a href="dashboard.php" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h1 class="text-4xl font-bold text-gray-800">Candidatures reçues</h1>
            </div>
            <p class="text-gray-500 ml-8"><?= $counts['tous'] ?> candidature(s) au total</p>
        </div>
        <a href="analyse_ia.php"
           class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-7 py-3.5 rounded-2xl font-semibold flex items-center gap-2 hover:shadow-xl transition-all hover:scale-105 whitespace-nowrap">
            <i class="fa-solid fa-robot"></i> Analyse IA
        </a>
    </div>

    <!-- ALERTES -->
    <?php if ($success_msg): ?>
    <div id="alert-success"
         class="mb-6 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-4 rounded-2xl">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span class="font-medium"><?= htmlspecialchars($success_msg) ?></span>
        <button onclick="document.getElementById('alert-success').remove()"
                class="ml-auto text-emerald-500 hover:text-emerald-700">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="mb-6 flex items-center gap-3 bg-red-50 border border-red-200 text-red-600 px-5 py-4 rounded-2xl">
        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
        <span class="font-medium"><?= htmlspecialchars($error_msg) ?></span>
    </div>
    <?php endif; ?>

    <!-- STATS RAPIDES -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <?php
        $statsCards = [
            ['En attente', $counts['en_attente'], 'fa-clock',          'amber'],
            ['Entretiens', $counts['entretien'],  'fa-calendar-check', 'indigo'],
            ['Acceptés',   $counts['accepte'],    'fa-check-circle',   'emerald'],
            ['Refusés',    $counts['refuse'],      'fa-times-circle',   'red'],
        ];
        $statColors = [
            'amber'   => ['bg'=>'bg-amber-100',   'text'=>'text-amber-600',   'val'=>'text-amber-700'],
            'indigo'  => ['bg'=>'bg-indigo-100',  'text'=>'text-indigo-600',  'val'=>'text-indigo-700'],
            'emerald' => ['bg'=>'bg-emerald-100', 'text'=>'text-emerald-600', 'val'=>'text-emerald-700'],
            'red'     => ['bg'=>'bg-red-100',     'text'=>'text-red-500',     'val'=>'text-red-600'],
        ];
        foreach ($statsCards as [$label, $val, $icon, $color]):
            $c = $statColors[$color];
        ?>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 <?= $c['bg'] ?> rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fa-solid <?= $icon ?> <?= $c['text'] ?> text-xl"></i>
            </div>
            <div>
                <p class="text-xs text-gray-400"><?= $label ?></p>
                <p class="text-3xl font-bold <?= $c['val'] ?>"><?= $val ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- FILTRES -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 mb-6">
        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="text-xs font-medium text-gray-500 block mb-1.5">
                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Recherche
                </label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Nom, email, poste…"
                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-400 transition">
            </div>
            <div class="min-w-[180px]">
                <label class="text-xs font-medium text-gray-500 block mb-1.5">
                    <i class="fa-solid fa-briefcase mr-1"></i> Offre
                </label>
                <select name="offre_id"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-400 transition">
                    <option value="0">Toutes les offres</option>
                    <?php foreach ($offres_filtre as $of): ?>
                    <option value="<?= $of['id'] ?>" <?= $filtre_offre == $of['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($of['titre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1">
                <label class="text-xs font-medium text-gray-500 block mb-1.5">
                    <i class="fa-solid fa-filter mr-1"></i> Statut
                </label>
                <div class="flex flex-wrap gap-2">
                    <?php
                    $filtres = [
                        'tous'       => ['Tous',       $counts['tous'],       'gray'],
                        'en_attente' => ['En attente', $counts['en_attente'], 'amber'],
                        'entretien'  => ['Entretien',  $counts['entretien'],  'indigo'],
                        'accepte'    => ['Acceptés',   $counts['accepte'],    'emerald'],
                        'refuse'     => ['Refusés',    $counts['refuse'],      'red'],
                    ];
                    foreach ($filtres as $val => [$lbl, $nb, $col]):
                        $isActive = $filtre_statut === $val;
                        $activeCls = $isActive
                            ? "bg-indigo-600 text-white border-indigo-600"
                            : "bg-white text-gray-600 border-gray-200 hover:border-indigo-300 hover:text-indigo-600";
                    ?>
                    <a href="?statut=<?= $val ?><?= $filtre_offre ? '&offre_id='.$filtre_offre : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border text-sm font-medium transition <?= $activeCls ?>">
                        <?= $lbl ?>
                        <span class="<?= $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500' ?> text-xs px-1.5 py-0.5 rounded-full">
                            <?= $nb ?>
                        </span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit"
                    class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl font-medium text-sm hover:bg-indigo-700 transition flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass"></i> Filtrer
            </button>
            <?php if ($search || $filtre_offre || $filtre_statut !== 'tous'): ?>
            <a href="candidatures.php"
               class="text-gray-500 hover:text-gray-700 px-4 py-2.5 rounded-xl border border-gray-200 text-sm transition">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- TABLEAU -->
    <?php if (empty($candidatures)): ?>
    <div class="bg-white rounded-3xl p-16 text-center border border-dashed border-gray-200 shadow-sm">
        <div class="text-7xl mb-5">📭</div>
        <h3 class="text-2xl font-semibold text-gray-600 mb-2">Aucune candidature trouvée</h3>
        <p class="text-gray-400">
            <?= ($filtre_statut !== 'tous' || $search || $filtre_offre)
                ? 'Essayez de modifier vos filtres.'
                : 'Les candidatures apparaîtront ici dès que des candidats postuleront.' ?>
        </p>
        <?php if ($filtre_statut !== 'tous' || $search || $filtre_offre): ?>
        <a href="candidatures.php"
           class="mt-6 inline-block bg-indigo-600 text-white px-8 py-3 rounded-2xl font-medium hover:bg-indigo-700 transition">
            Voir toutes les candidatures
        </a>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-8 py-4 bg-gray-50 border-b border-gray-100">
            <p class="text-sm text-gray-500">
                <span class="font-semibold text-gray-700"><?= count($candidatures) ?></span> résultat(s)
            </p>
        </div>

        <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">Candidat</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">Offre</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">Date</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">Score IA</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">Statut</th>
                    <!-- ✅ NOUVELLE COLONNE ENTRETIEN -->
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">
                        <i class="fa-solid fa-calendar-check mr-1"></i>Entretien
                    </th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-400 uppercase tracking-wide">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($candidatures as $i => $cand):
                    // ✅ Gestion des NULL/vides → 'en_attente' par défaut
                    $statut_effectif = !empty($cand['statut']) ? $cand['statut'] : 'en_attente';
                    $sc   = statutConfig($statut_effectif);
                    $scr  = (int)($cand['score_compatibilite'] ?? 0);
                    $grad = $avatarColors[$i % count($avatarColors)];
                    $initiale = strtoupper(substr($cand['candidat_nom'] ?? '?', 0, 1));
                ?>
                <tr class="hover:bg-gray-50/70 transition" id="row-<?= $cand['id'] ?>">

                    <!-- Candidat -->
                    <td class="px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br <?= $grad ?> rounded-xl flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
                                <?= $initiale ?>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($cand['candidat_nom']) ?></p>
                                <p class="text-xs text-gray-400"><?= htmlspecialchars($cand['candidat_email']) ?></p>
                            </div>
                        </div>
                    </td>

                    <!-- Offre -->
                    <td class="px-6 py-5">
                        <p class="font-medium text-gray-700 text-sm"><?= htmlspecialchars($cand['offre_titre']) ?></p>
                        <?php if ($cand['offre_contrat']): ?>
                        <span class="text-xs bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded-full mt-1 inline-block">
                            <?= htmlspecialchars($cand['offre_contrat']) ?>
                        </span>
                        <?php endif; ?>
                    </td>

                    <!-- Date -->
                    <td class="px-6 py-5 text-sm text-gray-500 whitespace-nowrap">
                        <div><?= date('d/m/Y', strtotime($cand['date_candidature'])) ?></div>
                        <div class="text-xs text-gray-400"><?= date('H:i', strtotime($cand['date_candidature'])) ?></div>
                    </td>
                    

                    <!-- Score IA -->
                    <td class="px-6 py-5">
                        <?php if ($scr > 0): ?>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-sm font-bold <?= scoreColor($scr) ?>">
                            <?= $scr ?>%
                        </span>
                        <?php else: ?>
                        <span class="text-xs text-gray-400 italic">Non analysé</span>
                        <?php endif; ?>
                    </td>

                    <!-- Statut -->
                    <td class="px-6 py-5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold <?= $sc['bg'] ?> <?= $sc['text'] ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $sc['dot'] ?>"></span>
                            <?= $sc['label'] ?>
                        </span>
                    </td>

                    <!-- ✅ NOUVELLE CELLULE : Entretien -->
                    <td class="px-6 py-5">
                        <?php if (!empty($cand['date_entretien'])): ?>
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-1.5 text-sm font-semibold text-indigo-700">
                                    <i class="fa-solid fa-calendar-day text-indigo-400 text-xs"></i>
                                    <?= date('d/m/Y', strtotime($cand['date_entretien'])) ?>
                                </div>
                                <div class="text-xs text-gray-500 ml-5">
                                    <?= date('H:i', strtotime($cand['date_entretien'])) ?>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-gray-500 ml-5">
                                    <i class="fa-solid fa-location-dot text-gray-300"></i>
                                    <?= htmlspecialchars($cand['lieu']) ?>
                                    <span class="text-gray-300">•</span>
                                    <span class="bg-indigo-50 text-indigo-600 px-1.5 py-0.5 rounded text-[10px] font-medium">
                                        <?= htmlspecialchars($cand['type_entretien']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="text-xs text-gray-400 italic">Non planifié</span>
                        <?php endif; ?>
                    </td>

                    <!-- ✅ Actions -->
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2 flex-wrap">

                            <!-- Voir détail -->
                            <button onclick="openModal(<?= htmlspecialchars(json_encode($cand)) ?>)"
                                    class="p-2.5 bg-gray-100 hover:bg-indigo-100 text-gray-500 hover:text-indigo-600 rounded-xl transition"
                                    title="Voir le détail">
                                <i class="fa-solid fa-eye text-sm"></i>
                            </button>

                            <!-- ✅ Boutons selon statut (avec gestion NULL) -->
                            <?php if (empty($cand['statut']) || $cand['statut'] === 'en_attente'): ?>
                                <!-- Inviter à entretien -->
                                <form method="POST" action="candidatures.php">
                                    <input type="hidden" name="action" value="update_statut">
                                    <input type="hidden" name="candidature_id" value="<?= $cand['id'] ?>">
                                    <input type="hidden" name="statut" value="entretien">
                                    <button type="submit"
                                            title="Inviter à un entretien"
                                            class="p-2.5 bg-indigo-100 hover:bg-indigo-200 text-indigo-600 rounded-xl transition">
                                        <i class="fa-solid fa-calendar-check text-sm"></i>
                                    </button>
                                </form>

                            <?php elseif ($cand['statut'] === 'entretien'): ?>
                                <!-- Modifier entretien -->
                                <a href="inviter_entretien.php?candidature_id=<?= $cand['id'] ?>"
                                   class="p-2.5 bg-indigo-100 hover:bg-indigo-200 text-indigo-600 rounded-xl transition"
                                   title="Modifier l'entretien">
                                    <i class="fa-solid fa-calendar-pen text-sm"></i>
                                </a>
                                <!-- Accepter -->
                                <form method="POST" action="candidatures.php" onsubmit="return confirm('Accepter ce candidat ?')">
                                    <input type="hidden" name="action" value="update_statut">
                                    <input type="hidden" name="candidature_id" value="<?= $cand['id'] ?>">
                                    <input type="hidden" name="statut" value="accepte">
                                    <button type="submit" title="Accepter"
                                            class="p-2.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-600 rounded-xl transition">
                                        <i class="fa-solid fa-check text-sm"></i>
                                    </button>
                                </form>
                                <!-- Refuser -->
                                <form method="POST" action="candidatures.php" onsubmit="return confirm('Refuser ce candidat ?')">
                                    <input type="hidden" name="action" value="update_statut">
                                    <input type="hidden" name="candidature_id" value="<?= $cand['id'] ?>">
                                    <input type="hidden" name="statut" value="refuse">
                                    <button type="submit" title="Refuser"
                                            class="p-2.5 bg-red-100 hover:bg-red-200 text-red-500 rounded-xl transition">
                                        <i class="fa-solid fa-xmark text-sm"></i>
                                    </button>
                                </form>

                            <?php elseif (in_array($cand['statut'], ['accepte', 'refuse'])): ?>
                                <!-- Remettre en attente -->
                                <form method="POST" action="candidatures.php" onsubmit="return confirm('Remettre en attente ?')">
                                    <input type="hidden" name="action" value="update_statut">
                                    <input type="hidden" name="candidature_id" value="<?= $cand['id'] ?>">
                                    <input type="hidden" name="statut" value="en_attente">
                                    <button type="submit" title="Remettre en attente"
                                            class="p-2.5 bg-amber-100 hover:bg-amber-200 text-amber-600 rounded-xl transition">
                                        <i class="fa-solid fa-rotate-left text-sm"></i>
                                    </button>
                                </form>
                            <?php endif; ?>

                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- ══ MODAL ══════════════════════════════════════════════════════════════ -->
<div id="modal-overlay"
     class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4"
     onclick="closeModal(event)">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto"
         onclick="event.stopPropagation()">

        <div class="flex items-center justify-between p-7 border-b border-gray-100">
            <h2 class="text-xl font-bold text-gray-800">Détail de la candidature</h2>
            <button onclick="closeModal()"
                    class="w-9 h-9 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center text-gray-500 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-7 space-y-6">

            <!-- Candidat -->
            <div class="flex items-center gap-4">
                <div id="modal-avatar"
                     class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-violet-500 rounded-2xl flex items-center justify-center text-white text-2xl font-bold flex-shrink-0">
                </div>
                <div>
                    <h3 id="modal-nom" class="text-2xl font-bold text-gray-800"></h3>
                    <p id="modal-email" class="text-gray-500 text-sm"></p>
                </div>
            </div>

            <!-- Offre -->
            <div class="bg-indigo-50 rounded-2xl p-5">
                <p class="text-xs font-semibold text-indigo-400 uppercase tracking-wide mb-1">Offre postulée</p>
                <p id="modal-offre" class="font-semibold text-indigo-800 text-lg"></p>
                <p id="modal-contrat" class="text-indigo-500 text-sm mt-0.5"></p>
            </div>

            <!-- Score + Statut -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gray-50 rounded-2xl p-5 text-center">
                    <p class="text-xs text-gray-400 mb-2">Score IA</p>
                    <p id="modal-score" class="text-4xl font-bold text-indigo-600"></p>
                </div>
                <div class="bg-gray-50 rounded-2xl p-5 text-center">
                    <p class="text-xs text-gray-400 mb-2">Statut actuel</p>
                    <div id="modal-statut" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-semibold"></div>
                </div>
            </div>

            <!-- Date -->
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <i class="fa-solid fa-calendar text-gray-300"></i>
                <span>Candidature reçue le <strong id="modal-date" class="text-gray-700"></strong></span>
            </div>

            <!-- ✅ Actions selon le statut -->
            <div id="modal-actions-container">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Actions disponibles</p>
                <div id="modal-actions" class="space-y-2"></div>
            </div>

        </div>
                    <!-- Lettre de motivation -->
            <div id="modal-lettre-section" class="hidden">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">
                    <i class="fa-solid fa-envelope-open-text mr-1 text-violet-400"></i>Lettre de motivation
                </p>
                <div id="modal-lettre"
                     class="bg-gray-50 border border-gray-200 rounded-2xl p-5 text-sm text-gray-700 leading-relaxed whitespace-pre-wrap max-h-64 overflow-y-auto font-mono">
                </div>
            </div>
    </div>
</div>

<script>
const statutConfigs = {
    en_attente: { label: 'En attente', bg: 'bg-amber-100',   text: 'text-amber-700',  dot: 'bg-amber-400'   },
    entretien:  { label: 'Entretien',  bg: 'bg-indigo-100',  text: 'text-indigo-700', dot: 'bg-indigo-400'  },
    accepte:    { label: 'Accepté',    bg: 'bg-emerald-100', text: 'text-emerald-700',dot: 'bg-emerald-400' },
    refuse:     { label: 'Refusé',     bg: 'bg-red-100',     text: 'text-red-600',    dot: 'bg-red-400'     },
};

function openModal(cand) {
    // ✅ Gestion NULL dans le modal aussi
    const statutEffectif = cand.statut || 'en_attente';
    
    document.getElementById('modal-avatar').textContent  = (cand.candidat_nom || '?').charAt(0).toUpperCase();
    document.getElementById('modal-nom').textContent     = cand.candidat_nom   || '—';
    document.getElementById('modal-email').textContent   = cand.candidat_email || '—';
    document.getElementById('modal-offre').textContent   = cand.offre_titre    || '—';
    document.getElementById('modal-contrat').textContent = cand.offre_contrat ? '📄 ' + cand.offre_contrat : '';

    const score   = parseInt(cand.score_compatibilite) || 0;
    const scoreEl = document.getElementById('modal-score');
    scoreEl.textContent = score > 0 ? score + '%' : '—';
    scoreEl.className   = score >= 80 ? 'text-4xl font-bold text-emerald-600'
                        : score >= 60 ? 'text-4xl font-bold text-indigo-600'
                        : score >= 40 ? 'text-4xl font-bold text-amber-500'
                        :               'text-4xl font-bold text-red-500';

    const sc = statutConfigs[statutEffectif] || statutConfigs['en_attente'];
    const statutEl = document.getElementById('modal-statut');
    statutEl.className = `inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-semibold ${sc.bg} ${sc.text}`;
    statutEl.innerHTML = `<span class="w-2 h-2 rounded-full ${sc.dot}"></span>${sc.label}`;

    document.getElementById('modal-date').textContent = cand.date_candidature
        ? new Date(cand.date_candidature).toLocaleDateString('fr-FR', {day:'2-digit', month:'long', year:'numeric'})
        : '—';
    // Lettre de motivation
    const lettreSection = document.getElementById('modal-lettre-section');
    if (cand.lettre_motivation && cand.lettre_motivation.trim() !== '') {
        document.getElementById('modal-lettre').textContent = cand.lettre_motivation;
        lettreSection.classList.remove('hidden');
    } else {
        lettreSection.classList.add('hidden');
    }
 
    // ✅ Actions dynamiques selon le statut (avec gestion NULL)
    const actionsEl = document.getElementById('modal-actions');
    actionsEl.innerHTML = '';

    if (statutEffectif === 'en_attente') {
        // Inviter à entretien
        actionsEl.innerHTML += formBtn(cand.id, 'entretien',
            'fa-calendar-check', 'bg-indigo-600 text-white hover:bg-indigo-700',
            'Inviter à un entretien');
        // Accepter directement
        actionsEl.innerHTML += formBtn(cand.id, 'accepte',
            'fa-check', 'bg-emerald-500 text-white hover:bg-emerald-600',
            'Accepter directement');
        // Refuser
        actionsEl.innerHTML += formBtn(cand.id, 'refuse',
            'fa-xmark', 'bg-red-500 text-white hover:bg-red-600',
            'Refuser');

    } else if (statutEffectif === 'entretien') {
        // Lien modifier entretien
        actionsEl.innerHTML += `
            <a href="inviter_entretien.php?candidature_id=${cand.id}"
               class="w-full flex items-center gap-2 px-4 py-3 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-semibold text-sm transition">
                <i class="fa-solid fa-calendar-pen"></i> Modifier l'entretien
            </a>`;
        // Décision finale
        actionsEl.innerHTML += `<p class="text-xs text-gray-400 font-semibold uppercase mt-3 mb-2">Décision finale</p>`;
        actionsEl.innerHTML += formBtn(cand.id, 'accepte',
            'fa-check', 'bg-emerald-600 text-white hover:bg-emerald-700',
            '✅ Accepter ce candidat', "Accepter ce candidat ?");
        actionsEl.innerHTML += formBtn(cand.id, 'refuse',
            'fa-xmark', 'bg-red-500 text-white hover:bg-red-600',
            '❌ Refuser ce candidat', "Refuser ce candidat ?");

    } else if (statutEffectif === 'accepte') {
        actionsEl.innerHTML += `<div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm font-medium text-center">
            ✅ Ce candidat a été accepté</div>`;
        actionsEl.innerHTML += formBtn(cand.id, 'en_attente',
            'fa-rotate-left', 'bg-gray-100 text-gray-600 hover:bg-gray-200',
            'Remettre en attente');

    } else if (statutEffectif === 'refuse') {
        actionsEl.innerHTML += `<div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-600 text-sm font-medium text-center">
            ❌ Ce candidat a été refusé</div>`;
        actionsEl.innerHTML += formBtn(cand.id, 'en_attente',
            'fa-rotate-left', 'bg-gray-100 text-gray-600 hover:bg-gray-200',
            'Remettre en attente');
    }

    const overlay = document.getElementById('modal-overlay');
    overlay.classList.remove('hidden');
    overlay.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

// ✅ Helper pour générer un bouton form
function formBtn(id, statut, icon, cls, label, confirm = '') {
    const onsubmit = confirm ? `onsubmit="return window.confirm('${confirm}')"` : '';
    return `
       <form method="POST" action="candidatures.php" ${onsubmit}>
            <input type="hidden" name="action" value="update_statut">
            <input type="hidden" name="candidature_id" value="${id}">
            <input type="hidden" name="statut" value="${statut}">
            <button type="submit"
                    class="w-full flex items-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold transition ${cls}">
                <i class="fa-solid ${icon}"></i> ${label}
            </button>
        </form>`;
}

function closeModal(e) {
    if (e && e.target !== document.getElementById('modal-overlay')) return;
    document.getElementById('modal-overlay').classList.add('hidden');
    document.getElementById('modal-overlay').classList.remove('flex');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.getElementById('modal-overlay').classList.add('hidden');
        document.getElementById('modal-overlay').classList.remove('flex');
        document.body.style.overflow = '';
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>