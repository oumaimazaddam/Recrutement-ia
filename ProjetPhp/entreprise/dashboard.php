<?php
// entreprise/dashboard.php
require_once __DIR__ . '/../includes/header.php';

// Récupération des statistiques
$stmt = $pdo->prepare("SELECT COUNT(*) as total_offres FROM offres_emploi WHERE entreprise_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_offres = $stmt->fetch(PDO::FETCH_ASSOC)['total_offres'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_candidatures 
                       FROM candidatures c
                       JOIN offres_emploi o ON c.offre_id = o.id
                       WHERE o.entreprise_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_candidatures = $stmt->fetch(PDO::FETCH_ASSOC)['total_candidatures'];

// Récupération des 5 dernières offres
$stmt = $pdo->prepare("SELECT * FROM offres_emploi 
                       WHERE entreprise_id = ? 
                       ORDER BY date_publication DESC 
                       LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$mes_offres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6">

    <!-- Header du dashboard -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">
                Bonjour, <?= htmlspecialchars($_SESSION['user_nom'] ?? 'Recruteur') ?> 👋
            </h1>
            <p class="text-gray-600 mt-2 text-lg">Bienvenue sur votre espace recruteur</p>
        </div>
        <a href="../pages/offre/create.php"
           class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-8 py-4 rounded-2xl font-semibold flex items-center gap-3 hover:shadow-xl transition-all hover:scale-105 whitespace-nowrap">
            <i class="fa-solid fa-plus"></i>
            Publier une nouvelle offre
        </a>
    </div>

    <!-- Statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Offres publiées</p>
                    <p class="text-5xl font-bold text-indigo-600 mt-2"><?= $total_offres ?></p>
                </div>
                <div class="w-16 h-16 bg-indigo-100 rounded-2xl flex items-center justify-center text-4xl">
                    📋
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Candidatures reçues</p>
                    <p class="text-5xl font-bold text-violet-600 mt-2"><?= $total_candidatures ?></p>
                </div>
                <div class="w-16 h-16 bg-violet-100 rounded-2xl flex items-center justify-center text-4xl">
                    👥
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Taux de matching moyen</p>
                    <p class="text-5xl font-bold text-emerald-600 mt-2">87%</p>
                </div>
                <div class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center text-4xl">
                    🤖
                </div>
            </div>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- Mes Offres Récentes -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-8 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-semibold text-gray-800">Mes dernières offres publiées</h2>
                <a href="../pages/offres.php" 
                   class="text-indigo-600 hover:text-indigo-700 font-medium flex items-center gap-1">
                    Voir toutes mes offres <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <?php if (empty($mes_offres)): ?>
                <div class="text-center py-16 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
                    <i class="fa-solid fa-briefcase text-6xl mb-6 opacity-30"></i>
                    <p class="text-xl">Vous n'avez pas encore publié d'offre</p>
                    <a href="../pages/offre/create.php"
                       class="mt-6 inline-block bg-indigo-600 text-white px-8 py-3.5 rounded-2xl font-medium hover:bg-indigo-700 transition">
                        Publier ma première offre maintenant →
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-5">
                    <?php foreach ($mes_offres as $offre): ?>
                        <div class="border border-gray-100 hover:border-indigo-200 rounded-2xl p-6 transition-all hover:shadow-md">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-xl text-gray-800">
                                        <?= htmlspecialchars($offre['titre']) ?>
                                    </h3>
                                    <p class="text-gray-600 mt-1">
                                        <?= htmlspecialchars($offre['localisation'] ?? 'Non spécifié') ?> • 
                                        <span class="font-medium"><?= htmlspecialchars($offre['type_contrat'] ?? '') ?></span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <?php if (!empty($offre['salaire_min'])): ?>
                                        <span class="text-emerald-600 font-semibold">
                                            <?= number_format($offre['salaire_min']) ?>
                                            <?php if (!empty($offre['salaire_max'])): ?>
                                                - <?= number_format($offre['salaire_max']) ?> TND
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                    <p class="text-xs text-gray-500 mt-2">
                                        Publié le <?= date('d/m/Y', strtotime($offre['date_publication'])) ?>
                                    </p>
                                </div>
                            </div>

                            <?php if (!empty($offre['competences_requises'])): ?>
                                <div class="mt-4 text-sm text-gray-500">
                                    <strong>Compétences :</strong> 
                                    <?= htmlspecialchars($offre['competences_requises']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-5 space-y-8">

            <!-- Actions rapides -->
            <div class="bg-white rounded-3xl p-8 shadow-sm">
                <h3 class="font-semibold text-xl mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-amber-500"></i>
                    Actions rapides
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <a href="../pages/offre/create.php"
                       class="block p-6 bg-gradient-to-br from-indigo-50 to-white border border-indigo-100 rounded-2xl hover:border-indigo-300 transition text-center">
                        <i class="fa-solid fa-plus text-3xl text-indigo-600 mb-3"></i>
                        <p class="font-medium">Nouvelle offre</p>
                    </a>
                   <a href="candidatures.php" 
                    class="block p-6 bg-gradient-to-br from-violet-50 to-white border border-violet-100 rounded-2xl hover:border-violet-300 transition text-center">
                    <i class="fa-solid fa-users text-3xl text-violet-600 mb-3"></i>
                    <p class="font-medium">Voir candidatures</p>
                    </a>
                </div>
            </div>

            <!-- IA Matching -->
            <div class="bg-gradient-to-br from-indigo-600 to-violet-600 text-white rounded-3xl p-8 shadow-lg">
                <div class="flex items-center gap-4 mb-6">
                    <div class="text-5xl">🤖</div>
                    <div>
                        <h3 class="text-2xl font-semibold">Analyse IA</h3>
                        <p class="text-indigo-100">Matching intelligent</p>
                    </div>
                </div>
                <p class="text-lg leading-relaxed opacity-90">
                    Notre IA analyse automatiquement les CV et vous propose 
                    les meilleurs candidats avec un score de compatibilité précis.
                </p>
               <a href="analyse_ia.php"
              class="mt-8 block w-full bg-white text-indigo-700 font-semibold py-4 rounded-2xl hover:bg-indigo-50 transition text-center">
                Lancer l'analyse des candidatures
                 </a>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>