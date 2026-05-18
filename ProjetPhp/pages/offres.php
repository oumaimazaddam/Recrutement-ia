<?php
require_once __DIR__ . '/../includes/header.php';
$stmt = $pdo->prepare("SELECT o.*, u.nom as nom_entreprise 
                       FROM offres_emploi o 
                       JOIN users u ON o.entreprise_id = u.id 
                       ORDER BY o.date_publication DESC");
$stmt->execute();
$offres = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto">

    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">Toutes les offres d'emploi</h1>
            <p class="text-gray-500 mt-2"><?= count($offres) ?> offre(s) disponible(s)</p>
        </div>
    </div>

    <?php if (empty($offres)): ?>
        <div class="text-center py-20 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
            <i class="fa-solid fa-briefcase text-7xl mb-6 opacity-20"></i>
            <p class="text-xl mb-2">Aucune offre disponible pour le moment</p>
            <p class="text-sm">Revenez bientôt !</p>
        </div>

    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($offres as $offre): ?>
            <div class="bg-white rounded-3xl shadow-sm p-8 hover:shadow-xl transition flex flex-col">

                <div class="flex justify-between items-start mb-4">
                    <div class="flex-1 min-w-0 pr-3">
                        <h3 class="font-semibold text-xl text-gray-800 truncate">
                            <?= htmlspecialchars($offre['titre']) ?>
                        </h3>
                        <p class="text-indigo-600 font-medium text-sm mt-1">
                            <i class="fa-solid fa-building mr-1"></i>
                            <?= htmlspecialchars($offre['nom_entreprise']) ?>
                        </p>
                    </div>
                    <span class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-medium rounded-full whitespace-nowrap flex-shrink-0">
                        <?= htmlspecialchars($offre['type_contrat']) ?>
                    </span>
                </div>

                <p class="text-gray-500 text-sm leading-relaxed line-clamp-3 flex-1">
                    <?= nl2br(htmlspecialchars(substr($offre['description'], 0, 180))) ?>...
                </p>

                <?php if ($offre['salaire_min']): ?>
                <div class="mt-4">
                    <span class="text-sm font-semibold text-gray-700">
                        <i class="fa-solid fa-money-bill-wave text-emerald-500 mr-1"></i>
                        <?= number_format($offre['salaire_min']) ?> TND
                    </span>
                </div>
                <?php endif; ?>

                <div class="border-t border-gray-100 mt-5 pt-5">

                  
<?php if ($_SESSION['user_role'] === 'candidat'): ?>
    <?php
    $stmt_check = $pdo->prepare("SELECT id FROM candidatures WHERE candidat_id = ? AND offre_id = ?");
    $stmt_check->execute([$_SESSION['user_id'], $offre['id']]);
    $deja_postule = $stmt_check->fetch();
    ?>
    <?php if ($deja_postule): ?>
        <button disabled
                class="block w-full text-center bg-gray-100 text-gray-400 py-3 rounded-2xl text-sm font-medium cursor-not-allowed mb-3">
            <i class="fa-solid fa-check mr-1"></i> Déjà postulé
        </button>
    <?php else: ?>
        <form method="POST" action="../pages/offre/postuler.php">
            <input type="hidden" name="offre_id" value="<?= $offre['id'] ?>">
            <button type="submit"
                    class="block w-full text-center bg-indigo-600 text-white py-3 rounded-2xl text-sm font-medium hover:bg-indigo-700 transition mb-3">
                <i class="fa-solid fa-paper-plane mr-1"></i> Postuler
            </button>
        </form>
    <?php endif; ?>
<?php endif; ?>

                    <div class="grid grid-cols-2 gap-2">

                        <a href="ia/lettre_motivation.php?offre_id=<?= $offre['id'] ?>"
                           class="flex items-center justify-center gap-2 py-3 bg-violet-50 text-violet-700 border border-violet-200 rounded-2xl text-sm font-medium hover:bg-violet-100 hover:border-violet-400 transition"
                           title="Générer une lettre de motivation avec l'IA">
                            <i class="fa-solid fa-envelope-open-text"></i>
                            <span>Lettre IA</span>
                        </a>

                        <a href="ia/preparation_entretien.php?offre_id=<?= $offre['id'] ?>"
                           class="flex items-center justify-center gap-2 py-3 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-2xl text-sm font-medium hover:bg-emerald-100 hover:border-emerald-400 transition"
                           title="Préparer mon entretien avec l'IA">
                            <i class="fa-solid fa-brain"></i>
                            <span>Entretien IA</span>
                        </a>
                        <a href="ia/simulateur_entretien.php?offre_id=<?= $offre['id'] ?>"
                            class="flex items-center justify-center gap-2 py-3 bg-indigo-600 text-white rounded-2xl text-sm font-semibold hover:bg-indigo-700 transition">
                            <i class="fa-solid fa-user-tie"></i>
                              🎭 Simuler l'entretien
                        </a>

                    </div>
                </div>

            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>