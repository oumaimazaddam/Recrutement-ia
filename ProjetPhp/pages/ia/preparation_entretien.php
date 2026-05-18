<?php
require_once __DIR__ . '/../../includes/header.php';

if ($_SESSION['user_role'] !== 'candidat') {
    header("Location: ../../entreprise/dashboard.php");
    exit();
}

$offre_id = $_GET['offre_id'] ?? null;
if (!$offre_id) {
    header("Location: ../offres.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM offres_emploi WHERE id = ?");
$stmt->execute([$offre_id]);
$offre = $stmt->fetch();

if (!$offre) {
    header("Location: ../offres.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT u.nom, p.titre, p.competences, p.experience, p.formation
    FROM users u
    LEFT JOIN profils_candidats p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();
?>

<div class="max-w-5xl mx-auto">

    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">🎯 Préparation entretien IA</h1>
            <p class="text-gray-500 mt-2">Questions probables, conseils et réponses suggérées</p>
        </div>
        <a href="../offres.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="bg-white rounded-3xl p-6 shadow-sm mb-8 border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-emerald-100 rounded-2xl flex items-center justify-center text-2xl">💼</div>
            <div>
                <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($offre['titre']) ?></h2>
                <p class="text-gray-500 text-sm"><?= htmlspecialchars($offre['entreprise'] ?? '') ?></p>
            </div>
            <div class="ml-auto">
                <button onclick="lancerPreparation()"
                        id="btn-preparer"
                        class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white px-6 py-3 rounded-2xl font-medium hover:shadow-lg transition-all flex items-center gap-2">
                    <i class="fa-solid fa-brain"></i>
                    Préparer l'entretien
                </button>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-8 shadow-sm">

        <div id="etat-initial" class="text-center py-16 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
            <i class="fa-solid fa-comments text-7xl mb-6 opacity-20"></i>
            <p class="text-xl mb-2">Prêt pour la préparation</p>
            <p class="text-sm">L'IA va générer des questions personnalisées avec conseils et réponses</p>
        </div>

        <div id="etat-loading" class="hidden text-center py-16">
            <div class="inline-flex flex-col items-center gap-4">
                <div class="w-16 h-16 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
                <p class="text-gray-600 font-medium">L'IA prépare vos questions...</p>
                <p class="text-gray-400 text-sm" id="loading-msg">Analyse du poste...</p>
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
    nom:         <?= json_encode($profil['nom'] ?? '') ?>,
    titre:       <?= json_encode($profil['titre'] ?? '') ?>,
    competences: <?= json_encode($profil['competences'] ?? '') ?>,
    experience:  <?= json_encode($profil['experience'] ?? '') ?>,
    formation:   <?= json_encode($profil['formation'] ?? '') ?>
};

const offreData = {
    titre:       <?= json_encode($offre['titre'] ?? '') ?>,
    entreprise:  <?= json_encode($offre['entreprise'] ?? '') ?>,
    description: <?= json_encode($offre['description'] ?? '') ?>,
    competences: <?= json_encode($offre['competences_requises'] ?? '') ?>
};

const loadingMessages = [
    "Analyse du poste...",
    "Génération des questions techniques...",
    "Préparation des questions comportementales...",
    "Rédaction des réponses suggérées...",
    "Ajout des conseils personnalisés..."
];

function afficherEtat(etat) {
    ['initial','loading','resultat','erreur'].forEach(e => {
        document.getElementById('etat-' + e).classList.add('hidden');
    });
    document.getElementById('etat-' + etat).classList.remove('hidden');
}

async function lancerPreparation() {
    afficherEtat('loading');
    document.getElementById('btn-preparer').disabled = true;

    let i = 0;
    const interval = setInterval(() => {
        document.getElementById('loading-msg').textContent = loadingMessages[i % loadingMessages.length];
        i++;
    }, 1200);

    const prompt = `Tu es un expert RH et coach en recrutement. Prépare un guide complet pour un entretien d'embauche en français.

PROFIL DU CANDIDAT :
- Nom : ${profilData.nom}
- Poste actuel/recherché : ${profilData.titre || 'Non précisé'}
- Compétences : ${profilData.competences || 'Non renseignées'}
- Expérience : ${profilData.experience || 'Non renseignée'}
- Formation : ${profilData.formation || 'Non renseignée'}

POSTE VISÉ :
- Titre : ${offreData.titre}
- Entreprise : ${offreData.entreprise}
- Description : ${offreData.description}
- Compétences requises : ${offreData.competences}

Génère exactement 6 questions réparties en 3 catégories.
Réponds UNIQUEMENT en JSON valide :
{
  "categories": [
    {
      "nom": "Questions techniques",
      "icone": "💻",
      "couleur": "indigo",
      "questions": [
        {
          "question": "...",
          "conseil": "Ce que le recruteur cherche vraiment...",
          "reponse_suggeree": "Réponse idéale structurée en 3-4 phrases..."
        },
        {
          "question": "...",
          "conseil": "...",
          "reponse_suggeree": "..."
        }
      ]
    },
    {
      "nom": "Questions comportementales",
      "icone": "🧠",
      "couleur": "violet",
      "questions": [
        {
          "question": "...",
          "conseil": "...",
          "reponse_suggeree": "..."
        },
        {
          "question": "...",
          "conseil": "...",
          "reponse_suggeree": "..."
        }
      ]
    },
    {
      "nom": "Questions sur la motivation",
      "icone": "🔥",
      "couleur": "orange",
      "questions": [
        {
          "question": "...",
          "conseil": "...",
          "reponse_suggeree": "..."
        },
        {
          "question": "...",
          "conseil": "...",
          "reponse_suggeree": "..."
        }
      ]
    }
  ],
  "conseil_global": "Un conseil général important pour cet entretien spécifique",
  "points_a_mettre_en_avant": ["point 1", "point 2", "point 3"]
}`;

    try {
        const response = await fetch('../../gemini_proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: prompt, max_tokens: 3000  })
        });

        clearInterval(interval);
        const rawText = await response.text();
        const data = JSON.parse(rawText);

        if (!response.ok || !data.success) {
            throw new Error(data.error || 'Erreur serveur');
        }

        const text = data.text.replace(/```json|```/g, '').trim();
        let result;
        try {
            result = JSON.parse(text);
        } catch(e) {
            const match = text.match(/\{[\s\S]*\}/);
            if (match) result = JSON.parse(match[0]);
            else throw new Error('Réponse IA non parsable');
        }

        afficherResultat(result);

    } catch (error) {
        clearInterval(interval);
        afficherEtat('erreur');
        document.getElementById('message-erreur').textContent = "Erreur : " + error.message;
    } finally {
        document.getElementById('btn-preparer').disabled = false;
    }
}

function afficherResultat(data) {
    afficherEtat('resultat');

    const couleurs = {
        indigo: { bg: 'bg-indigo-50', border: 'border-indigo-200', text: 'text-indigo-700', badge: 'bg-indigo-600' },
        violet: { bg: 'bg-violet-50', border: 'border-violet-200', text: 'text-violet-700', badge: 'bg-violet-600' },
        orange: { bg: 'bg-orange-50', border: 'border-orange-200', text: 'text-orange-700', badge: 'bg-orange-500' }
    };

    let html = '';

    html += `
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-3xl p-6 mb-2">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-star text-2xl mt-1"></i>
                <div>
                    <p class="font-semibold text-lg mb-1">Conseil clé pour cet entretien</p>
                    <p class="text-emerald-50 text-sm leading-relaxed">${data.conseil_global}</p>
                </div>
            </div>
        </div>`;

    html += `
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <h4 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-bolt text-yellow-500"></i>
                Points forts à mettre en avant
            </h4>
            <div class="flex flex-wrap gap-2">
                ${data.points_a_mettre_en_avant.map(p => `
                    <span class="px-4 py-2 bg-yellow-50 text-yellow-700 border border-yellow-200 rounded-full text-sm font-medium">
                        ⭐ ${p}
                    </span>
                `).join('')}
            </div>
        </div>`;

    data.categories.forEach((cat, catIndex) => {
        const c = couleurs[cat.couleur] || couleurs.indigo;

        html += `
            <div>
                <h4 class="font-semibold text-gray-800 text-lg mb-4 flex items-center gap-2">
                    <span>${cat.icone}</span> ${cat.nom}
                </h4>
                <div class="space-y-4">
                    ${cat.questions.map((q, qIndex) => `
                        <div class="${c.bg} border ${c.border} rounded-3xl p-6">

                            <!-- Question -->
                            <div class="flex items-start gap-3 mb-4">
                                <span class="w-8 h-8 ${c.badge} text-white rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0">
                                    Q${qIndex + 1}
                                </span>
                                <p class="font-semibold ${c.text} text-lg leading-snug">${q.question}</p>
                            </div>

                            <!-- Conseil recruteur -->
                            <div class="bg-white/70 rounded-2xl p-4 mb-3">
                                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                                    <i class="fa-solid fa-eye mr-1"></i> Ce que cherche le recruteur
                                </p>
                                <p class="text-sm text-gray-700">${q.conseil}</p>
                            </div>

                            <!-- Réponse suggérée (accordéon) -->
                            <button onclick="toggleReponse('rep-${catIndex}-${qIndex}')"
                                    class="w-full flex items-center justify-between p-4 bg-white rounded-2xl border border-gray-200 hover:border-gray-300 transition text-left">
                                <span class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                    <i class="fa-solid fa-lightbulb text-yellow-500"></i>
                                    Voir la réponse suggérée
                                </span>
                                <i class="fa-solid fa-chevron-down text-gray-400 transition-transform" id="icon-${catIndex}-${qIndex}"></i>
                            </button>
                            <div id="rep-${catIndex}-${qIndex}" class="hidden mt-2 p-4 bg-white rounded-2xl border border-gray-200">
                                <p class="text-sm text-gray-700 leading-relaxed">${q.reponse_suggeree}</p>
                            </div>

                        </div>
                    `).join('')}
                </div>
            </div>`;
    });

    html += `
        <button onclick="lancerPreparation()"
                class="w-full border-2 border-emerald-300 text-emerald-700 font-semibold py-4 rounded-2xl hover:bg-emerald-50 transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-rotate-right"></i>
            Regénérer les questions
        </button>`;

    document.getElementById('etat-resultat').innerHTML = html;
}

function toggleReponse(id) {
    const el = document.getElementById(id);
    const parts = id.replace('rep-','').split('-');
    const icon = document.getElementById('icon-' + parts[0] + '-' + parts[1]);
    el.classList.toggle('hidden');
    icon.classList.toggle('rotate-180');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>