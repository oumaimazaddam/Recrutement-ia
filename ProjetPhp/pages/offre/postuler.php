<?php
// pages/offre/postuler.php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../pages/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['offre_id'])) {
    header("Location: ../offres.php");
    exit();
}

$offre_id    = intval($_POST['offre_id']);
$candidat_id = $_SESSION['user_id'];

// Lettre de motivation (optionnelle — vide si postulé sans passer par la page IA)
$lettre_motivation = trim($_POST['lettre_motivation'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM offres_emploi WHERE id = ?");
$stmt->execute([$offre_id]);
$offre = $stmt->fetch();

if (!$offre) {
    header("Location: ../offres.php");
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM candidatures WHERE candidat_id = ? AND offre_id = ?");
$stmt->execute([$candidat_id, $offre_id]);
$deja_postule = $stmt->fetch();

$message = '';
$success = false;

if ($deja_postule) {
    $message = "Vous avez déjà postulé à cette offre.";
} else {
    $stmt = $pdo->prepare("SELECT cv_path FROM profils_candidats WHERE user_id = ?");
    $stmt->execute([$candidat_id]);
    $profil = $stmt->fetch();

    if (empty($profil['cv_path'])) {
        $message = "⚠️ Vous devez d'abord déposer votre CV avant de postuler.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO candidatures (candidat_id, offre_id, lettre_motivation, statut, date_candidature)
            VALUES (?, ?, ?, 'en_attente', NOW())
        ");
        $stmt->execute([$candidat_id, $offre_id, $lettre_motivation ?: null]);
        $success = true;
        $message = "✅ Votre candidature a été envoyée avec succès !";
    }
}
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-3xl shadow-sm p-10 text-center">

        <?php if ($success): ?>
            <!-- Succès -->
            <div class="w-24 h-24 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fa-solid fa-check text-5xl text-emerald-500"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-3">Candidature envoyée !</h1>
            <p class="text-gray-500 mb-2">Vous avez postulé pour :</p>
            <p class="text-xl font-semibold text-indigo-600 mb-8">
                <?= htmlspecialchars($offre['titre']) ?>
            </p>

            <?php if ($lettre_motivation): ?>
            <div class="bg-violet-50 border border-violet-100 rounded-2xl p-4 mb-6 text-left">
                <p class="text-xs font-semibold text-violet-400 uppercase tracking-wide mb-2">
                    <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Lettre de motivation jointe
                </p>
                <p class="text-sm text-violet-700 line-clamp-3">
                    <?= htmlspecialchars(substr($lettre_motivation, 0, 200)) ?>…
                </p>
            </div>
            <?php endif; ?>

            <div class="bg-gray-50 rounded-2xl p-5 mb-8 text-left">
                <p class="text-sm text-gray-500 mb-1">Statut de votre candidature</p>
                <span class="px-4 py-2 bg-amber-100 text-amber-700 rounded-full text-sm font-medium">
                    ⏳ En attente de réponse
                </span>
            </div>

            <div class="flex gap-4">
                <a href="../offres.php"
                   class="flex-1 border border-gray-300 text-gray-700 py-4 rounded-2xl font-medium hover:border-indigo-400 hover:text-indigo-600 transition">
                    <i class="fa-solid fa-arrow-left mr-2"></i> Voir les offres
                </a>
                <a href="../../candidat/dashboard.php"
                   class="flex-1 bg-gradient-to-r from-emerald-600 to-teal-600 text-white py-4 rounded-2xl font-medium hover:shadow-lg transition">
                    <i class="fa-solid fa-house mr-2"></i> Mon dashboard
                </a>
            </div>

        <?php else: ?>
            <div class="w-24 h-24 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fa-solid fa-xmark text-5xl text-red-400"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-4">Oops !</h1>
            <p class="text-gray-600 mb-8"><?= htmlspecialchars($message) ?></p>

            <div class="flex gap-4">
                <a href="../offres.php"
                   class="flex-1 border border-gray-300 text-gray-700 py-4 rounded-2xl font-medium hover:border-indigo-400 hover:text-indigo-600 transition">
                    <i class="fa-solid fa-arrow-left mr-2"></i> Retour aux offres
                </a>
                <?php if (strpos($message, 'CV') !== false): ?>
                    <a href="../cv/upload.php"
                       class="flex-1 bg-emerald-600 text-white py-4 rounded-2xl font-medium hover:bg-emerald-700 transition">
                        <i class="fa-solid fa-upload mr-2"></i> Déposer mon CV
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>