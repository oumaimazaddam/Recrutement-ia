<?php

require_once __DIR__ . '/../database.php';

session_start();

$message = '';

$ADMIN_EMAIL = 'oumeimazaddem@gmail.com';
$ADMIN_PASSWORD_HASH = password_hash('Admin2026!', PASSWORD_DEFAULT); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['mot_de_passe'] ?? '');

    if (empty($email) || empty($password)) {
        $message = "Veuillez remplir tous les champs.";
    } else {

        if ($email === $ADMIN_EMAIL && password_verify($password, $ADMIN_PASSWORD_HASH)) {
            $_SESSION['user_id']    = 0;  // ID spécial pour admin
            $_SESSION['user_nom']   = 'Super Admin';
            $_SESSION['user_email'] = $ADMIN_EMAIL;
            $_SESSION['user_role']  = 'admin';

            header("Location: ../admin/dashboard.php");
            exit();
        }

        try {
            $stmt = $pdo->prepare("SELECT id, nom, email, mot_de_passe, role, est_actif FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['mot_de_passe'])) {

                if (!$user['est_actif']) {
                    $message = "Votre compte a été suspendu. Contactez l'administrateur.";
                } else {
                    $_SESSION['user_id']    = $user['id'];
                    $_SESSION['user_nom']   = $user['nom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role']  = $user['role'];

                    switch ($user['role']) {
                        case 'candidat':
                            header("Location: ../candidat/dashboard.php");
                            exit();
                        case 'entreprise':
                            header("Location: ../entreprise/dashboard.php");
                            exit();
                        case 'admin':
                            header("Location: ../admin/dashboard.php");
                            exit();
                        default:
                            header("Location: ../index.php");
                            exit();
                    }
                }
            } else {
                $message = "Email ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            $message = "Erreur de connexion : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - RecruitIA</title>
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
        }
        .admin-badge {
            background: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full">
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-3xl shadow-lg">
                    🤖
                </div>
                <h1 class="text-4xl font-bold text-white tracking-tight">RecruitIA</h1>
            </div>
            <p class="text-white/80 text-lg">Connectez-vous à votre espace</p>
        </div>

        <div class="glass rounded-3xl p-10 card-hover">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl text-center font-medium bg-red-100 text-red-700">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Adresse email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-gray-400"></i>
                        </div>
                        <input type="email" 
                               name="email" 
                               required
                               autofocus
                               placeholder="ex: admin@recrutement.tn"
                               class="w-full pl-11 pr-5 py-4 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition text-lg">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mot de passe</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-lock text-gray-400"></i>
                        </div>
                        <input type="password" 
                               name="mot_de_passe" 
                               required
                               placeholder="••••••••"
                               class="w-full pl-11 pr-5 py-4 bg-white border border-gray-300 rounded-2xl focus:outline-none focus:border-indigo-500 transition text-lg">
                    </div>
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-semibold py-4 rounded-2xl text-lg transition-all duration-300 shadow-lg flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Se connecter
                </button>
            </form>

            <div class="text-center mt-8 text-gray-600">
                Pas encore de compte ? 
                <a href="register.php" class="text-indigo-600 hover:text-indigo-700 font-semibold">S'inscrire gratuitement</a>
            </div>

            
        </div>

        <div class="text-center mt-6">
            <a href="#" class="text-white/70 hover:text-white text-sm transition">
                Mot de passe oublié ?
            </a>
        </div>
    </div>
</body>
</html>