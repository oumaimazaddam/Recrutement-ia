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
    SELECT u.nom, u.email,
           p.titre, p.resume, p.competences, p.experience, p.formation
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
            <h1 class="text-4xl font-bold text-gray-800">✉️ Lettre de motivation IA</h1>
            <p class="text-gray-500 mt-2">Générée automatiquement et personnalisée pour cette offre</p>
        </div>
        <a href="../offres.php"
           class="flex items-center gap-2 text-gray-600 hover:text-indigo-600 font-medium transition">
            <i class="fa-solid fa-arrow-left"></i> Retour aux offres
        </a>
    </div>

    <div class="bg-white rounded-3xl p-6 shadow-sm mb-8 border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-indigo-100 rounded-2xl flex items-center justify-center text-2xl">🏢</div>
            <div>
                <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($offre['titre']) ?></h2>
                <p class="text-gray-500 text-sm"><?= htmlspecialchars($offre['entreprise'] ?? 'Entreprise') ?> • <?= htmlspecialchars($offre['localisation'] ?? '') ?></p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-8 shadow-sm mb-8">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles text-violet-500"></i>
                Lettre personnalisée
            </h3>
            <button id="btn-generer"
                    onclick="genererLettre()"
                    class="bg-gradient-to-r from-violet-600 to-indigo-600 text-white px-6 py-3 rounded-2xl font-medium hover:shadow-lg transition-all flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                Générer la lettre
            </button>
        </div>

        <div id="etat-initial" class="text-center py-16 text-gray-400 border border-dashed border-gray-200 rounded-3xl">
            <i class="fa-solid fa-envelope-open-text text-7xl mb-6 opacity-20"></i>
            <p class="text-xl mb-2">Prêt à générer</p>
            <p class="text-sm">Cliquez sur "Générer la lettre" pour créer votre lettre personnalisée</p>
        </div>

        <div id="etat-loading" class="hidden text-center py-16">
            <div class="inline-flex flex-col items-center gap-4">
                <div class="w-16 h-16 border-4 border-violet-200 border-t-violet-600 rounded-full animate-spin"></div>
                <p class="text-gray-600 font-medium">L'IA rédige votre lettre...</p>
                <p class="text-gray-400 text-sm" id="loading-msg">Analyse du poste...</p>
            </div>
        </div>

        <div id="etat-resultat" class="hidden">

            <div class="flex items-center justify-between mb-4">
                <span class="text-sm text-emerald-600 font-medium flex items-center gap-1">
                    <i class="fa-solid fa-circle-check"></i> Lettre générée avec succès
                </span>
                <div class="flex gap-2">
                    <button onclick="copierLettre()"
                            class="flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium hover:border-indigo-400 hover:text-indigo-600 transition">
                        <i class="fa-solid fa-copy"></i> Copier
                    </button>
                    <button onclick="genererLettre()"
                            class="flex items-center gap-2 px-4 py-2 border border-violet-300 text-violet-600 rounded-xl text-sm font-medium hover:bg-violet-50 transition">
                        <i class="fa-solid fa-rotate-right"></i> Regénérer
                    </button>
                </div>
            </div>

            <div id="lettre-contenu"
                 contenteditable="true"
                 class="w-full min-h-96 p-8 bg-gray-50 border border-gray-200 rounded-2xl text-gray-800 leading-relaxed text-sm font-mono focus:outline-none focus:border-indigo-400 focus:bg-white transition whitespace-pre-wrap">
            </div>

            <p class="text-xs text-gray-400 mt-3 text-center">
                <i class="fa-solid fa-pen-to-square mr-1"></i>
                Vous pouvez modifier directement le texte ci-dessus
            </p>

            <!-- ── SEND TO COMPANY SECTION ── -->
            <div class="mt-8 pt-8 border-t border-gray-100">
                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div>
                        <h4 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-paper-plane text-indigo-500"></i>
                            Envoyer à l'entreprise
                        </h4>
                        <p class="text-sm text-gray-500 mt-1">
                            Transmettez votre candidature directement à
                            <strong><?= htmlspecialchars($offre['entreprise'] ?? 'l\'entreprise') ?></strong>
                        </p>
                    </div>
                    <button id="btn-envoyer"
                            onclick="envoyerCandidature()"
                            class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white px-7 py-3 rounded-2xl font-semibold shadow-md hover:shadow-lg transition-all">
                        <i class="fa-solid fa-paper-plane"></i>
                        Envoyer ma candidature
                    </button>
                </div>

                <!-- Envoi en cours -->
                <div id="envoi-loading" class="hidden mt-4 flex items-center gap-3 text-indigo-600 text-sm">
                    <div class="w-5 h-5 border-2 border-indigo-300 border-t-indigo-600 rounded-full animate-spin"></div>
                    Envoi en cours...
                </div>

                <!-- Succès -->
                <div id="envoi-succes" class="hidden mt-4 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-xl"></i>
                    <div>
                        <p class="text-emerald-800 font-semibold text-sm">Candidature envoyée avec succès !</p>
                        <p class="text-emerald-600 text-xs mt-0.5">Votre lettre a été transmise à l'entreprise. Bonne chance !</p>
                    </div>
                </div>

                <!-- Erreur envoi -->
                <div id="envoi-erreur" class="hidden mt-4 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-red-500 text-xl"></i>
                    <div>
                        <p class="text-red-800 font-semibold text-sm">Échec de l'envoi</p>
                        <p class="text-red-600 text-xs mt-0.5" id="envoi-erreur-msg"></p>
                    </div>
                </div>
            </div>
            <!-- ── END SEND SECTION ── -->

        </div>

        <div id="etat-erreur" class="hidden p-5 bg-red-50 border border-red-200 rounded-2xl text-red-700">
            <i class="fa-solid fa-circle-exclamation mr-2"></i>
            <span id="message-erreur"></span>
        </div>
    </div>
</div>

<script>
const profilData = {
    nom:         <?= json_encode($profil['nom'] ?? '') ?>,
    email:       <?= json_encode($profil['email'] ?? '') ?>,
    titre:       <?= json_encode($profil['titre'] ?? '') ?>,
    resume:      <?= json_encode($profil['resume'] ?? '') ?>,
    competences: <?= json_encode($profil['competences'] ?? '') ?>,
    experience:  <?= json_encode($profil['experience'] ?? '') ?>,
    formation:   <?= json_encode($profil['formation'] ?? '') ?>
};

const offreData = {
    id:          <?= json_encode($offre['id'] ?? '') ?>,
    titre:       <?= json_encode($offre['titre'] ?? '') ?>,
    entreprise:  <?= json_encode($offre['entreprise'] ?? '') ?>,
    description: <?= json_encode($offre['description'] ?? '') ?>,
    competences: <?= json_encode($offre['competences_requises'] ?? '') ?>
};

const loadingMessages = [
    "Analyse du poste...",
    "Lecture de votre profil...",
    "Rédaction de l'introduction...",
    "Personnalisation du contenu...",
    "Finalisation de la lettre..."
];

function afficherEtat(etat) {
    ['initial','loading','resultat','erreur'].forEach(e => {
        document.getElementById('etat-' + e).classList.add('hidden');
    });
    document.getElementById('etat-' + etat).classList.remove('hidden');
}

async function genererLettre() {
    afficherEtat('loading');
    document.getElementById('btn-generer').disabled = true;

    // Reset envoi states when regenerating
    ['envoi-loading','envoi-succes','envoi-erreur'].forEach(id => {
        document.getElementById(id).classList.add('hidden');
    });
    const btnEnvoyer = document.getElementById('btn-envoyer');
    if (btnEnvoyer) {
        btnEnvoyer.disabled = false;
        btnEnvoyer.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Envoyer ma candidature';
        btnEnvoyer.className = 'flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white px-7 py-3 rounded-2xl font-semibold shadow-md hover:shadow-lg transition-all';
    }

    let i = 0;
    const interval = setInterval(() => {
        document.getElementById('loading-msg').textContent = loadingMessages[i % loadingMessages.length];
        i++;
    }, 1200);

    const prompt = `Tu es un expert en recrutement. Rédige une lettre de motivation professionnelle, personnalisée et convaincante en français.

PROFIL DU CANDIDAT :
- Nom : ${profilData.nom}
- Poste recherché : ${profilData.titre || 'Non précisé'}
- Résumé : ${profilData.resume || 'Non renseigné'}
- Compétences : ${profilData.competences || 'Non renseignées'}
- Expérience : ${profilData.experience || 'Non renseignée'}
- Formation : ${profilData.formation || 'Non renseignée'}

OFFRE D'EMPLOI :
- Poste : ${offreData.titre}
- Entreprise : ${offreData.entreprise}
- Description : ${offreData.description}
- Compétences requises : ${offreData.competences}

INSTRUCTIONS :
- Lettre formelle avec en-tête (Lieu, date, objet)
- 3 paragraphes : accroche, valeur ajoutée, conclusion
- Ton professionnel mais chaleureux
- Maximum 350 mots
- Terminer par une formule de politesse complète
- Utiliser le vrai nom du candidat et le vrai nom de l'entreprise
- NE PAS mettre de crochets ou de placeholders
- Retourne UNIQUEMENT le texte de la lettre, sans commentaires`;

    try {
        const response = await fetch('../../gemini_proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: prompt })
        });

        clearInterval(interval);
        const rawText = await response.text();
        const data = JSON.parse(rawText);

        if (!response.ok || !data.success) {
            throw new Error(data.error || 'Erreur serveur');
        }

        afficherEtat('resultat');
        document.getElementById('lettre-contenu').textContent = data.text;

    } catch (error) {
        clearInterval(interval);
        afficherEtat('erreur');
        document.getElementById('message-erreur').textContent = "Erreur : " + error.message;
    } finally {
        document.getElementById('btn-generer').disabled = false;
    }
}

function copierLettre() {
    const texte = document.getElementById('lettre-contenu').textContent;
    navigator.clipboard.writeText(texte).then(() => {
        const btn = event.target.closest('button');
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Copié !';
        btn.classList.add('text-emerald-600', 'border-emerald-400');
        setTimeout(() => {
            btn.innerHTML = '<i class="fa-solid fa-copy"></i> Copier';
            btn.classList.remove('text-emerald-600', 'border-emerald-400');
        }, 2000);
    });
}

async function envoyerCandidature() {
    const lettre = document.getElementById('lettre-contenu').textContent.trim();

    if (!lettre) {
        alert("La lettre est vide. Veuillez d'abord générer la lettre.");
        return;
    }

    const btnEnvoyer = document.getElementById('btn-envoyer');
    btnEnvoyer.disabled = true;
    btnEnvoyer.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi...';

    document.getElementById('envoi-loading').classList.remove('hidden');
    document.getElementById('envoi-succes').classList.add('hidden');
    document.getElementById('envoi-erreur').classList.add('hidden');

    try {
        const formData = new FormData();
        formData.append('offre_id', offreData.id);
        formData.append('lettre_motivation', lettre);

        const response = await fetch('../../pages/offre/postuler.php', {
            method: 'POST',
            body: formData
        });

        const html = await response.text();
        document.getElementById('envoi-loading').classList.add('hidden');

        if (!response.ok) {
            throw new Error('Erreur serveur (' + response.status + ')');
        }
        if (html.includes('déjà postulé')) {
            throw new Error('Vous avez déjà postulé à cette offre.');
        }
        if (html.includes('déposer votre CV')) {
            throw new Error('Veuillez d\'abord déposer votre CV dans votre profil.');
        }
        if (!html.includes('Candidature envoyée')) {
            throw new Error('Une erreur est survenue lors de l\'envoi.');
        }

        // Success state
        document.getElementById('envoi-succes').classList.remove('hidden');
        btnEnvoyer.innerHTML = '<i class="fa-solid fa-check"></i> Candidature envoyée';
        btnEnvoyer.className = 'flex items-center gap-2 bg-emerald-600 text-white px-7 py-3 rounded-2xl font-semibold shadow-md cursor-default transition-all';

    } catch (error) {
        document.getElementById('envoi-loading').classList.add('hidden');
        document.getElementById('envoi-erreur').classList.remove('hidden');
        document.getElementById('envoi-erreur-msg').textContent = error.message;

        // Re-enable button so user can retry
        btnEnvoyer.disabled = false;
        btnEnvoyer.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Réessayer';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>