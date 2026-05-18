<?php
// pages/offre/create.php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'entreprise') {
    header("Location: ../../candidat/dashboard.php");
    exit();
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $titre               = trim($_POST['titre'] ?? '');
    $description         = trim($_POST['description'] ?? '');
    $competences         = trim($_POST['competences'] ?? '');
    $salaire_min         = $_POST['salaire_min'] ?? null;
    $salaire_max         = $_POST['salaire_max'] ?? null;
    $localisation        = trim($_POST['localisation'] ?? '');
    $type_contrat        = $_POST['type_contrat'] ?? '';

    if (empty($titre) || empty($description) || empty($type_contrat)) {
        $message = "Les champs Titre, Description et Type de contrat sont obligatoires.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO offres_emploi 
                (entreprise_id, titre, description, competences_requises, salaire_min, salaire_max, localisation, type_contrat)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $titre,
                $description,
                $competences,
                $salaire_min,
                $salaire_max,
                $localisation,
                $type_contrat
            ]);

            $success = true;
            $message = "✅ Offre d'emploi publiée avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
        }
    }
    if ($success) {
    $_SESSION['success_msg'] = "✅ Offre publiée avec succès !";
    header("Location: ../../entreprise/dashboard.php");
    exit();
}
}
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-3xl shadow-sm p-10">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Publier une nouvelle offre</h1>
        <p class="text-gray-600 mb-8">Attirez les meilleurs talents avec une offre attractive</p>

        <?php if ($message): ?>
            <div class="mb-8 p-5 rounded-2xl <?= $success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-8">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Titre du poste *</label>
                <input type="text" name="titre" required
                       class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 text-lg"
                       placeholder="Ex: Développeur Full Stack Senior">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Description du poste *</label>
                <textarea name="description" rows="8" required
                          class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Compétences requises</label>
                    <textarea name="competences" rows="3"
                              class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500"
                              placeholder="PHP, Laravel, MySQL, Git, etc."></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Type de contrat *</label>
                    <select name="type_contrat" required
                            class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500">
                        <option value="">Choisir...</option>
                        <option value="CDI">CDI</option>
                        <option value="CDD">CDD</option>
                        <option value="Stage">Stage</option>
                        <option value="Freelance">Freelance</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Salaire minimum (TND)</label>
                    <input type="number" name="salaire_min" 
                           class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Salaire maximum (TND)</label>
                    <input type="number" name="salaire_max" 
                           class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Localisation</label>
                    <input type="text" name="localisation" 
                           class="w-full px-6 py-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500"
                           placeholder="Tunis, Sfax, Remote...">
                </div>
            </div>

            <button type="submit"
                    class="w-full bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-semibold py-5 rounded-2xl text-lg hover:shadow-xl transition-all">
                Publier l'offre d'emploi
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>