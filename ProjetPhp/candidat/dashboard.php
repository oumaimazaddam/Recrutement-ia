<?php
// candidat/dashboard.php
require_once __DIR__ . '/../includes/header.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Statistiques du candidat
$stmt = $pdo->prepare("SELECT COUNT(*) as total_candidatures FROM candidatures WHERE candidat_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_candidatures = $stmt->fetch()['total_candidatures'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_offres FROM offres_emploi");
$stmt->execute();
$total_offres = $stmt->fetch()['total_offres'];

// Récupérer le CV + profil du candidat
$stmt = $pdo->prepare("SELECT cv_path, titre, competences FROM profils_candidats WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();
$cv_path = $profil['cv_path'] ?? null;

// Dernières candidatures réelles
$stmt = $pdo->prepare("
    SELECT c.statut, c.date_candidature, c.score_compatibilite,
           o.titre as offre_titre,
           u.nom as nom_entreprise
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users u ON o.entreprise_id = u.id
    WHERE c.candidat_id = ?
    ORDER BY c.date_candidature DESC
    LIMIT 3
");
$stmt->execute([$_SESSION['user_id']]);
$dernieres_candidatures = $stmt->fetchAll();

// Dernières offres disponibles
$stmt = $pdo->prepare("
    SELECT o.*, u.nom as nom_entreprise
    FROM offres_emploi o
    JOIN users u ON o.entreprise_id = u.id
    ORDER BY o.date_publication DESC
    LIMIT 4
");
$stmt->execute();
$offres_recentes = $stmt->fetchAll();

// IDs des offres où le candidat a déjà postulé
$stmt = $pdo->prepare("SELECT offre_id FROM candidatures WHERE candidat_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$offres_postulees = array_column($stmt->fetchAll(), 'offre_id');

// ✅ Notifications — NE PAS marquer comme lues ici
$stmt = $pdo->prepare("
    SELECT * FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Compter AVANT de marquer comme lues
$nb_non_lues = count(array_filter($notifications, fn($n) => $n['lu'] == 0));

// ❌ SUPPRIMÉ : ne plus marquer comme lues au chargement
// Le marquage se fait via JS après que l'utilisateur voit les notifications
?>

<div class="max-w-7xl mx-auto">

    <!-- Header du dashboard -->
    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">Bonjour, <?= htmlspecialchars($_SESSION['user_nom']) ?> 👋</h1>
            <p class="text-gray-600 mt-2 text-lg">Trouvez votre prochain challenge avec l'IA</p>
        </div>
        <a href="../pages/cv/upload.php"
           class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white px-8 py-4 rounded-2xl font-semibold flex items-center gap-3 hover:shadow-xl transition-all hover:scale-105">
            <i class="fa-solid fa-upload"></i>
            Déposer mon CV
        </a>
    </div>

    <!-- Statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Candidatures envoyées</p>
                    <p class="text-5xl font-bold text-emerald-600 mt-2"><?= $total_candidatures ?></p>
                </div>
                <div class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center text-4xl">📤</div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Offres disponibles</p>
                    <p class="text-5xl font-bold text-indigo-600 mt-2"><?= $total_offres ?></p>
                </div>
                <div class="w-16 h-16 bg-indigo-100 rounded-2xl flex items-center justify-center text-4xl">🔎</div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Score de matching</p>
                    <p class="text-5xl font-bold text-violet-600 mt-2">92%</p>
                </div>
                <div class="w-16 h-16 bg-violet-100 rounded-2xl flex items-center justify-center text-4xl">🤖</div>
            </div>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- Offres récentes -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-8 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fa-solid fa-fire text-orange-500"></i>
                    Offres récentes pour vous
                </h2>
                <a href="../pages/offres.php" class="text-indigo-600 hover:text-indigo-700 font-medium flex items-center gap-1">
                    Voir toutes <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <?php if (empty($offres_recentes)): ?>
                <div class="text-center py-16 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
                    <i class="fa-solid fa-briefcase text-7xl mb-6 opacity-30"></i>
                    <p class="text-xl mb-2">Aucune offre disponible</p>
                    <p class="text-sm">Revenez bientôt !</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($offres_recentes as $offre):
                        $deja_postule = in_array($offre['id'], $offres_postulees);
                    ?>
                    <div class="p-5 border border-gray-100 rounded-2xl hover:border-indigo-200 hover:shadow-sm transition">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1 min-w-0 pr-3">
                                <h3 class="font-semibold text-gray-800 truncate">
                                    <?= htmlspecialchars($offre['titre']) ?>
                                </h3>
                                <p class="text-indigo-600 text-sm mt-0.5">
                                    <i class="fa-solid fa-building mr-1"></i>
                                    <?= htmlspecialchars($offre['nom_entreprise']) ?>
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-2 flex-shrink-0">
                                <span class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-medium rounded-full">
                                    <?= htmlspecialchars($offre['type_contrat'] ?? 'CDI') ?>
                                </span>
                                <?php if (!empty($offre['salaire_min'])): ?>
                                    <span class="text-xs text-gray-500">
                                        <i class="fa-solid fa-money-bill-wave text-emerald-400 mr-1"></i>
                                        <?= number_format($offre['salaire_min']) ?> TND
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p class="text-gray-500 text-sm line-clamp-2 mb-4">
                            <?= htmlspecialchars(substr($offre['description'] ?? '', 0, 120)) ?>...
                        </p>

                        <div class="flex gap-3">
                            <?php if ($deja_postule): ?>
                                <button disabled
                                        class="flex-1 bg-gray-100 text-gray-400 py-2.5 rounded-xl text-sm font-medium cursor-not-allowed flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-check"></i> Déjà postulé
                                </button>
                            <?php else: ?>
                                <form method="POST" action="../pages/offre/postuler.php" class="flex-1">
                                    <input type="hidden" name="offre_id" value="<?= $offre['id'] ?>">
                                    <button type="submit"
                                            class="w-full bg-indigo-600 text-white py-2.5 rounded-xl text-sm font-medium hover:bg-indigo-700 transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-paper-plane"></i> Postuler
                                    </button>
                                </form>
                            <?php endif; ?>
                            <a href="../pages/offres.php"
                               class="px-4 py-2.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:border-indigo-300 hover:text-indigo-600 transition flex items-center gap-1">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <a href="../pages/offres.php"
                   class="mt-6 block w-full text-center border border-gray-200 hover:border-indigo-400 text-gray-600 hover:text-indigo-600 font-medium py-3 rounded-2xl transition text-sm">
                    <i class="fa-solid fa-briefcase mr-1"></i>
                    Voir toutes les offres (<?= $total_offres ?>)
                </a>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-5 space-y-8">

            <!-- Mon Profil -->
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <h3 class="font-semibold text-xl mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-user-circle text-emerald-500"></i>
                    Mon Profil
                </h3>
                <div class="flex items-center gap-4 mb-4">
                    <div class="w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-2xl flex items-center justify-center text-4xl text-white">
                        👤
                    </div>
                    <div>
                        <p class="font-semibold text-lg"><?= htmlspecialchars($_SESSION['user_nom']) ?></p>
                        <?php if (!empty($profil['titre'])): ?>
                            <p class="text-indigo-600 text-sm font-medium"><?= htmlspecialchars($profil['titre']) ?></p>
                        <?php else: ?>
                            <p class="text-gray-400 text-sm">Poste non renseigné</p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($profil['competences'])): ?>
                    <div class="flex flex-wrap gap-2 mb-4">
                        <?php foreach (array_slice(explode(',', $profil['competences']), 0, 4) as $comp): ?>
                            <?php $comp = trim($comp); if ($comp): ?>
                                <span class="px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-xs font-medium">
                                    <?= htmlspecialchars($comp) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if (count(explode(',', $profil['competences'])) > 4): ?>
                            <span class="px-3 py-1 bg-gray-100 text-gray-500 rounded-full text-xs">
                                +<?= count(explode(',', $profil['competences'])) - 4 ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <a href="../pages/profil/edit.php"
                   class="block w-full text-center border border-gray-300 hover:border-emerald-500 text-gray-700 hover:text-emerald-600 font-medium py-3 rounded-2xl transition">
                    Compléter / Modifier mon profil
                </a>
            </div>

            <!-- ✅ Notifications corrigées -->
            <?php if (!empty($notifications)): ?>
            <div class="bg-white rounded-3xl p-8 shadow-sm" id="notifications">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-semibold text-xl flex items-center gap-2">
                        <i class="fa-solid fa-bell text-amber-500"></i>
                        Notifications
                        <?php if ($nb_non_lues > 0): ?>
                            <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full" id="badge-notifs">
                                <?= $nb_non_lues ?>
                            </span>
                        <?php endif; ?>
                    </h3>
                    <?php if ($nb_non_lues > 0): ?>
                        <span class="text-xs text-gray-400" id="txt-non-lues">
                            <?= $nb_non_lues ?> non lue(s)
                        </span>
                    <?php endif; ?>
                </div>

                <div class="space-y-3">
                    <?php foreach ($notifications as $notif):
                        $config = match($notif['type']) {
                            'entretien' => ['bg'=>'bg-indigo-50', 'border'=>'border-indigo-200', 'icon'=>'fa-calendar-check','color'=>'text-indigo-500'],
                            'accepte'   => ['bg'=>'bg-emerald-50','border'=>'border-emerald-200','icon'=>'fa-check-circle',  'color'=>'text-emerald-500'],
                            'refuse'    => ['bg'=>'bg-red-50',    'border'=>'border-red-200',    'icon'=>'fa-times-circle',  'color'=>'text-red-400'],
                            default     => ['bg'=>'bg-gray-50',   'border'=>'border-gray-200',   'icon'=>'fa-info-circle',   'color'=>'text-gray-400'],
                        };
                        $diff = time() - strtotime($notif['created_at']);
                        if ($diff < 60)        $temps = "À l'instant";
                        elseif ($diff < 3600)  $temps = "Il y a " . floor($diff/60) . " min";
                        elseif ($diff < 86400) $temps = "Il y a " . floor($diff/3600) . "h";
                        else                   $temps = date('d/m/Y', strtotime($notif['created_at']));
                    ?>
                    <div class="p-4 <?= $config['bg'] ?> border <?= $config['border'] ?> rounded-2xl
                                    <?= !$notif['lu'] ? 'ring-2 ring-offset-1 ring-amber-300' : 'opacity-70' ?>
                                    transition-all duration-500">
                        <div class="flex items-start gap-3">
                            <i class="fa-solid <?= $config['icon'] ?> <?= $config['color'] ?> text-xl flex-shrink-0 mt-0.5"></i>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-800 text-sm flex items-center gap-2">
                                    <?= htmlspecialchars($notif['titre']) ?>
                                    <?php if (!$notif['lu']): ?>
                                        <span class="inline-block w-2 h-2 bg-red-500 rounded-full flex-shrink-0 notif-dot"></span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-gray-600 text-sm mt-1 leading-relaxed">
                                    <?= $notif['message'] ?>
                                </p>
                                <p class="text-gray-400 text-xs mt-2">
                                    <i class="fa-solid fa-clock mr-1"></i><?= $temps ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Mon CV -->
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <h3 class="font-semibold text-xl mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-red-500"></i>
                    Mon CV
                </h3>
                <?php if ($cv_path): ?>
                    <div class="flex items-center gap-4 p-4 bg-gray-50 rounded-2xl mb-4">
                        <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-file-pdf text-red-500 text-2xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-800 truncate"><?= htmlspecialchars(basename($cv_path)) ?></p>
                            <p class="text-sm text-emerald-600">✅ CV déposé</p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <a href="../<?= htmlspecialchars($cv_path) ?>" target="_blank"
                           class="flex-1 text-center bg-indigo-600 text-white py-3 rounded-2xl font-medium hover:bg-indigo-700 transition">
                            <i class="fa-solid fa-eye mr-1"></i> Voir
                        </a>
                        <a href="../pages/cv/upload.php"
                           class="flex-1 text-center border border-gray-300 text-gray-700 py-3 rounded-2xl font-medium hover:border-emerald-500 hover:text-emerald-600 transition">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Remplacer
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-6 text-gray-400">
                        <i class="fa-solid fa-file-circle-xmark text-5xl mb-3 opacity-40"></i>
                        <p class="text-sm mb-4">Aucun CV déposé pour le moment</p>
                        <a href="../pages/cv/upload.php"
                           class="inline-block bg-emerald-600 text-white px-6 py-3 rounded-2xl font-medium hover:bg-emerald-700 transition">
                            <i class="fa-solid fa-upload mr-2"></i> Déposer mon CV
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mes Candidatures -->
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-semibold text-xl flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane text-indigo-500"></i>
                        Mes candidatures
                    </h3>
                    <a href="../pages/candidatures/suivi.php"
                       class="text-indigo-600 text-sm font-medium hover:underline flex items-center gap-1">
                        Voir tout <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                <?php if (empty($dernieres_candidatures)): ?>
                    <div class="text-center py-8 text-gray-400">
                        <i class="fa-solid fa-paper-plane text-4xl mb-3 opacity-30"></i>
                        <p class="text-sm mb-4">Aucune candidature pour le moment</p>
                        <a href="../pages/offres.php"
                           class="inline-block text-indigo-600 text-sm font-medium hover:underline">
                            Voir les offres →
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($dernieres_candidatures as $c):
                            $badge = match($c['statut']) {
                                'accepte' => ['bg-emerald-100','text-emerald-700','bg-emerald-500','✅ Acceptée'],
                                'refuse'  => ['bg-red-100',    'text-red-600',    'bg-red-500',    '❌ Refusée'],
                                default   => ['bg-amber-100',  'text-amber-700',  'bg-amber-400',  '⏳ En attente'],
                            };
                            $diff = time() - strtotime($c['date_candidature']);
                            if ($diff < 86400)       $temps = "Aujourd'hui";
                            elseif ($diff < 172800)  $temps = "Il y a 1 jour";
                            elseif ($diff < 604800)  $temps = "Il y a " . floor($diff/86400) . " jours";
                            elseif ($diff < 2592000) $temps = "Il y a " . floor($diff/604800) . " semaine(s)";
                            else                     $temps = date('d/m/Y', strtotime($c['date_candidature']));
                        ?>
                        <div class="p-4 bg-gray-50 rounded-2xl hover:bg-gray-100 transition">
                            <div class="flex justify-between items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-gray-800 truncate">
                                        <?= htmlspecialchars($c['offre_titre']) ?>
                                    </p>
                                    <p class="text-sm text-gray-500 mt-0.5">
                                        <i class="fa-solid fa-building mr-1 text-xs"></i>
                                        <?= htmlspecialchars($c['nom_entreprise']) ?>
                                        <span class="mx-1">•</span><?= $temps ?>
                                    </p>
                                </div>
                                <span class="px-3 py-1 text-xs font-semibold <?= $badge[0] ?> <?= $badge[1] ?> rounded-full flex items-center gap-1.5 flex-shrink-0">
                                    <span class="w-1.5 h-1.5 <?= $badge[2] ?> rounded-full"></span>
                                    <?= $badge[3] ?>
                                </span>
                            </div>
                            <?php if ($c['score_compatibilite'] > 0): ?>
                            <div class="mt-3 flex items-center gap-2">
                                <div class="flex-1 bg-gray-200 rounded-full h-1.5">
                                    <div class="h-1.5 rounded-full <?= $c['score_compatibilite'] >= 70 ? 'bg-emerald-500' : ($c['score_compatibilite'] >= 40 ? 'bg-amber-400' : 'bg-red-400') ?>"
                                         style="width: <?= $c['score_compatibilite'] ?>%"></div>
                                </div>
                                <span class="text-xs font-medium text-gray-500"><?= $c['score_compatibilite'] ?>% match</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <a href="../pages/candidatures/suivi.php"
                       class="mt-4 block w-full text-center border border-gray-200 hover:border-indigo-400 text-gray-600 hover:text-indigo-600 font-medium py-3 rounded-2xl transition text-sm">
                        <i class="fa-solid fa-list mr-1"></i> Voir toutes mes candidatures
                    </a>
                <?php endif; ?>
            </div>

            <!-- IA Analyse -->
            <div class="bg-gradient-to-br from-violet-600 to-indigo-700 text-white rounded-3xl p-8 shadow-lg">
                <div class="flex items-center gap-4 mb-4">
                    <div class="text-5xl">🤖</div>
                    <div>
                        <h3 class="text-2xl font-semibold">Analyse IA</h3>
                        <p class="text-violet-200">Conseils personnalisés</p>
                    </div>
                </div>
                <p class="opacity-90 leading-relaxed text-sm mb-6">
                    Notre IA analyse votre profil, détecte vos points forts,
                    vos lacunes et vous donne des conseils concrets pour booster
                    vos chances de recrutement.
                </p>
                <div class="space-y-2 mb-6">
                    <div class="flex items-center gap-2 text-sm text-violet-100">
                        <i class="fa-solid fa-check-circle text-violet-300"></i> Score global de votre profil
                    </div>
                    <div class="flex items-center gap-2 text-sm text-violet-100">
                        <i class="fa-solid fa-check-circle text-violet-300"></i> Points forts & axes d'amélioration
                    </div>
                    <div class="flex items-center gap-2 text-sm text-violet-100">
                        <i class="fa-solid fa-check-circle text-violet-300"></i> Compétences manquantes sur le marché
                    </div>
                    <div class="flex items-center gap-2 text-sm text-violet-100">
                        <i class="fa-solid fa-check-circle text-violet-300"></i> Conseils et prochaine étape prioritaire
                    </div>
                </div>

                <?php if (!empty($profil['titre']) || !empty($profil['competences'])): ?>
                    <a href="../pages/ia/analyse_profil.php"
                       class="block w-full text-center bg-white text-violet-700 font-semibold py-4 rounded-2xl hover:bg-violet-50 transition">
                        <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Analyser mon profil
                    </a>
                <?php else: ?>
                    <div class="bg-white/20 rounded-2xl p-4 mb-4 text-sm text-violet-100">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Complétez d'abord votre profil pour activer l'analyse.
                    </div>
                    <a href="../pages/profil/edit.php"
                       class="block w-full text-center bg-white text-violet-700 font-semibold py-4 rounded-2xl hover:bg-violet-50 transition">
                        <i class="fa-solid fa-user-pen mr-2"></i> Compléter mon profil
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- ✅ Script notifications : scroll + marquage lu après 2 secondes -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const notifBlock = document.getElementById('notifications');
    if (!notifBlock) return;

    // Scroll automatique si #notifications dans l'URL
    if (window.location.hash === '#notifications') {
        setTimeout(() => {
            notifBlock.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 300);
    }

    // Marquer comme lues quand le bloc devient visible
    let dejaMarque = false;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !dejaMarque) {
                dejaMarque = true;

                // Attendre 2 secondes que l'utilisateur les voie
                setTimeout(() => {
                    fetch('../api/marquer_notifs_lues.php', { method: 'POST' })
                        .then(() => {
                            // Supprimer visuellement les indicateurs non lus
                            document.querySelectorAll('.notif-dot').forEach(dot => dot.remove());
                            document.querySelectorAll('[class*="ring-amber"]').forEach(el => {
                                el.classList.remove('ring-2', 'ring-offset-1', 'ring-amber-300');
                                el.classList.add('opacity-70');
                            });

                            // Masquer badge et compteur
                            const badge = document.getElementById('badge-notifs');
                            const txt   = document.getElementById('txt-non-lues');
                            if (badge) badge.remove();
                            if (txt)   txt.remove();
                        });
                }, 2000);

                observer.disconnect();
            }
        });
    }, { threshold: 0.3 });

    observer.observe(notifBlock);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>