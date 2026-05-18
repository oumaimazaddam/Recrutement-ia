<?php
// includes/header.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../pages/login.php");
    exit();
}
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/helpers.php';
$dashboard_link = '../pages/login.php';
if ($_SESSION['user_role'] === 'candidat') {
    $dashboard_link = '../candidat/dashboard.php';
} elseif ($_SESSION['user_role'] === 'entreprise') {
    $dashboard_link = '../entreprise/dashboard.php';
} elseif ($_SESSION['user_role'] === 'admin') {
    $dashboard_link = '../admin/dashboard.php';
}

// ✅ Compter les notifications non lues
$nb_notifs = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $stmtN = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
        $stmtN->execute([$_SESSION['user_id']]);
        $nb_notifs = $stmtN->fetchColumn();
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RecruitIA - <?= htmlspecialchars($_SESSION['user_nom']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-8 py-5 flex justify-between items-center">

            <!-- Logo -->
            <div class="flex items-center gap-3">
                <span class="text-3xl">🤖</span>
                <h1 class="text-2xl font-bold text-gray-800 tracking-tight">RecruitIA</h1>
            </div>

            <!-- Droite : infos + liens -->
            <div class="flex items-center gap-6">

                <!-- Nom + Rôle -->
                <div class="flex items-center gap-3">
                    <span class="text-gray-700 font-medium">
                        <?= htmlspecialchars($_SESSION['user_nom']) ?>
                    </span>
                    <span class="text-xs bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full font-medium">
                        <?= ucfirst($_SESSION['user_role']) ?>
                    </span>
                </div>

                <!-- Accueil -->
                <a href="<?= $dashboard_link ?>"
                   class="flex items-center gap-2 text-indigo-600 hover:text-indigo-700 font-medium transition">
                    <i class="fa-solid fa-house"></i>
                    Accueil
                </a>

            <!-- ✅ Cloche notifications -->
<div class="relative">
    <a href="<?= $_SESSION['user_role'] === 'candidat' 
        ? '../candidat/dashboard.php#notifications' 
        : '../entreprise/dashboard.php#notifications' ?>"
       class="relative p-2 text-gray-500 hover:text-indigo-600 transition flex items-center">
        <i class="fa-solid fa-bell text-xl"></i>
        <?php if ($nb_notifs > 0): ?>
            <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">
                <?= $nb_notifs > 9 ? '9+' : $nb_notifs ?>
            </span>
        <?php endif; ?>
    </a>
</div>

                <!-- Déconnexion -->
                <a href="../pages/logout.php"
                   class="flex items-center gap-2 text-red-600 hover:text-red-700 font-medium transition">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Déconnexion
                </a>

            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="max-w-7xl mx-auto px-8 py-10">