<?php


require_once __DIR__ . '/../database.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom          = trim($_POST['nom'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $role         = $_POST['role'] ?? '';
    $telephone    = trim($_POST['telephone'] ?? '');

 
    $titre_poste  = trim($_POST['titre_poste'] ?? '');   // pour entreprise
    $secteur      = trim($_POST['secteur'] ?? '');       // pour entreprise

    if (empty($nom) || empty($email) || empty($mot_de_passe) || empty($role)) {
        $message = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
    } elseif (strlen($mot_de_passe) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (!in_array($role, ['candidat', 'entreprise'])) {
        $message = "Rôle invalide.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() > 0) {
                $message = "Cet email est déjà utilisé.";
            } else {
                $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (nom, email, mot_de_passe, role, telephone) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([$nom, $email, $hash, $role, $telephone]);

                $success = true;
                $message = "✅ Inscription réussie ! Vous pouvez maintenant vous connecter.";
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - RecruitIA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Inter', system-ui, sans-serif;
        }
        .glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(16px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.25);
        }
        .role-card {
            transition: all 0.3s ease;
        }
        .role-card.active {
            border-color: #6366f1;
            background-color: #f8fafc;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-2xl w-full">
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-3xl shadow-lg">
                    🤖
                </div>
                <h1 class="text-4xl font-bold text-white tracking-tight">Créer un compte</h1>
            </div>
            <p class="text-white/80 text-lg">Rejoignez la plateforme de recrutement intelligente</p>
        </div>

        <div class="glass rounded-3xl p-10 card-hover">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl text-center font-medium <?= $success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST" id="registerForm">
                <div class="mb-10">
                    <label class="block text-gray-700 font-semibold mb-4 text-lg">Je suis :</label>
                    <div class="grid grid-cols-2 gap-6">
                        <div onclick="selectRole('candidat')" id="card-candidat"
                             class="role-card border-2 border-transparent rounded-2xl p-6 text-center cursor-pointer active">
                            <i class="fa-solid fa-user text-4xl text-indigo-600 mb-3"></i>
                            <h3 class="font-semibold text-xl">Candidat</h3>
                            <p class="text-sm text-gray-500 mt-1">Je cherche un emploi</p>
                        </div>

                        <div onclick="selectRole('entreprise')" id="card-entreprise"
                             class="role-card border-2 border-transparent rounded-2xl p-6 text-center cursor-pointer">
                            <i class="fa-solid fa-building text-4xl text-indigo-600 mb-3"></i>
                            <h3 class="font-semibold text-xl">Entreprise</h3>
                            <p class="text-sm text-gray-500 mt-1">Je recrute</p>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="role" id="role_input" value="candidat">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom complet / Raison sociale *</label>
                        <input type="text" name="nom" required
                               class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                        <input type="tel" name="telephone"
                               class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Adresse email *</label>
                    <input type="email" name="email" required
                           class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mot de passe *</label>
                    <input type="password" name="mot_de_passe" required minlength="6"
                           class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                </div>

      
                <div id="fields-candidat" class="mt-6">
                  
                </div>

                <div id="fields-entreprise" class="mt-6 hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Titre / Poste dans l'entreprise</label>
                            <input type="text" name="titre_poste"
                                   class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Secteur d'activité</label>
                            <input type="text" name="secteur"
                                   class="w-full px-5 py-3.5 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition">
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="mt-10 w-full bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-semibold py-4 rounded-2xl text-lg transition-all duration-300 shadow-lg">
                    Créer mon compte
                </button>
            </form>
            <?php endif; ?>

            <div class="text-center mt-8 text-gray-600">
                Déjà un compte ? 
                <a href="login.php" class="text-indigo-600 hover:text-indigo-700 font-medium">Se connecter</a>
            </div>
        </div>
    </div>

    <script>
        function selectRole(role) {
            document.getElementById('role_input').value = role;

            document.getElementById('card-candidat').classList.toggle('active', role === 'candidat');
            document.getElementById('card-entreprise').classList.toggle('active', role === 'entreprise');

            document.getElementById('fields-candidat').classList.toggle('hidden', role !== 'candidat');
            document.getElementById('fields-entreprise').classList.toggle('hidden', role !== 'entreprise');
        }

        window.onload = () => {
            selectRole('candidat');
        };
    </script>
</body>
</html>