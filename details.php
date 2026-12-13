
<?php
require_once 'config/db.php';

// التحقق من وجود رقم المؤتمر في الرابط
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Conference non valide.");
}

$conferenceId = (int) $_GET['id'];

// جلب معلومات المؤتمر المختار
$sqlConference = "SELECT * FROM conferences WHERE id = ?";
$stmtConference = $pdo->prepare($sqlConference);
$stmtConference->execute([$conferenceId]);

$conference = $stmtConference->fetch();

// إذا لم يتم العثور على المؤتمر
if (!$conference) {
    die("Conference introuvable.");
}

// جلب البرنامج الخاص بهذا المؤتمر فقط
$sqlProgramme = "
    SELECT id, heure_debut, heure_fin, titre, description
    FROM programme
    WHERE conference_id = ?
    ORDER BY heure_debut ASC
";

$stmtProgramme = $pdo->prepare($sqlProgramme);
$stmtProgramme->execute([$conferenceId]);

$programmes = $stmtProgramme->fetchAll();

// حماية النصوص عند عرضها
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($conference['titre']) ?> - Campus Events</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f7fa;
            color: #263238;
            line-height: 1.6;
        }

        header {
            background: #123b2e;
            color: white;
            padding: 22px 8%;
        }

        header h2 {
            font-size: 25px;
        }

        .container {
            width: 85%;
            max-width: 1000px;
            margin: 40px auto;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #123b2e;
            text-decoration: none;
            font-weight: bold;
        }

        .conference-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            margin-bottom: 35px;
        }

        .conference-card h1 {
            color: #123b2e;
            margin-bottom: 15px;
        }

        .category {
            display: inline-block;
            background: #e8f0ec;
            color: #123b2e;
            padding: 6px 14px;
            border-radius: 20px;
            margin-bottom: 18px;
        }

        .info {
            margin: 10px 0;
        }

        .section-title {
            color: #123b2e;
            margin-bottom: 22px;
            font-size: 25px;
        }

        .programme-item {
            background: white;
            border-left: 5px solid #c8a45d;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .programme-time {
            color: #a17c36;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .programme-item h3 {
            color: #123b2e;
            margin-bottom: 8px;
        }

        .no-programme {
            background: white;
            padding: 22px;
            border-radius: 8px;
            color: #666;
        }

        .register-btn {
            display: inline-block;
            background: #123b2e;
            color: white;
            padding: 13px 25px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 25px;
        }

        .register-btn:hover {
            background: #0b281f;
        }

        footer {
            text-align: center;
            padding: 22px;
            background: #123b2e;
            color: white;
            margin-top: 50px;
        }

        @media (max-width: 600px) {
            .container {
                width: 92%;
            }

            .conference-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>Campus Events</h2>
</header>

<main class="container">

    <a href="index.php" class="back-link">
        &larr; Retour aux conférences
    </a>

    <!-- Informations du conférence -->
    <section class="conference-card">

        <span class="category">
            <?= e($conference['categorie']) ?>
        </span>

        <h1><?= e($conference['titre']) ?></h1>

        <p class="info">
            <strong>Description :</strong><br>
            <?= nl2br(e($conference['description'])) ?>
        </p>

        <p class="info">
            <strong>Date :</strong>
            <?= e(date('d/m/Y à H:i', strtotime($conference['date_event']))) ?>
        </p>

        <p class="info">
            <strong>Lieu :</strong>
            <?= e($conference['lieu']) ?>
        </p>

        <p class="info">
            <strong>Places disponibles :</strong>
            <?= e($conference['nombre_places']) ?>
        </p>

    </section>

    <!-- Programme du conférence -->
    <section>

        <h2 class="section-title">
            Programme de la conférence
        </h2>

        <?php if (count($programmes) > 0): ?>

            <?php foreach ($programmes as $item): ?>

                <div class="programme-item">

                    <div class="programme-time">
                        <?= e(substr($item['heure_debut'], 0, 5)) ?>
                        -
                        <?= e(substr($item['heure_fin'], 0, 5)) ?>
                    </div>

                    <h3><?= e($item['titre']) ?></h3>

                    <?php if (!empty($item['description'])): ?>
                        <p>
                            <?= nl2br(e($item['description'])) ?>
                        </p>
                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-programme">
                Le programme de cette conférence n'est pas encore disponible.
            </div>

        <?php endif; ?>

    </section>

    <!-- Bouton d'inscription -->
    <a href="inscription.php?id=<?= (int)$conference['id'] ?>"
       class="register-btn">
        S'inscrire à cette conférence
    </a>

</main>

<footer>
    Campus Events - Tous droits réservés
</footer>

</body>
</html>
