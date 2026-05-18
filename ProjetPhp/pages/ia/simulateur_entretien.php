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

$stmt = $pdo->prepare("SELECT o.*, u.nom as nom_entreprise FROM offres_emploi o JOIN users u ON o.entreprise_id = u.id WHERE o.id = ?");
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

<div class="max-w-4xl mx-auto">

    <div class="flex justify-between items-center mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-800">🎭 Simulateur d'entretien IA</h1>
            <p class="text-gray-500 mt-2">Entraînez-vous avec un recruteur virtuel personnalisé</p>
        </div>
        <a href="../offres.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="bg-white rounded-3xl p-6 shadow-sm mb-8 border border-gray-100">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-indigo-100 rounded-2xl flex items-center justify-center text-2xl">🏢</div>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($offre['titre']) ?></h2>
                    <p class="text-gray-500 text-sm">
                        <i class="fa-solid fa-building mr-1"></i>
                        <?= htmlspecialchars($offre['nom_entreprise']) ?>
                        <?php if ($offre['type_contrat']): ?>
                            <span class="mx-2">•</span>
                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-xs font-medium">
                                <?= htmlspecialchars($offre['type_contrat']) ?>
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span id="badge-etape" class="px-4 py-2 bg-indigo-100 text-indigo-700 rounded-full text-sm font-semibold">
                    Prêt à commencer
                </span>
            </div>
        </div>
    </div>

    <div id="etape-intro" class="bg-white rounded-3xl p-8 shadow-sm mb-8">
        <div class="text-center py-8">
            <div class="text-8xl mb-6">🤖</div>
            <h3 class="text-2xl font-bold text-gray-800 mb-3">Bienvenue dans votre simulateur</h3>
            <p class="text-gray-500 mb-8 max-w-lg mx-auto leading-relaxed">
                L'IA va générer <strong>5 questions</strong> personnalisées pour le poste
                <strong><?= htmlspecialchars($offre['titre']) ?></strong>.
                Répondez à chaque question, puis obtenez votre score et vos conseils.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-10 text-left">
                <div class="p-4 bg-indigo-50 rounded-2xl border border-indigo-100">
                    <div class="text-2xl mb-2">📝</div>
                    <p class="font-semibold text-indigo-800 text-sm">5 questions</p>
                    <p class="text-indigo-600 text-xs mt-1">Techniques, comportementales et motivation</p>
                </div>
                <div class="p-4 bg-violet-50 rounded-2xl border border-violet-100">
                    <div class="text-2xl mb-2">⏱️</div>
                    <p class="font-semibold text-violet-800 text-sm">Prenez votre temps</p>
                    <p class="text-violet-600 text-xs mt-1">Répondez comme en vrai entretien</p>
                </div>
                <div class="p-4 bg-emerald-50 rounded-2xl border border-emerald-100">
                    <div class="text-2xl mb-2">🏆</div>
                    <p class="font-semibold text-emerald-800 text-sm">Score + conseils</p>
                    <p class="text-emerald-600 text-xs mt-1">Évaluation détaillée à la fin</p>
                </div>
            </div>

            <button onclick="genererQuestions()"
                    id="btn-commencer"
                    class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white px-12 py-4 rounded-2xl font-semibold text-lg hover:shadow-xl transition-all hover:scale-105 flex items-center gap-3 mx-auto">
                <i class="fa-solid fa-play"></i>
                Commencer le simulateur
            </button>
        </div>
    </div>

    <div id="etape-loading" class="hidden bg-white rounded-3xl p-8 shadow-sm mb-8 text-center py-16">
        <div class="inline-flex flex-col items-center gap-4">
            <div class="w-20 h-20 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
            <p class="text-gray-700 font-semibold text-lg">Le recruteur IA prépare vos questions...</p>
            <p class="text-gray-400 text-sm" id="loading-msg">Analyse du poste...</p>
        </div>
    </div>

    <div id="etape-questions" class="hidden space-y-6">

        <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
            <div class="flex justify-between items-center mb-2">
                <p class="text-sm font-medium text-gray-600">Progression</p>
                <p class="text-sm font-bold text-indigo-600" id="txt-progression">0 / 5 répondues</p>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2">
                <div id="barre-progression"
                     class="bg-gradient-to-r from-indigo-500 to-violet-500 h-2 rounded-full transition-all duration-500"
                     style="width: 0%"></div>
            </div>
        </div>

        <div id="liste-questions" class="space-y-6"></div>

        <button onclick="soumettreReponses()"
                id="btn-soumettre"
                disabled
                class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 text-white py-5 rounded-2xl font-semibold text-lg hover:shadow-xl transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:shadow-none flex items-center justify-center gap-3">
            <i class="fa-solid fa-paper-plane"></i>
            Soumettre mes réponses et obtenir mon score
        </button>
    </div>

    <div id="etape-evaluation" class="hidden bg-white rounded-3xl p-8 shadow-sm mb-8 text-center py-16">
        <div class="inline-flex flex-col items-center gap-4">
            <div class="w-20 h-20 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
            <p class="text-gray-700 font-semibold text-lg">L'IA évalue vos réponses...</p>
            <p class="text-gray-400 text-sm" id="eval-msg">Analyse en cours...</p>
        </div>
    </div>

    <div id="etape-resultats" class="hidden space-y-6"></div>

    <div id="etape-erreur" class="hidden p-5 bg-red-50 border border-red-200 rounded-2xl text-red-700">
        <i class="fa-solid fa-circle-exclamation mr-2"></i>
        <span id="message-erreur"></span>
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
    entreprise:  <?= json_encode($offre['nom_entreprise'] ?? '') ?>,
    description: <?= json_encode($offre['description'] ?? '') ?>,
    competences: <?= json_encode($offre['competences_requises'] ?? '') ?>
};

let questions = [];

const loadingMessages = [
    "Analyse du poste...",
    "Personnalisation des questions...",
    "Préparation du recruteur virtuel...",
    "Finalisation des questions..."
];

const evalMessages = [
    "Lecture de vos réponses...",
    "Évaluation de la pertinence...",
    "Calcul de votre score...",
    "Rédaction des feedbacks..."
];

function afficherEtape(etape) {
    ['intro','loading','questions','evaluation','resultats','erreur'].forEach(e => {
        document.getElementById('etape-' + e).classList.add('hidden');
    });
    document.getElementById('etape-' + etape).classList.remove('hidden');
}

function majBadge(texte, couleur = 'indigo') {
    const badge = document.getElementById('badge-etape');
    badge.textContent = texte;
    badge.className = `px-4 py-2 bg-${couleur}-100 text-${couleur}-700 rounded-full text-sm font-semibold`;
}

async function genererQuestions() {
    afficherEtape('loading');
    majBadge('Génération...', 'violet');
    document.getElementById('btn-commencer').disabled = true;

    let i = 0;
    const interval = setInterval(() => {
        document.getElementById('loading-msg').textContent = loadingMessages[i % loadingMessages.length];
        i++;
    }, 1000);

    const prompt = `Tu es un recruteur expert. Génère exactement 5 questions d'entretien pour ce candidat.

CANDIDAT :
- Nom : ${profilData.nom}
- Poste : ${profilData.titre || 'Non précisé'}
- Compétences : ${profilData.competences || 'Non renseignées'}
- Expérience : ${profilData.experience || 'Non renseignée'}

POSTE VISÉ :
- Titre : ${offreData.titre}
- Entreprise : ${offreData.entreprise}
- Compétences requises : ${offreData.competences}

Réponds UNIQUEMENT en JSON sans markdown :
{
  "questions": [
    {
      "id": 1,
      "categorie": "Technique",
      "question": "Question courte et précise ?",
      "conseil_reponse": "Conseil en 1 phrase pour bien répondre"
    },
    {
      "id": 2,
      "categorie": "Comportemental",
      "question": "...",
      "conseil_reponse": "..."
    },
    {
      "id": 3,
      "categorie": "Technique",
      "question": "...",
      "conseil_reponse": "..."
    },
    {
      "id": 4,
      "categorie": "Motivation",
      "question": "...",
      "conseil_reponse": "..."
    },
    {
      "id": 5,
      "categorie": "Comportemental",
      "question": "...",
      "conseil_reponse": "..."
    }
  ]
}`;

    try {
        const response = await fetch('../../gemini_proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: prompt, max_tokens: 1500 })
        });

        clearInterval(interval);
        const data = await response.json();

        if (!response.ok || !data.success) throw new Error(data.error || 'Erreur serveur');

        const text = data.text.replace(/```json|```/g, '').trim();
        let result;
        try {
            result = JSON.parse(text);
        } catch(e) {
            const match = text.match(/\{[\s\S]*\}/);
            if (match) result = JSON.parse(match[0]);
            else throw new Error('Réponse IA non parsable');
        }

        questions = result.questions;
        afficherQuestions(questions);
        majBadge('En cours 0/5', 'indigo');

    } catch (error) {
        clearInterval(interval);
        afficherEtape('erreur');
        document.getElementById('message-erreur').textContent = "Erreur : " + error.message;
    }
}

function afficherQuestions(qs) {
    afficherEtape('questions');

    const couleurCat = {
        'Technique':      { bg: 'bg-indigo-100', text: 'text-indigo-700' },
        'Comportemental': { bg: 'bg-violet-100',  text: 'text-violet-700' },
        'Motivation':     { bg: 'bg-orange-100',  text: 'text-orange-700' }
    };

    const html = qs.map((q, idx) => {
        const c = couleurCat[q.categorie] || { bg: 'bg-gray-100', text: 'text-gray-700' };
        return `
        <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100" id="card-${idx}">

            <!-- Header question -->
            <div class="flex items-start justify-between mb-5">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold text-lg flex-shrink-0">
                        ${q.id}
                    </span>
                    <span class="px-3 py-1 ${c.bg} ${c.text} rounded-full text-xs font-semibold">
                        ${q.categorie}
                    </span>
                </div>
                <span id="check-${idx}" class="hidden w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-check text-white text-sm"></i>
                </span>
            </div>

            <!-- Question -->
            <p class="text-gray-800 font-semibold text-lg mb-2 leading-snug">${q.question}</p>

            <!-- Conseil -->
            <p class="text-sm text-gray-400 mb-5 flex items-center gap-1">
                <i class="fa-solid fa-lightbulb text-yellow-400"></i>
                ${q.conseil_reponse}
            </p>

            <!-- Textarea réponse -->
            <textarea
                id="reponse-${idx}"
                oninput="majProgression()"
                placeholder="Votre réponse ici... (minimum 20 caractères)"
                rows="4"
                class="w-full p-4 border border-gray-200 rounded-2xl text-sm text-gray-700 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition resize-none">
            </textarea>

            <!-- Compteur caractères -->
            <div class="flex justify-between mt-2">
                <span id="status-${idx}" class="text-xs text-gray-400">En attente de réponse</span>
                <span id="count-${idx}" class="text-xs text-gray-400">0 caractères</span>
            </div>
        </div>`;
    }).join('');

    document.getElementById('liste-questions').innerHTML = html;

    qs.forEach((q, idx) => {
        document.getElementById('reponse-' + idx).addEventListener('input', () => {
            const val = document.getElementById('reponse-' + idx).value;
            document.getElementById('count-' + idx).textContent = val.length + ' caractères';

            if (val.length >= 20) {
                document.getElementById('check-' + idx).classList.remove('hidden');
                document.getElementById('check-' + idx).classList.add('flex');
                document.getElementById('status-' + idx).textContent = '✅ Réponse enregistrée';
                document.getElementById('status-' + idx).className = 'text-xs text-emerald-600';
                document.getElementById('card-' + idx).classList.add('border-emerald-200');
                document.getElementById('card-' + idx).classList.remove('border-gray-100');
            } else {
                document.getElementById('check-' + idx).classList.add('hidden');
                document.getElementById('check-' + idx).classList.remove('flex');
                document.getElementById('status-' + idx).textContent = 'Réponse trop courte';
                document.getElementById('status-' + idx).className = 'text-xs text-amber-500';
                document.getElementById('card-' + idx).classList.remove('border-emerald-200');
                document.getElementById('card-' + idx).classList.add('border-gray-100');
            }
        });
    });
}

function majProgression() {
    const repondues = questions.filter((q, idx) => {
        const val = document.getElementById('reponse-' + idx)?.value || '';
        return val.length >= 20;
    }).length;

    const pct = (repondues / questions.length) * 100;
    document.getElementById('barre-progression').style.width = pct + '%';
    document.getElementById('txt-progression').textContent = repondues + ' / ' + questions.length + ' répondues';
    majBadge('En cours ' + repondues + '/' + questions.length, 'indigo');

    document.getElementById('btn-soumettre').disabled = repondues < questions.length;
}

async function soumettreReponses() {
    afficherEtape('evaluation');
    majBadge('Évaluation...', 'violet');

    let i = 0;
    const interval = setInterval(() => {
        document.getElementById('eval-msg').textContent = evalMessages[i % evalMessages.length];
        i++;
    }, 1000);

    const qr = questions.map((q, idx) => {
        const rep = document.getElementById('reponse-' + idx)?.value || '';
        return `Q${q.id} [${q.categorie}] : ${q.question}\nRéponse du candidat : ${rep}`;
    }).join('\n\n');

    const prompt = `Tu es un recruteur expert. Évalue les réponses de ce candidat.

POSTE : ${offreData.titre} chez ${offreData.entreprise}
CANDIDAT : ${profilData.nom}

QUESTIONS ET RÉPONSES :
${qr}

Réponds UNIQUEMENT en JSON sans markdown :
{
  "score_global": <0-100>,
  "mention": "<Insuffisant|Passable|Bien|Très bien|Excellent>",
  "evaluations": [
    {
      "question_id": 1,
      "score": <0-20>,
      "appreciation": "<Faible|Correcte|Bonne|Excellente>",
      "feedback": "Feedback constructif en 2 phrases",
      "point_fort": "Ce qui était bien",
      "a_ameliorer": "Ce qui peut être amélioré"
    }
  ],
  "bilan_global": "Bilan en 2-3 phrases sur la performance globale",
  "recommandation": "<Non recommandé|À revoir|Potentiel intéressant|Recommandé|Fortement recommandé>",
  "conseils_finaux": ["conseil 1", "conseil 2", "conseil 3"]
}`;

    try {
        const response = await fetch('../../gemini_proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: prompt, max_tokens: 2000 })
        });

        clearInterval(interval);
        const data = await response.json();

        if (!response.ok || !data.success) throw new Error(data.error || 'Erreur serveur');

        const text = data.text.replace(/```json|```/g, '').trim();
        let result;
        try {
            result = JSON.parse(text);
        } catch(e) {
            const match = text.match(/\{[\s\S]*\}/);
            if (match) result = JSON.parse(match[0]);
            else throw new Error('Réponse IA non parsable');
        }

        afficherResultats(result);

    } catch (error) {
        clearInterval(interval);
        afficherEtape('erreur');
        document.getElementById('message-erreur').textContent = "Erreur : " + error.message;
    }
}

function afficherResultats(data) {
    afficherEtape('resultats');
    majBadge('Terminé 🎉', 'emerald');

    const mentionConfig = {
        'Insuffisant':  { bg: 'from-red-500 to-red-600',       emoji: '😟' },
        'Passable':     { bg: 'from-orange-500 to-amber-500',  emoji: '😐' },
        'Bien':         { bg: 'from-blue-500 to-indigo-500',   emoji: '🙂' },
        'Très bien':    { bg: 'from-indigo-500 to-violet-600', emoji: '😊' },
        'Excellent':    { bg: 'from-emerald-500 to-teal-500',  emoji: '🌟' }
    };

    const recoConfig = {
        'Non recommandé':          { bg: 'bg-red-100',     text: 'text-red-700' },
        'À revoir':                { bg: 'bg-orange-100',  text: 'text-orange-700' },
        'Potentiel intéressant':   { bg: 'bg-blue-100',    text: 'text-blue-700' },
        'Recommandé':              { bg: 'bg-emerald-100', text: 'text-emerald-700' },
        'Fortement recommandé':    { bg: 'bg-emerald-100', text: 'text-emerald-700' }
    };

    const mc = mentionConfig[data.mention] || mentionConfig['Bien'];
    const rc = recoConfig[data.recommandation] || recoConfig['Potentiel intéressant'];

    const scoreColor = data.score_global >= 70 ? '#10b981' : data.score_global >= 50 ? '#f59e0b' : '#ef4444';

    let html = `
        <!-- Score global -->
        <div class="bg-gradient-to-br ${mc.bg} text-white rounded-3xl p-8 text-center shadow-lg">
            <p class="text-xl mb-2 opacity-90">Votre résultat</p>
            <div class="text-8xl mb-4">${mc.emoji}</div>
            <div class="relative w-40 h-40 mx-auto mb-4">
                <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                    <circle cx="60" cy="60" r="50" fill="none" stroke="rgba(255,255,255,0.3)" stroke-width="10"/>
                    <circle cx="60" cy="60" r="50" fill="none" stroke="white"
                            stroke-width="10" stroke-linecap="round"
                            stroke-dasharray="${(data.score_global / 100) * 314} 314"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-5xl font-bold">${data.score_global}</span>
                    <span class="text-sm opacity-80">/100</span>
                </div>
            </div>
            <p class="text-3xl font-bold mb-2">${data.mention}</p>
            <span class="px-4 py-2 bg-white/20 rounded-full text-sm font-medium">
                ${data.recommandation}
            </span>
        </div>

        <!-- Bilan global -->
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100">
            <h4 class="font-semibold text-gray-800 text-lg mb-3 flex items-center gap-2">
                <i class="fa-solid fa-clipboard-check text-indigo-500"></i>
                Bilan de l'entretien
            </h4>
            <p class="text-gray-600 leading-relaxed">${data.bilan_global}</p>
        </div>

        <!-- Évaluations par question -->
        <div>
            <h4 class="font-semibold text-gray-800 text-lg mb-4 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-violet-500"></i>
                Détail par question
            </h4>
            <div class="space-y-4">
                ${data.evaluations.map((ev, idx) => {
                    const q = questions[idx];
                    const scoreQ = ev.score || 0;
                    const apprColor = {
                        'Excellente': 'text-emerald-600', 'Bonne': 'text-indigo-600',
                        'Correcte': 'text-amber-600', 'Faible': 'text-red-500'
                    };
                    return `
                    <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold flex-shrink-0">
                                    ${ev.question_id}
                                </span>
                                <p class="font-medium text-gray-800 text-sm leading-snug">
                                    ${q?.question || ''}
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0 ml-3">
                                <p class="text-2xl font-bold text-gray-800">${scoreQ}<span class="text-sm text-gray-400">/20</span></p>
                                <p class="text-xs font-semibold ${apprColor[ev.appreciation] || 'text-gray-500'}">${ev.appreciation}</p>
                            </div>
                        </div>

                        <!-- Barre score question -->
                        <div class="w-full bg-gray-100 rounded-full h-2 mb-4">
                            <div class="h-2 rounded-full transition-all"
                                 style="width:${(scoreQ/20)*100}%; background:${scoreQ>=15?'#10b981':scoreQ>=10?'#6366f1':'#f59e0b'}"></div>
                        </div>

                        <p class="text-sm text-gray-600 mb-3">${ev.feedback}</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="p-3 bg-emerald-50 rounded-2xl">
                                <p class="text-xs font-semibold text-emerald-700 mb-1">
                                    <i class="fa-solid fa-circle-check mr-1"></i> Point fort
                                </p>
                                <p class="text-xs text-emerald-600">${ev.point_fort}</p>
                            </div>
                            <div class="p-3 bg-amber-50 rounded-2xl">
                                <p class="text-xs font-semibold text-amber-700 mb-1">
                                    <i class="fa-solid fa-arrow-up mr-1"></i> À améliorer
                                </p>
                                <p class="text-xs text-amber-600">${ev.a_ameliorer}</p>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>

        <!-- Conseils finaux -->
        <div class="bg-gradient-to-br from-indigo-600 to-violet-700 text-white rounded-3xl p-8 shadow-lg">
            <h4 class="font-semibold text-xl mb-5 flex items-center gap-2">
                <i class="fa-solid fa-star"></i>
                Conseils pour progresser
            </h4>
            <div class="space-y-3">
                ${data.conseils_finaux.map((c, i) => `
                    <div class="flex items-start gap-3 bg-white/10 rounded-2xl p-4">
                        <span class="w-7 h-7 bg-white/20 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0">
                            ${i + 1}
                        </span>
                        <p class="text-sm text-indigo-100 leading-relaxed">${c}</p>
                    </div>
                `).join('')}
            </div>
        </div>

        <!-- Actions finales -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <button onclick="recommencer()"
                    class="flex items-center justify-center gap-2 py-4 border-2 border-indigo-300 text-indigo-700 font-semibold rounded-2xl hover:bg-indigo-50 transition">
                <i class="fa-solid fa-rotate-right"></i>
                Recommencer le simulateur
            </button>
            <a href="../offres.php"
               class="flex items-center justify-center gap-2 py-4 bg-indigo-600 text-white font-semibold rounded-2xl hover:bg-indigo-700 transition">
                <i class="fa-solid fa-briefcase"></i>
                Voir d'autres offres
            </a>
        </div>`;

    document.getElementById('etape-resultats').innerHTML = html;

    document.getElementById('etape-resultats').scrollIntoView({ behavior: 'smooth' });
}

function recommencer() {
    questions = [];
    document.getElementById('liste-questions').innerHTML = '';
    document.getElementById('btn-commencer').disabled = false;
    majBadge('Prêt à commencer', 'indigo');
    afficherEtape('intro');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>