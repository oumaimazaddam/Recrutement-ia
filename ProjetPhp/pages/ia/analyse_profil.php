<?php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../entreprise/dashboard.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT u.nom, u.email,
           p.titre, p.resume, p.competences, p.experience, p.formation, p.cv_path
    FROM users u
    LEFT JOIN profils_candidats p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();

$stmt = $pdo->prepare("SELECT titre, description, competences_requises FROM offres_emploi LIMIT 20");
$stmt->execute();
$offres = $stmt->fetchAll();
$offres_texte = implode("\n", array_map(fn($o) => "- {$o['titre']}: {$o['competences_requises']}", $offres));
?>

<div class="max-w-5xl mx-auto">

    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">Analyse IA de mon profil</h1>
            <p class="text-gray-500 mt-2">Notre IA analyse votre profil et vous donne des conseils personnalisés</p>
        </div>
        <a href="../../candidat/dashboard.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="bg-white rounded-3xl p-8 shadow-sm mb-8">
        <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-user text-emerald-500"></i>
            Profil analysé
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 bg-gray-50 rounded-2xl">
                <p class="text-xs text-gray-400 mb-1">Nom</p>
                <p class="font-medium"><?= htmlspecialchars($profil['nom'] ?? 'Non renseigné') ?></p>
            </div>
            <div class="p-4 bg-gray-50 rounded-2xl">
                <p class="text-xs text-gray-400 mb-1">Poste recherché</p>
                <p class="font-medium"><?= htmlspecialchars($profil['titre'] ?? 'Non renseigné') ?></p>
            </div>
            <div class="p-4 bg-gray-50 rounded-2xl">
                <p class="text-xs text-gray-400 mb-1">Compétences</p>
                <p class="font-medium truncate"><?= htmlspecialchars($profil['competences'] ?? 'Non renseigné') ?></p>
            </div>
        </div>

        <?php if (empty($profil['titre']) && empty($profil['competences']) && empty($profil['resume'])): ?>
            <div class="mt-6 p-5 bg-amber-50 border border-amber-200 rounded-2xl text-amber-700 flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                <div>
                    <p class="font-medium">Profil incomplet</p>
                    <p class="text-sm">Complétez votre profil avant de lancer l'analyse.</p>
                    <a href="../profil/edit.php" class="text-sm font-semibold underline mt-1 inline-block">
                        Compléter mon profil →
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-3xl p-8 shadow-sm mb-8">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-robot text-violet-500"></i>
                Analyse & Conseils IA
            </h3>
            <button id="btn-analyser"
                    onclick="lancerAnalyse()"
                    class="bg-gradient-to-r from-violet-600 to-indigo-600 text-white px-6 py-3 rounded-2xl font-medium hover:shadow-lg transition-all flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                Lancer l'analyse
            </button>
        </div>

        <div id="etat-initial" class="text-center py-16 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
            <i class="fa-solid fa-wand-magic-sparkles text-7xl mb-6 opacity-20"></i>
            <p class="text-xl mb-2">Prêt pour l'analyse</p>
            <p class="text-sm">Cliquez sur "Lancer l'analyse" pour obtenir vos conseils personnalisés</p>
        </div>

        <div id="etat-loading" class="hidden text-center py-16">
            <div class="inline-flex flex-col items-center gap-4">
                <div class="w-16 h-16 border-4 border-violet-200 border-t-violet-600 rounded-full animate-spin"></div>
                <p class="text-gray-600 font-medium">L'IA analyse votre profil...</p>
                <p class="text-gray-400 text-sm" id="loading-message">Lecture de vos compétences...</p>
            </div>
        </div>

        <div id="etat-resultat" class="hidden space-y-6"></div>

        <div id="etat-erreur" class="hidden p-5 bg-red-50 border border-red-200 rounded-2xl text-red-700">
            <i class="fa-solid fa-circle-exclamation mr-2"></i>
            <span id="message-erreur"></span>
        </div>
    </div>

</div>

<script>
const profilData = {
    nom: <?= json_encode($profil['nom'] ?? '') ?>,
    titre: <?= json_encode($profil['titre'] ?? '') ?>,
    resume: <?= json_encode($profil['resume'] ?? '') ?>,
    competences: <?= json_encode($profil['competences'] ?? '') ?>,
    experience: <?= json_encode($profil['experience'] ?? '') ?>,
    formation: <?= json_encode($profil['formation'] ?? '') ?>,
    offres: <?= json_encode($offres_texte) ?>
};

const loadingMessages = [
    "Lecture de vos compétences...",
    "Comparaison avec le marché de l'emploi...",
    "Identification des points d'amélioration...",
    "Génération des recommandations personnalisées...",
    "Finalisation de l'analyse..."
];

function afficherEtat(etat) {
    ['initial', 'loading', 'resultat', 'erreur'].forEach(e => {
        document.getElementById('etat-' + e).classList.add('hidden');
    });
    document.getElementById('etat-' + etat).classList.remove('hidden');
}

async function lancerAnalyse() {
    if (!profilData.titre && !profilData.competences && !profilData.resume) {
        afficherEtat('erreur');
        document.getElementById('message-erreur').textContent =
            "Votre profil est vide. Veuillez d'abord compléter votre profil.";
        return;
    }

    afficherEtat('loading');
    document.getElementById('btn-analyser').disabled = true;

    let i = 0;
    const interval = setInterval(() => {
        document.getElementById('loading-message').textContent = loadingMessages[i % loadingMessages.length];
        i++;
    }, 1500);

    const prompt = `Tu es un expert en recrutement et développement de carrière. Analyse le profil de ce candidat et donne des conseils détaillés et bienveillants en français.

PROFIL DU CANDIDAT :
- Nom : ${profilData.nom}
- Poste recherché : ${profilData.titre || 'Non précisé'}
- Résumé : ${profilData.resume || 'Non renseigné'}
- Compétences : ${profilData.competences || 'Non renseignées'}
- Expérience : ${profilData.experience || 'Non renseignée'}
- Formation : ${profilData.formation || 'Non renseignée'}

OFFRES DISPONIBLES SUR LA PLATEFORME :
${profilData.offres || 'Aucune offre disponible'}

Réponds UNIQUEMENT en JSON valide avec cette structure exacte :
{
  "score_global": <nombre entre 0 et 100>,
  "niveau": "<Débutant|Intermédiaire|Confirmé|Expert>",
  "points_forts": ["point 1", "point 2", "point 3"],
  "points_amelioration": ["point 1", "point 2", "point 3"],
  "competences_manquantes": ["comp 1", "comp 2", "comp 3"],
  "conseils": ["conseil 1", "conseil 2", "conseil 3", "conseil 4"],
  "compatibilite_marche": "<phrase courte sur la compatibilité avec le marché>",
  "prochaine_etape": "<une action concrète et prioritaire à faire maintenant>"
}`;

try {
    const response = await fetch('../../gemini_proxy.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: prompt })
    });

    clearInterval(interval);

    const rawText = await response.text();
    console.log('=== RÉPONSE BRUTE ===', rawText);
    console.log('=== HTTP CODE ===', response.status);

    const data = JSON.parse(rawText);
    console.log('=== DATA ===', data);

    if (!response.ok) {
        throw new Error(data.error || 'Erreur serveur ' + response.status);
    }

    if (!data.success || !data.text) {
        throw new Error('Réponse invalide : ' + JSON.stringify(data));
    }

    const text = data.text.replace(/```json|```/g, '').trim();
    console.log('=== TEXTE IA ===', text);

    let analyse;
    try {
        analyse = JSON.parse(text);
    } catch (e) {
        const jsonMatch = text.match(/\{[\s\S]*\}/);
        if (jsonMatch) {
            analyse = JSON.parse(jsonMatch[0]);
        } else {
            throw new Error('Réponse IA non parsable : ' + text);
        }
    }

    afficherResultat(analyse);

} catch (error) {
    clearInterval(interval);
    afficherEtat('erreur');
    document.getElementById('message-erreur').textContent =
        "Erreur : " + error.message;
    console.error('Détail erreur:', error);
    document.getElementById('btn-analyser').disabled = false;
}
        }

function afficherResultat(a) {
    afficherEtat('resultat');
    document.getElementById('btn-analyser').disabled = false;

    const scoreColor = a.score_global >= 70 ? 'emerald' : a.score_global >= 40 ? 'amber' : 'red';
    const niveauColor = { 'Débutant': 'gray', 'Intermédiaire': 'blue', 'Confirmé': 'emerald', 'Expert': 'violet' };
    const couleur = niveauColor[a.niveau] || 'gray';

    document.getElementById('etat-resultat').innerHTML = `

        <!-- Score global -->
        <div class="bg-gradient-to-br from-violet-50 to-indigo-50 rounded-3xl p-8 text-center border border-violet-100">
            <p class="text-gray-500 text-sm mb-3">Score global du profil</p>
            <div class="relative w-36 h-36 mx-auto mb-4">
                <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                    <circle cx="60" cy="60" r="50" fill="none" stroke="#e5e7eb" stroke-width="10"/>
                    <circle cx="60" cy="60" r="50" fill="none" stroke="${scoreColor === 'emerald' ? '#10b981' : scoreColor === 'amber' ? '#f59e0b' : '#ef4444'}"
                            stroke-width="10" stroke-linecap="round"
                            stroke-dasharray="${(a.score_global / 100) * 314} 314"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-4xl font-bold text-gray-800">${a.score_global}</span>
                    <span class="text-xs text-gray-400">/100</span>
                </div>
            </div>
            <span class="px-4 py-2 bg-${couleur}-100 text-${couleur}-700 rounded-full text-sm font-semibold">
                ${a.niveau}
            </span>
            <p class="text-gray-600 mt-4 text-sm italic">${a.compatibilite_marche}</p>
        </div>

        <!-- Points forts & Améliorations -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-emerald-50 rounded-3xl p-6 border border-emerald-100">
                <h4 class="font-semibold text-emerald-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i> Points forts
                </h4>
                <ul class="space-y-2">
                    ${a.points_forts.map(p => `
                        <li class="flex items-start gap-2 text-sm text-emerald-700">
                            <i class="fa-solid fa-check mt-1 text-emerald-500 flex-shrink-0"></i>
                            ${p}
                        </li>
                    `).join('')}
                </ul>
            </div>

            <div class="bg-amber-50 rounded-3xl p-6 border border-amber-100">
                <h4 class="font-semibold text-amber-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Points à améliorer
                </h4>
                <ul class="space-y-2">
                    ${a.points_amelioration.map(p => `
                        <li class="flex items-start gap-2 text-sm text-amber-700">
                            <i class="fa-solid fa-arrow-right mt-1 text-amber-500 flex-shrink-0"></i>
                            ${p}
                        </li>
                    `).join('')}
                </ul>
            </div>
        </div>

        <!-- Compétences manquantes -->
        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm">
            <h4 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-puzzle-piece text-indigo-500"></i>
                Compétences à acquérir pour le marché
            </h4>
            <div class="flex flex-wrap gap-2">
                ${a.competences_manquantes.map(c => `
                    <span class="px-4 py-2 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-full text-sm font-medium">
                        + ${c}
                    </span>
                `).join('')}
            </div>
        </div>

        <!-- Conseils -->
        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm">
            <h4 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-lightbulb text-yellow-500"></i>
                Conseils personnalisés
            </h4>
            <div class="space-y-3">
                ${a.conseils.map((c, i) => `
                    <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-2xl">
                        <span class="w-7 h-7 bg-indigo-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">
                            ${i + 1}
                        </span>
                        <p class="text-sm text-gray-700">${c}</p>
                    </div>
                `).join('')}
            </div>
        </div>

        <!-- Prochaine étape -->
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-3xl p-6">
            <h4 class="font-semibold text-lg mb-2 flex items-center gap-2">
                <i class="fa-solid fa-flag-checkered"></i>
                Prochaine étape prioritaire
            </h4>
            <p class="text-emerald-50 leading-relaxed">${a.prochaine_etape}</p>
        </div>

        <!-- Bouton relancer -->
        <button onclick="lancerAnalyse()"
                class="w-full border-2 border-violet-300 text-violet-700 font-semibold py-4 rounded-2xl hover:bg-violet-50 transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-rotate-right"></i>
            Relancer l'analyse
        </button>
    `;
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>