<?php
// pages/profil/edit.php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../entreprise/dashboard.php");
    exit();
}

$message = '';
$success = false;

// Récupérer les infos actuelles
$stmt = $pdo->prepare("
    SELECT u.nom, u.email, 
           p.titre, p.resume, p.competences, p.experience, p.formation, p.cv_path
    FROM users u
    LEFT JOIN profils_candidats p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom        = trim($_POST['nom'] ?? '');
    $titre      = trim($_POST['titre'] ?? '');
    $resume     = trim($_POST['resume'] ?? '');
    $competences= trim($_POST['competences'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $formation  = trim($_POST['formation'] ?? '');

    if (empty($nom)) {
        $message = "Le nom est obligatoire.";
    } else {
        // Mise à jour nom
        $stmt = $pdo->prepare("UPDATE users SET nom = ? WHERE id = ?");
        $stmt->execute([$nom, $_SESSION['user_id']]);
        $_SESSION['user_nom'] = $nom;

        // Upsert profil
        $stmt = $pdo->prepare("
            INSERT INTO profils_candidats (user_id, titre, resume, competences, experience, formation)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                titre       = VALUES(titre),
                resume      = VALUES(resume),
                competences = VALUES(competences),
                experience  = VALUES(experience),
                formation   = VALUES(formation)
        ");
        $stmt->execute([
            $_SESSION['user_id'], $titre, $resume, $competences, $experience, $formation
        ]);

        $success = true;
        $message = "✅ Profil mis à jour avec succès !";

        // Recharger
        $stmt = $pdo->prepare("
            SELECT u.nom, u.email,
                   p.titre, p.resume, p.competences, p.experience, p.formation, p.cv_path
            FROM users u
            LEFT JOIN profils_candidats p ON u.id = p.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $profil = $stmt->fetch();
    }
}

// Calcul complétion
$fields = ['titre', 'resume', 'competences', 'experience', 'formation', 'cv_path'];
$filled = 0;
foreach ($fields as $f) {
    if (!empty($profil[$f])) $filled++;
}
$completion = round(($filled / count($fields)) * 100);
?>

<div class="max-w-5xl mx-auto">

    <!-- Header -->
    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">Mon Profil</h1>
            <p class="text-gray-500 mt-2">Complétez votre profil pour améliorer votre matching IA</p>
        </div>
        <a href="../../candidat/dashboard.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour au dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="mb-8 p-5 rounded-2xl <?= $success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- Colonne gauche -->
        <div class="lg:col-span-4 space-y-6">

            <!-- Carte profil -->
            <div class="bg-white rounded-3xl p-8 shadow-sm text-center">
                <div class="w-24 h-24 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-3xl flex items-center justify-center text-5xl text-white mx-auto mb-4">
                    👤
                </div>
                <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($profil['nom'] ?? '') ?></h2>
                <p class="text-indigo-600 font-medium mt-1">
                    <?= htmlspecialchars($profil['titre'] ?? 'Poste non renseigné') ?>
                </p>
                <p class="text-gray-500 text-sm mt-1">
                    <i class="fa-solid fa-envelope mr-1"></i>
                    <?= htmlspecialchars($profil['email'] ?? '') ?>
                </p>

                <!-- Barre complétion -->
                <div class="mt-6">
                    <div class="flex justify-between text-sm text-gray-500 mb-2">
                        <span>Complétion</span>
                        <span class="font-semibold text-emerald-600"><?= $completion ?>%</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-3">
                        <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-3 rounded-full transition-all"
                             style="width: <?= $completion ?>%"></div>
                    </div>
                    <p class="text-xs mt-2 <?= $completion == 100 ? 'text-emerald-600' : 'text-gray-400' ?>">
                        <?= $completion == 100 ? '✅ Profil complet !' : 'Complétez pour un meilleur matching' ?>
                    </p>
                </div>
            </div>

            <!-- Compétences aperçu -->
            <?php if (!empty($profil['competences'])): ?>
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <h3 class="font-semibold text-lg mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-tags text-violet-500"></i> Compétences
                </h3>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (explode(',', $profil['competences']) as $comp): ?>
                        <?php $comp = trim($comp); if ($comp): ?>
                            <span class="px-3 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium">
                                <?= htmlspecialchars($comp) ?>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- CV -->
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <h3 class="font-semibold text-lg mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-red-500"></i> Mon CV
                </h3>
                <?php if (!empty($profil['cv_path'])): ?>
                    <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-2xl mb-4">
                        <i class="fa-solid fa-file-pdf text-red-400 text-2xl"></i>
                        <p class="text-sm text-gray-700 truncate flex-1">
                            <?= htmlspecialchars(basename($profil['cv_path'])) ?>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="../../<?= htmlspecialchars($profil['cv_path']) ?>" target="_blank"
                           class="flex-1 text-center bg-indigo-600 text-white py-2 rounded-xl text-sm font-medium hover:bg-indigo-700 transition">
                            <i class="fa-solid fa-eye mr-1"></i> Voir
                        </a>
                        <a href="../cv/upload.php"
                           class="flex-1 text-center border border-gray-300 text-gray-600 py-2 rounded-xl text-sm font-medium hover:border-emerald-500 hover:text-emerald-600 transition">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Changer
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-gray-400">
                        <i class="fa-solid fa-file-circle-xmark text-4xl mb-2 opacity-40"></i>
                        <p class="text-sm mb-3">Aucun CV déposé</p>
                        <a href="../cv/upload.php"
                           class="inline-block bg-emerald-600 text-white px-5 py-2 rounded-xl text-sm font-medium hover:bg-emerald-700 transition">
                            <i class="fa-solid fa-upload mr-1"></i> Déposer
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Colonne droite : Formulaire -->
        <div class="lg:col-span-8">
            <form method="POST" class="space-y-6">

                <!-- Infos de base -->
                <div class="bg-white rounded-3xl p-8 shadow-sm">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-user text-emerald-500"></i>
                        Informations personnelles
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet *</label>
                            <input type="text" name="nom"
                                   value="<?= htmlspecialchars($profil['nom'] ?? '') ?>"
                                   class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition"
                                   placeholder="Votre nom complet" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email"
                                   value="<?= htmlspecialchars($profil['email'] ?? '') ?>"
                                   class="w-full border border-gray-100 bg-gray-50 rounded-2xl px-4 py-3 text-gray-400 cursor-not-allowed"
                                   disabled>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Titre / Poste recherché</label>
                            <input type="text" name="titre"
                                   value="<?= htmlspecialchars($profil['titre'] ?? '') ?>"
                                   class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition"
                                   placeholder="Ex: Développeur Full Stack, Data Analyst...">
                        </div>
                    </div>
                </div>

                <!-- Résumé -->
                <div class="bg-white rounded-3xl p-8 shadow-sm">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-indigo-500"></i>
                        Résumé / À propos
                    </h3>
                    <textarea name="resume" rows="4"
                              class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition resize-none"
                              placeholder="Décrivez votre parcours, vos objectifs professionnels..."><?= htmlspecialchars($profil['resume'] ?? '') ?></textarea>
                </div>

                <!-- Compétences -->
                <div class="bg-white rounded-3xl p-8 shadow-sm">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-brain text-violet-500"></i>
                        Compétences
                    </h3>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Compétences <span class="text-gray-400 font-normal">(séparées par des virgules)</span>
                    </label>
                    <input type="text" name="competences" id="competences-input"
                           value="<?= htmlspecialchars($profil['competences'] ?? '') ?>"
                           class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition"
                           placeholder="PHP, JavaScript, MySQL, React, Python...">
                    <!-- Aperçu live -->
                    <div id="competences-preview" class="flex flex-wrap gap-2 mt-3">
                        <?php foreach (explode(',', $profil['competences'] ?? '') as $comp): ?>
                            <?php $comp = trim($comp); if ($comp): ?>
                                <span class="px-3 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium">
                                    <?= htmlspecialchars($comp) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Expérience & Formation -->
                <div class="bg-white rounded-3xl p-8 shadow-sm">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-briefcase text-orange-500"></i>
                        Expérience & Formation
                    </h3>
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Expérience professionnelle</label>
                            <textarea name="experience" rows="4"
                                      class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition resize-none"
                                      placeholder="Ex: 2 ans chez TechCorp en tant que dev Backend, stage chez StartupX..."><?= htmlspecialchars($profil['experience'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Formation</label>
                            <textarea name="formation" rows="3"
                                      class="w-full border border-gray-200 rounded-2xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition resize-none"
                                      placeholder="Ex: Licence Informatique - Université de Tunis (2022)..."><?= htmlspecialchars($profil['formation'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Bouton -->
                <button type="submit"
                        class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-semibold py-5 rounded-2xl text-lg hover:shadow-xl transition-all hover:scale-[1.01]">
                    <i class="fa-solid fa-floppy-disk mr-2"></i>
                    Sauvegarder mon profil
                </button>

            </form>
        </div>
    </div>
</div>

<!-- Aperçu compétences en temps réel -->
<script>
document.getElementById('competences-input').addEventListener('input', function () {
    const preview = document.getElementById('competences-preview');
    const tags = this.value.split(',').map(s => s.trim()).filter(Boolean);
    preview.innerHTML = tags.map(t =>
        `<span class="px-3 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium">${t}</span>`
    ).join('');
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>