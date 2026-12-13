<?php
// Connexion à la base de données
require_once 'config/db.php';

$message = "";
$messageType = "error"; // "error" ou "success"

// Traitement AJAX pour filtrer les événements selon la catégorie
if (isset($_GET['action']) && $_GET['action'] === 'get_events') {
    header('Content-Type: application/json');
    $cat = trim($_GET['categorie'] ?? '');
    try {
        if (!empty($cat)) {
            $stmt = $pdo->prepare("SELECT id, titre, nombre_places FROM conferences WHERE categorie = ? ORDER BY date_event ASC");
            $stmt->execute([$cat]);
        } else {
            $stmt = $pdo->query("SELECT id, titre, nombre_places FROM conferences ORDER BY date_event ASC");
        }
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode([]);
    }
    exit;
}

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom          = trim($_POST['nom'] ?? '');
    $prenom       = trim($_POST['prenom'] ?? '');
    $cni          = strtoupper(trim($_POST['cni'] ?? ''));
    $universite   = trim($_POST['universite'] ?? '');
    $statut       = trim($_POST['statut'] ?? '');
    $categorie    = trim($_POST['categorie'] ?? '');
    $evenement_id = (int)($_POST['evenement_id'] ?? 0);

    if ($nom === '' || $prenom === '' || $cni === '' || $evenement_id <= 0) {
        $message = "Veuillez remplir tous les champs obligatoires (Nom, Prénom, CNI et Événement).";
        $messageType = "error";
    } else {
        try {
            // 1. Vérifier si la personne est déjà inscrite à cet événement avec ce CNI
            $checkStmt = $pdo->prepare("
                SELECT id
                FROM inscriptions
                WHERE UPPER(TRIM(cni)) = ? AND evenement_id = ?
                LIMIT 1
            ");
            $checkStmt->execute([$cni, $evenement_id]);

            if ($checkStmt->fetch()) {
                $message = "Vous êtes déjà inscrit à cet événement avec ce numéro CNI.";
                $messageType = "error";
            } else {
                // 2. Transaction sécurisée : décrémenter nombre_places puis insérer l'inscription
                $pdo->beginTransaction();

                $updatePlaces = $pdo->prepare("
                    UPDATE conferences
                    SET nombre_places = nombre_places - 1
                    WHERE id = ? AND nombre_places > 0
                ");
                $updatePlaces->execute([$evenement_id]);

                if ($updatePlaces->rowCount() === 0) {
                    $pdo->rollBack();
                    $message = "Désolé, il n'y a plus de places disponibles pour cet événement.";
                    $messageType = "error";
                } else {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO inscriptions (nom, prenom, cni, universite, statut, categorie, evenement_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insertStmt->execute([$nom, $prenom, $cni, $universite, $statut, $categorie, $evenement_id]);
                    $newInscriptionId = (int)$pdo->lastInsertId();

                    $pdo->commit();

                    header("Location: confirmation.php?id=" . $newInscriptionId);
                    exit();
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Erreur lors de l'inscription : " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Récupération initiale de toutes les conférences
try {
    $stmtEvents = $pdo->query("SELECT id, titre, categorie, nombre_places FROM conferences ORDER BY date_event ASC");
    $eventsList = $stmtEvents->fetchAll();
} catch (PDOException $e) {
    $eventsList = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusEvents - S'inscrire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --green-dark: #052f24;
            --gold: #efbd43;
            --cream: #f7f4ec;
            --ink: #171916;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--ink);
            background: var(--cream);
            font-family: "DM Sans", Arial, sans-serif;
        }
        a { color: inherit; text-decoration: none; }
        .container-main { width: min(1200px, calc(100% - 60px)); margin: auto; }

        /* Navigation */
        .navbar {
            height: 66px;
            background: var(--green-dark);
            color: white;
            border-bottom: 1px solid rgba(239,189,67,.35);
        }
        .nav-inner { height: 100%; display: flex; align-items: center; justify-content: space-between; }
        .brand { display: flex; align-items: center; gap: 13px; }
        .brand i { color: var(--gold); font-size: 38px; }
        .brand-name { font: 800 27px "Playfair Display", serif; }
        .brand-name span { color: var(--gold); }
        .nav-links { display: flex; align-items: center; gap: 42px; height: 100%; }
        .nav-links a { height: 100%; display: flex; align-items: center; font: 700 16px "Playfair Display", serif; }
        .nav-links a:hover { color: var(--gold); }
        .signup {
            background: var(--gold); color: #17160f; border-radius: 9px; padding: 11px 18px;
            font-weight: 700;
        }

        /* En-tête */
        .page-header {
            background: var(--green-dark);
            color: white;
            padding: 40px 0 60px 0;
        }
        .page-header h1 {
            font: 800 36px "Playfair Display", serif;
            margin: 0;
            width: min(1200px, calc(100% - 60px));
            margin-left: auto;
            margin-right: auto;
        }

        /* Formulaire Card */
        .form-section {
            padding: 40px 0;
            margin-top: -30px;
        }
        .form-card {
            background: #ffffff;
            border: 2px solid #e3dec9;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
        }
        .alert-error {
            background: #fdecea;
            color: #9b1c1c;
            border: 1px solid #f5c2c7;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        label {
            font: 600 15px "Playfair Display", serif;
            color: var(--ink);
        }
        input, select {
            width: 100%;
            height: 48px;
            padding: 0 15px;
            background: #dfcfaf38;
            border: 1px solid #c7b896;
            border-radius: 8px;
            font-size: 15px;
            color: var(--ink);
            outline: none;
        }
        input:focus, select:focus {
            border-color: var(--green-dark);
            background: #fff;
        }
        .btn-submit-container {
            text-align: center;
            margin-top: 30px;
        }
        .btn-submit {
            background-color: #dcb349;
            color: var(--green-dark);
            font: 700 18px "Playfair Display", serif;
            border: none;
            padding: 14px 60px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 3px 8px rgba(0,0,0,0.1);
        }
        .btn-submit:hover {
            background-color: #c9a039;
            transform: translateY(-2px);
        }

        @media(max-width: 850px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header class="navbar">
    <div class="container-main nav-inner">
        <a class="brand" href="index.php">
            <i class="fa-solid fa-graduation-cap"></i>
            <span class="brand-name">Campus<span>Events</span></span>
        </a>
        <nav class="nav-links">
            <a href="index.php">Accueil</a>
            <a href="index.php#evenements">Événements</a>
            <a href="index.php#evenements">Catégories</a>
            <a href="index.php#recherche">Recherche</a>
        </nav>
        <a class="signup" href="inscription.php">S'inscrire</a>
    </div>
</header>

<div class="page-header">
    <h1>S'inscrire</h1>
</div>

<div class="container-main form-section">
    <div class="form-card">
        <?php if (!empty($message)): ?>
            <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="inscription.php">
            <div class="form-grid">
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" required placeholder="Votre nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" required placeholder="Votre prénom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="cni">CNI</label>
                    <input type="text" id="cni" name="cni" required placeholder="Votre CNI" value="<?= htmlspecialchars($_POST['cni'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="universite">Université</label>
                    <select id="universite" name="universite">
                        <option value="">Sélectionner l'université</option>
                        <?php
                        $universites = [
                            "FST" => "FST - Faculté des Sciences et Techniques",
                            "ENSA" => "ENSA - École Nationale des Sciences Appliquées",
                            "ENCG" => "ENCG - École Nationale de Commerce et de Gestion",
                            "FSA" => "FSA - Faculté des Sciences Appliquées",
                            "EST" => "EST - École Supérieure de Technologie",
                            "Autre" => "Autre"
                        ];
                        $selectedUniv = $_POST['universite'] ?? '';
                        foreach ($universites as $val => $label):
                        ?>
                            <option value="<?= $val ?>" <?= $selectedUniv === $val ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                        <option value="">Sélectionner le statut</option>
                        <?php
                        $statuts = ["Étudiant", "Enseignant-Chercheur", "Professionnel", "Visiteur"];
                        $selectedStatut = $_POST['statut'] ?? '';
                        foreach ($statuts as $st):
                        ?>
                            <option value="<?= $st ?>" <?= $selectedStatut === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie" onchange="filterEvents(this.value)">
                        <option value="">Sélectionner la catégorie</option>
                        <?php
                        $categories = ["Informatique", "Biologie et géologie", "Économie et gestion", "Chimie"];
                        $selectedCat = $_POST['categorie'] ?? '';
                        foreach ($categories as $cat):
                        ?>
                            <option value="<?= $cat ?>" <?= $selectedCat === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label for="evenement_id">Événement</label>
                    <select id="evenement_id" name="evenement_id" required>
                        <option value="">Sélectionner un événement</option>
                        <?php
                        $selectedEvent = isset($_POST['evenement_id']) ? (int)$_POST['evenement_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
                        foreach ($eventsList as $ev):
                            $places = (int)($ev['nombre_places'] ?? 0);
                        ?>
                            <option value="<?= $ev['id'] ?>" <?= $selectedEvent === (int)$ev['id'] ? 'selected' : '' ?> <?= $places <= 0 ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($ev['titre']) ?> (<?= $places > 0 ? $places . ' places restantes' : 'Complet' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="btn-submit-container">
                <button type="submit" class="btn-submit">S'inscrire</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterEvents(category) {
    const eventSelect = document.getElementById('evenement_id');
    eventSelect.innerHTML = '<option value="">Chargement...</option>';

    fetch('inscription.php?action=get_events&categorie=' + encodeURIComponent(category))
        .then(response => response.json())
        .then(data => {
            eventSelect.innerHTML = '<option value="">Sélectionner un événement</option>';
            data.forEach(event => {
                const option = document.createElement('option');
                const places = parseInt(event.nombre_places ?? 0, 10);
                option.value = event.id;
                option.textContent = `${event.titre} (${places > 0 ? places + ' places restantes' : 'Complet'})`;
                if (places <= 0) {
                    option.disabled = true;
                }
                eventSelect.appendChild(option);
            });
        })
        .catch(error => {
            console.error('Erreur:', error);
            eventSelect.innerHTML = '<option value="">Sélectionner un événement</option>';
        });
}
</script>

</body>
</html>