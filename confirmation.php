<<?php
// Connexion à la base de données
require_once 'config/db.php';

// Récupération sécurisée de l'ID de l'inscription depuis l'URL
$inscription_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$data = null;

if ($inscription_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT I.*, C.titre AS event_titre, C.date_event, C.lieu, C.categorie AS event_categorie
            FROM inscriptions I
            LEFT JOIN conferences C ON I.evenement_id = C.id
            WHERE I.id = ?
        ");
        $stmt->execute([$inscription_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $data = $row;
        }
    } catch (PDOException $e) {
        $data = null;
    }
}

function formatDisplayName(?string $value): string {
    $clean = trim((string)$value);
    if ($clean === '') {
        return 'N/A';
    }
    if (function_exists('mb_convert_case')) {
        return mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
    return ucwords(strtolower($clean));
}

$ticketCode = $data ? str_pad((string)$data['id'], 6, '0', STR_PAD_LEFT) : '000000';
$formattedDate = ($data && !empty($data['date_event']))
    ? date('d/m/Y à H\hi', strtotime($data['date_event']))
    : 'Non précisée';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusEvents - Billet de Réservation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --green-dark: #052f24;
            --green-soft: #eaf5f0;
            --gold: #efbd43;
            --gold-dark: #c49322;
            --cream: #f7f4ec;
            --ink: #171916;
            --muted: #5e635e;
            --border: #e3dec9;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: var(--ink);
            background: var(--cream);
            font-family: "DM Sans", Arial, sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container-main {
            width: min(880px, calc(100% - 36px));
            margin: auto;
        }

        /* Navigation */
        .navbar {
            height: 66px;
            background: var(--green-dark);
            color: #ffffff;
            border-bottom: 1px solid rgba(239, 189, 67, 0.35);
        }

        .nav-inner {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: min(1200px, calc(100% - 40px));
            margin: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand i {
            color: var(--gold);
            font-size: 30px;
        }

        .brand-name {
            font: 800 24px "Playfair Display", serif;
        }

        .brand-name span {
            color: var(--gold);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
            height: 100%;
        }

        .nav-links a {
            height: 100%;
            display: flex;
            align-items: center;
            font: 700 15px "Playfair Display", serif;
        }

        .nav-links a:hover {
            color: var(--gold);
        }

        /* En-tête */
        .page-header {
            background: var(--green-dark);
            color: #ffffff;
            padding: 28px 0 60px 0;
        }

        .header-content {
            width: min(880px, calc(100% - 36px));
            margin: auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 {
            font: 800 28px "Playfair Display", serif;
            margin: 0;
            color: #ffffff;
        }

        .page-header i.fa-circle-check {
            color: #2ecc71;
            font-size: 26px;
        }

        /* Carte de réservation */
        .confirmation-section {
            padding: 0 0 48px 0;
            margin-top: -36px;
        }

        .ticket-card {
            background: #ffffff;
            border: 2px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(5, 47, 36, 0.08);
        }

        .ticket-banner {
            background: var(--green-dark);
            color: #ffffff;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            border-bottom: 4px solid var(--gold);
        }

        .ticket-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ticket-brand i {
            color: var(--gold);
            font-size: 24px;
        }

        .ticket-brand-title {
            font: 800 19px "Playfair Display", serif;
            margin: 0;
        }

        .ticket-brand-sub {
            font-size: 12px;
            color: #d9e5e0;
            margin: 2px 0 0 0;
        }

        .ticket-meta-right {
            text-align: right;
        }

        .ticket-code {
            font-weight: 700;
            font-size: 14px;
            color: var(--gold);
            letter-spacing: 0.5px;
        }

        .ticket-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            background: var(--green-soft);
            color: var(--green-dark);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .ticket-body {
            padding: 26px 32px;
        }

        .event-highlight {
            background: #fdfbf7;
            border: 1px solid #e6dec8;
            border-left: 5px solid var(--gold);
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 22px;
        }

        .event-category-tag {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--green-dark);
            background: rgba(239, 189, 67, 0.25);
            padding: 4px 10px;
            border-radius: 6px;
            margin-bottom: 8px;
        }

        .event-highlight h2 {
            font: 800 22px "Playfair Display", serif;
            color: var(--green-dark);
            margin: 0 0 12px 0;
        }

        .event-details-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 18px;
        }

        .event-details-list li {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 14px;
            color: var(--ink);
        }

        .event-details-list i {
            color: var(--gold-dark);
            width: 16px;
            text-align: center;
        }

        .section-title {
            font: 700 16px "Playfair Display", serif;
            color: var(--green-dark);
            margin: 0 0 12px 0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }

        .info-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .info-group label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .info-box {
            background: #fdfbf7;
            border: 1px solid #e6dec8;
            border-radius: 8px;
            padding: 10px 13px;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink);
        }

        .ticket-footer-note {
            border-top: 1px dashed #d5ceb8;
            padding-top: 14px;
            font-size: 12.5px;
            color: var(--muted);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .actions-bar {
            margin-top: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-download {
            background-color: var(--gold);
            color: var(--green-dark);
            font: 700 15px "Playfair Display", serif;
            border: none;
            padding: 12px 26px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-download:hover {
            background-color: var(--gold-dark);
        }

        .btn-back {
            background-color: #ffffff;
            color: var(--green-dark);
            font: 700 14px "DM Sans", sans-serif;
            border: 1px solid #d4cdb8;
            padding: 11px 18px;
            border-radius: 8px;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back:hover {
            background-color: #f2efe6;
        }

        .not-found-box {
            text-align: center;
            padding: 24px 0;
        }

        .not-found-box h2 {
            font: 800 22px "Playfair Display", serif;
            color: var(--green-dark);
            margin-bottom: 10px;
        }

        .not-found-box p {
            color: var(--muted);
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .info-grid,
            .event-details-list {
                grid-template-columns: 1fr;
            }

            .ticket-body {
                padding: 20px 18px;
            }

            .ticket-meta-right {
                text-align: left;
            }
        }

        /* التنسيق النهائي للطباعة وحفظ PDF */
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            body {
                background: #ffffff !important;
            }

            .navbar,
            .page-header,
            .actions-bar,
            .no-print {
                display: none !important;
            }

            .container-main,
            .confirmation-section {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .ticket-card {
                box-shadow: none !important;
                border: 2px solid #052f24 !important;
                border-radius: 10px !important;
            }

            .ticket-banner {
                padding: 14px 20px !important;
            }

            .ticket-body {
                padding: 18px 22px !important;
            }

            .event-details-list {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .info-grid {
                grid-template-columns: repeat(3, 1fr) !important;
            }

            .ticket-banner,
            .event-highlight,
            .info-box,
            .ticket-status,
            .event-category-tag {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

<header class="navbar no-print">
    <div class="nav-inner">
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
    </div>
</header>

<div class="page-header no-print">
    <div class="header-content">
        <h1>Confirmation d'Inscription</h1>
        <i class="fa-solid fa-circle-check"></i>
    </div>
</div>

<div class="container-main confirmation-section">
    <div class="ticket-card">
        <?php if ($data): ?>
            <div class="ticket-banner">
                <div class="ticket-brand">
                    <i class="fa-solid fa-ticket"></i>
                    <div>
                        <p class="ticket-brand-title">CampusEvents — Billet de Réservation</p>
                        <p class="ticket-brand-sub">À présenter à l'entrée de l'événement</p>
                    </div>
                </div>
                <div class="ticket-meta-right">
                    <div class="ticket-code">RÉF : #<?= htmlspecialchars($ticketCode) ?></div>
                    <div class="ticket-status">
                        <i class="fa-solid fa-check"></i> Place Réservée
                    </div>
                </div>
            </div>

            <div class="ticket-body">
                <div class="event-highlight">
                    <span class="event-category-tag">
                        <?= htmlspecialchars($data['event_categorie'] ?? 'Événement') ?>
                    </span>
                    <h2><?= htmlspecialchars($data['event_titre'] ?? 'Événement universitaire') ?></h2>
                    <ul class="event-details-list">
                        <li>
                            <i class="fa-regular fa-calendar-days"></i>
                            <span><strong>Date :</strong> <?= htmlspecialchars($formattedDate) ?></span>
                        </li>
                        <li>
                            <i class="fa-solid fa-location-dot"></i>
                            <span><strong>Lieu :</strong> <?= htmlspecialchars($data['lieu'] ?? 'Non précisé') ?></span>
                        </li>
                    </ul>
                </div>

                <h3 class="section-title">Informations du Participant</h3>
                <div class="info-grid">
                    <div class="info-group">
                        <label>Nom</label>
                        <div class="info-box"><?= htmlspecialchars(formatDisplayName($data['nom'] ?? '')) ?></div>
                    </div>
                    <div class="info-group">
                        <label>Prénom</label>
                        <div class="info-box"><?= htmlspecialchars(formatDisplayName($data['prenom'] ?? '')) ?></div>
                    </div>
                    <div class="info-group">
                        <label>CNI</label>
                        <div class="info-box"><?= htmlspecialchars(strtoupper(trim((string)($data['cni'] ?? 'N/A')))) ?></div>
                    </div>
                    <div class="info-group">
                        <label>Université / Établissement</label>
                        <div class="info-box"><?= htmlspecialchars($data['universite'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-group">
                        <label>Statut</label>
                        <div class="info-box"><?= htmlspecialchars($data['statut'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-group">
                        <label>N° Billet</label>
                        <div class="info-box">#<?= htmlspecialchars($ticketCode) ?></div>
                    </div>
                </div>

                <div class="ticket-footer-note">
                    <span><i class="fa-solid fa-shield-halved"></i> Réservation confirmée — présentation d'une pièce d'identité possible à l'entrée.</span>
                    <span>CampusEvents</span>
                </div>

                <div class="actions-bar no-print">
                    <button type="button" class="btn-download" onclick="window.print()">
                        <i class="fa-solid fa-file-pdf"></i> Télécharger / Imprimer en PDF
                    </button>
                    <a href="index.php" class="btn-back">
                        <i class="fa-solid fa-arrow-left"></i> Retour aux événements
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="ticket-body not-found-box">
                <h2>Réservation introuvable</h2>
                <p>Aucune inscription correspondante n'a été trouvée pour cet identifiant.</p>
                <a href="index.php" class="btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>