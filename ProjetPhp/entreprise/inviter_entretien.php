<?php
// entreprise/inviter_entretien.php
require_once __DIR__ . '/../includes/header.php';

if ($_SESSION['user_role'] !== 'entreprise') {
    header("Location: ../candidat/dashboard.php");
    exit();
}

$candidature_id = (int)($_GET['candidature_id'] ?? 0);
$success_msg = '';
$error_msg = '';

// ─── Vérifier que la candidature appartient à cette entreprise ────────────
$stmt = $pdo->prepare("
    SELECT c.*, o.titre AS offre_titre, o.type_contrat, 
           u.nom AS candidat_nom, u.email AS candidat_email, u.id AS candidat_user_id
    FROM candidatures c
    JOIN offres_emploi o ON c.offre_id = o.id
    JOIN users u ON c.candidat_id = u.id
    WHERE c.id = ? AND o.entreprise_id = ?
");
$stmt->execute([$candidature_id, $_SESSION['user_id']]);
$candidature = $stmt->fetch();

if (!$candidature) {
    header("Location: candidatures.php");
    exit();
}

// ─── Récupérer entretien existant ─────────────────────────────────────────
$entretien_existant = null;
$stmt = $pdo->prepare("SELECT * FROM entretiens WHERE candidature_id = ?");
$stmt->execute([$candidature_id]);
$entretien_existant = $stmt->fetch();

// ─── Traitement du formulaire ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date_entretien = $_POST['date_entretien'] ?? '';
    $heure_entretien = $_POST['heure_entretien'] ?? '';
    $lieu = trim($_POST['lieu'] ?? '');
    $type_entretien = $_POST['type_entretien'] ?? 'presentiel';
    $message = trim($_POST['message'] ?? '');

    if ($date_entretien && $heure_entretien && $lieu) {
        $datetime = $date_entretien . ' ' . $heure_entretien . ':00';

        try {
            $pdo->beginTransaction();

            if ($entretien_existant) {
                // ✅ MODIFIER l'entretien existant
                $stmt = $pdo->prepare("
                    UPDATE entretiens 
                    SET date_entretien = ?, lieu = ?, type_entretien = ?, message = ?, updated_at = NOW()
                    WHERE candidature_id = ?
                ");
                $stmt->execute([$datetime, $lieu, $type_entretien, $message, $candidature_id]);
                
            } else {
                // ✅ CRÉER nouvel entretien
                $stmt = $pdo->prepare("
                    INSERT INTO entretiens (candidature_id, candidat_id, entreprise_id, offre_id, date_entretien, lieu, type_entretien, message, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $candidature_id,
                    $candidature['candidat_id'],
                    $_SESSION['user_id'],
                    $candidature['offre_id'],
                    $datetime,
                    $lieu,
                    $type_entretien,
                    $message
                ]);
            }

            // ✅ FORCER le statut à 'entretien' dans TOUS les cas
            $stmt = $pdo->prepare("UPDATE candidatures SET statut = 'entretien' WHERE id = ?");
            $stmt->execute([$candidature_id]);

            // ✅ Notification au candidat (nouveau ou modifié)
            $notif_titre = $entretien_existant ? "📅 Entretien modifié" : "📅 Entretien planifié";
            $notif_msg = $entretien_existant 
                ? "Votre entretien pour <strong>{$candidature['offre_titre']}</strong> a été modifié. Nouvelle date : <strong>" . date('d/m/Y à H:i', strtotime($datetime)) . "</strong> à <strong>$lieu</strong>."
                : "Un entretien a été planifié pour <strong>{$candidature['offre_titre']}</strong> le <strong>" . date('d/m/Y à H:i', strtotime($datetime)) . "</strong> à <strong>$lieu</strong>.";

            try {
                $stmtNotif = $pdo->prepare("
                    INSERT INTO notifications (user_id, titre, message, type, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmtNotif->execute([
                    $candidature['candidat_user_id'],
                    $notif_titre,
                    $notif_msg,
                    'entretien'
                ]);
            } catch (\Exception $e) {
                error_log("Notification error: " . $e->getMessage());
            }

            $pdo->commit();

            header("Location: candidatures.php?success=1");
            exit();

        } catch (\Exception $e) {
            $pdo->rollBack();
            $error_msg = 'Erreur : ' . $e->getMessage();
            error_log("Erreur entretien: " . $e->getMessage());
        }

    } else {
        $error_msg = 'Veuillez remplir tous les champs obligatoires (date, heure, lieu).';
    }
}

// ─── Valeurs par défaut ───────────────────────────────────────────────────
$date_val = '';
$heure_val = '';
$lieu_val = '';
$type_val = 'presentiel';
$message_val = '';

if ($entretien_existant) {
    $date_val = date('Y-m-d', strtotime($entretien_existant['date_entretien']));
    $heure_val = date('H:i', strtotime($entretien_existant['date_entretien']));
    $lieu_val = $entretien_existant['lieu'];
    $type_val = $entretien_existant['type_entretien'];
    $message_val = $entretien_existant['message'] ?? '';
}
?>

<div class="max-w-2xl mx-auto px-4 sm:px-6 pb-16">

    <!-- En-tête -->
    <div class="flex items-center gap-3 mb-8">
        <a href="candidatures.php" class="text-gray-400 hover:text-gray-600 transition">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-3xl font-bold text-gray-800">
                <?= $entretien_existant ? 'Modifier l\'entretien' : 'Planifier un entretien' ?>
            </h1>
            <p class="text-gray-500 text-sm mt-1">
                <?= htmlspecialchars($candidature['candidat_nom']) ?> • <?= htmlspecialchars($candidature['offre_titre']) ?>
            </p>
        </div>
    </div>

    <!-- Alertes -->
    <?php if ($success_msg): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-4 rounded-2xl">
        <i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($success_msg) ?>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-600 px-5 py-4 rounded-2xl">
        <i class="fa-solid fa-triangle-exclamation mr-2"></i><?= htmlspecialchars($error_msg) ?>
    </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8">
        <form method="POST" class="space-y-6">

            <!-- Date + Heure -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fa-solid fa-calendar mr-1 text-indigo-500"></i> Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="date_entretien" value="<?= $date_val ?>" required
                           min="<?= date('Y-m-d') ?>"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fa-solid fa-clock mr-1 text-indigo-500"></i> Heure <span class="text-red-500">*</span>
                    </label>
                    <input type="time" name="heure_entretien" value="<?= $heure_val ?>" required
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition">
                </div>
            </div>

            <!-- Lieu -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fa-solid fa-location-dot mr-1 text-indigo-500"></i> Lieu <span class="text-red-500">*</span>
                </label>
                <input type="text" name="lieu" value="<?= htmlspecialchars($lieu_val) ?>" required
                       placeholder="Ex: Tunis, Sfax, En ligne, Google Meet..."
                       class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition">
            </div>

            <!-- Type d'entretien -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">
                    <i class="fa-solid fa-video mr-1 text-indigo-500"></i> Type d'entretien
                </label>
                <div class="flex gap-3">
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="type_entretien" value="presentiel" 
                               <?= $type_val === 'presentiel' ? 'checked' : '' ?> class="hidden peer">
                        <div class="text-center py-3 rounded-xl border-2 border-gray-200 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition hover:bg-gray-50">
                            <i class="fa-solid fa-building mb-1 block text-lg"></i>
                            <span class="text-sm font-medium">Présentiel</span>
                        </div>
                    </label>
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="type_entretien" value="distanciel" 
                               <?= $type_val === 'distanciel' ? 'checked' : '' ?> class="hidden peer">
                        <div class="text-center py-3 rounded-xl border-2 border-gray-200 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition hover:bg-gray-50">
                            <i class="fa-solid fa-video mb-1 block text-lg"></i>
                            <span class="text-sm font-medium">Distanciel</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Message optionnel -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fa-solid fa-comment mr-1 text-indigo-500"></i> Message au candidat (optionnel)
                </label>
                <textarea name="message" rows="3" placeholder="Instructions, documents à apporter, lien visio..."
                          class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition resize-none"><?= htmlspecialchars($message_val) ?></textarea>
            </div>

            <!-- Boutons -->
            <div class="flex gap-3 pt-4">
                <a href="candidatures.php" 
                   class="flex-1 text-center py-3.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50 transition">
                    <i class="fa-solid fa-xmark mr-2"></i>Annuler
                </a>
                <button type="submit" 
                        class="flex-1 bg-gradient-to-r from-indigo-600 to-violet-600 text-white py-3.5 rounded-xl font-semibold hover:shadow-lg hover:scale-[1.02] transition-all">
                    <i class="fa-solid fa-calendar-check mr-2"></i>
                    <?= $entretien_existant ? 'Modifier l\'entretien' : 'Planifier l\'entretien' ?>
                </button>
            </div>

        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>