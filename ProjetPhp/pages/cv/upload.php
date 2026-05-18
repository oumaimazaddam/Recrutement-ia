<?php
// pages/cv/upload.php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../entreprise/dashboard.php");
    exit();
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['cv'])) {
    
    $file = $_FILES['cv'];

    if ($file['error'] !== 0) {
        $errors = [
            1 => "Fichier trop volumineux (limite serveur).",
            2 => "Fichier trop volumineux (limite formulaire).",
            3 => "Upload partiel, réessayez.",
            4 => "Aucun fichier sélectionné.",
            6 => "Dossier temporaire manquant.",
            7 => "Échec d'écriture sur le disque.",
        ];
        $message = $errors[$file['error']] ?? "Erreur inconnue (code {$file['error']}).";

    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $message = "Le fichier est trop volumineux (maximum 5 MB).";

    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $real_type = $finfo->file($file['tmp_name']);

        $allowed_types = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/octet-stream',
            'application/zip', 
        ];

        
        $allowed_ext = ['pdf', 'doc', 'docx'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($real_type, $allowed_types) && !in_array($file_ext, $allowed_ext)) {
            $message = "Type non accepté ($real_type). Seuls PDF, DOC, DOCX sont autorisés.";

        } else {
            $upload_dir = __DIR__ . '/../../cv_uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $new_filename = $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                $stmt = $pdo->prepare("
                    INSERT INTO profils_candidats (user_id, cv_path) 
                    VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE cv_path = ?
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'cv_uploads/' . $new_filename,
                    'cv_uploads/' . $new_filename
                ]);
                $success = true;
                $message = "✅ Votre CV a été uploadé avec succès !";
            } else {
                $message = "Erreur lors de l'enregistrement du fichier. Vérifiez les permissions du dossier.";
            }
        }
    }
}
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-3xl shadow-sm p-10">

        <h1 class="text-4xl font-bold text-gray-800 mb-2">Déposer mon CV</h1>
        <p class="text-gray-600 mb-8">Notre IA analysera automatiquement votre CV pour améliorer votre matching</p>

        <?php if ($message): ?>
            <div class="mb-8 p-5 rounded-2xl <?= $success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-8">

            <div class="border-2 border-dashed border-gray-300 rounded-3xl p-12 text-center hover:border-indigo-300 transition">
                <i class="fa-solid fa-cloud-arrow-up text-7xl text-gray-400 mb-6"></i>
                <p class="text-xl font-medium text-gray-700">Glissez votre CV ici ou</p>

                <label class="mt-6 inline-block bg-indigo-600 text-white px-8 py-4 rounded-2xl cursor-pointer hover:bg-indigo-700 transition">
                    Choisir un fichier
                    <input type="file" name="cv" accept=".pdf,.doc,.docx" class="hidden" required>
                </label>

                <p id="file-name" class="text-sm text-indigo-600 mt-3 font-medium"></p>

                <p class="text-sm text-gray-500 mt-2">Formats acceptés : PDF, DOC, DOCX (max 5 MB)</p>
            </div>

            <button type="submit"
                    class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-semibold py-5 rounded-2xl text-lg hover:shadow-xl transition-all">
                <i class="fa-solid fa-upload mr-2"></i>
                Télécharger mon CV
            </button>

        </form>

        <?php if ($success): ?>
            <div class="mt-8 p-5 bg-blue-50 rounded-2xl text-center">
                <p class="text-blue-700 font-medium">
                    <i class="fa-solid fa-circle-check mr-2"></i>
                    CV enregistré ! Notre IA va analyser votre profil automatiquement.
                </p>
                <a href="../../candidat/dashboard.php"
                   class="mt-4 inline-block bg-indigo-600 text-white px-6 py-3 rounded-xl hover:bg-indigo-700 transition">
                    Retour au tableau de bord
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-10 text-center text-sm text-gray-500">
            💡 Une fois uploadé, notre IA analysera automatiquement vos compétences, expériences et formations.
        </div>

    </div>
</div>

<script>
    document.querySelector('input[name="cv"]').addEventListener('change', function () {
        const fileName = this.files[0] ? this.files[0].name : '';
        document.getElementById('file-name').textContent = fileName ? '📄 ' + fileName : '';
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>