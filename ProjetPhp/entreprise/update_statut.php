<?php
// entreprise/update_statut.php
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidature_id  = intval($_POST['candidature_id'] ?? 0);
    $statut          = $_POST['statut'] ?? '';
    $redirect        = $_POST['redirect'] ?? 'analyse_ia.php';
    $statuts_valides = ['en_attente', 'accepte', 'refuse', 'entretien'];

    if ($candidature_id && in_array($statut, $statuts_valides)) {

        // Vérifier que la candidature appartient bien à une offre de cette entreprise
        $stmt = $pdo->prepare("
            SELECT c.id FROM candidatures c
            JOIN offres_emploi o ON o.id = c.offre_id
            WHERE c.id = ? AND o.entreprise_id = ?
        ");
        $stmt->execute([$candidature_id, $_SESSION['user_id']]);

        if ($stmt->fetch()) {

            // ✅ Mettre à jour le statut
            $stmt = $pdo->prepare("UPDATE candidatures SET statut = ? WHERE id = ?");
            $stmt->execute([$statut, $candidature_id]);

            // ✅ Notification selon le statut
            if (in_array($statut, ['accepte', 'refuse'])) {

                $stmtInfo = $pdo->prepare("
                    SELECT c.candidat_id,
                           o.titre AS offre_titre,
                           u.nom   AS entreprise_nom
                    FROM candidatures c
                    JOIN offres_emploi o ON o.id = c.offre_id
                    JOIN users u         ON u.id = o.entreprise_id
                    WHERE c.id = ?
                ");
                $stmtInfo->execute([$candidature_id]);
                $info = $stmtInfo->fetch();

                if ($info) {
                    $titre_notif = $statut === 'accepte'
                        ? "✅ Candidature acceptée !"
                        : "❌ Candidature refusée";

                    $message_notif = $statut === 'accepte'
                        ? "Félicitations ! Votre candidature pour <strong>{$info['offre_titre']}</strong> chez <strong>{$info['entreprise_nom']}</strong> a été acceptée."
                        : "Votre candidature pour <strong>{$info['offre_titre']}</strong> chez <strong>{$info['entreprise_nom']}</strong> n'a pas été retenue.";

                    $stmtNotif = $pdo->prepare("
                        INSERT INTO notifications (user_id, titre, message, type)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmtNotif->execute([
                        $info['candidat_id'],
                        $titre_notif,
                        $message_notif,
                        $statut
                    ]);
                }
            }
        }
    }
}

header("Location: " . $redirect);
exit();