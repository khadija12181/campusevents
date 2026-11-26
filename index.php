<?php
// Connexion à la base de données
require_once 'db.php';

// Récupération des filtres de recherche et de catégorie
$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

try {
    // Construction dynamique de la requête SQL selon les filtres
    $sql = "SELECT * FROM conferences WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (titre LIKE ? OR lieu LIKE ? OR categorie LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($category !== '') {
        $sql .= " AND categorie = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY date_event ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $conferences = $stmt->fetchAll();

    // Récupération de la liste des catégories uniques pour le filtre
    $catStmt = $pdo->query("SELECT DISTINCT categorie FROM conferences WHERE categorie IS NOT NULL AND categorie <> '' ORDER BY categorie ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    $conferences = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusEvents | La vie universitaire autrement</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --green: #063b2d;
            --green-dark: #042c21;
            --green-soft: #15735c;
            --gold: #e5a93c;
            --gold-hover: #f0b84b;
            --cream: #faf8f3;
            --surface: #ffffff;
            --border: #e6e1d6;
            --ink: #18201c;
            --muted: #5c6660;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            color: var(--ink);
            background: var(--cream);
            font-family: "DM Sans", Arial, sans-serif;
            line-height: 1.45;
        }
        a { color: inherit; text-decoration: none; }
        .container { width: min(1290px, calc(100% - 64px)); margin: auto; }

        /* Navigation */
        .navbar {
            height: 66px;
            background: var(--green-dark);
            color: white;
            border-bottom: 1px solid rgba(229, 169, 60, 0.32);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .nav-inner { height: 100%; display: flex; align-items: center; justify-content: space-between; gap: 25px; }
        .brand { display: flex; align-items: center; gap: 13px; white-space: nowrap; }
        .brand i { color: var(--gold); font-size: 36px; }
        .brand-name { font: 800 26px "Playfair Display", serif; letter-spacing: -.6px; }
        .brand-name span { color: var(--gold); }
        .nav-links { display: flex; align-items: center; gap: 40px; height: 100%; }
        .nav-links a { height: 100%; display: flex; align-items: center; font: 700 15.5px "Playfair Display", serif; position: relative; transition: color .2s; }
        .nav-links a.active, .nav-links a:hover { color: var(--gold); }
        .nav-links a.active::after { content: ""; position: absolute; height: 2px; width: 100%; background: var(--gold); bottom: 12px; left: 0; }
        .signup {
            background: var(--gold); color: var(--green-dark); border-radius: 9px; padding: 10px 18px;
            font-weight: 700; white-space: nowrap; transition: .2s; box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }
        .signup:hover, .hero-btn:hover { background: var(--gold-hover); transform: translateY(-1px); }

        /* Hero */
        .hero {
            min-height: 248px;
            color: white;
            background:
                linear-gradient(90deg, rgba(4,44,33,.97) 0%, rgba(6,59,45,.90) 42%, rgba(6,59,45,.42) 74%, rgba(6,59,45,.20) 100%),
                url("https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=2000&q=90") center 48%/cover no-repeat;
            display: flex; align-items: center;
        }
        .hero-content { padding: 20px 0 24px; max-width: 710px; }
        .eyebrow { color: var(--gold); font: 700 14.5px "Playfair Display", serif; letter-spacing: .5px; margin-bottom: 8px; text-transform: uppercase; }
        .hero h1 { font: 800 clamp(34px, 4vw, 46px)/1.06 "Playfair Display", serif; margin: 0 0 10px; }
        .hero h1 span { color: var(--gold); }
        .hero p { margin: 0 0 18px; font: 500 17.5px "Playfair Display", serif; color: rgba(255,255,255,.92); }
        .hero-btn { display: inline-flex; align-items: center; gap: 11px; background: var(--gold); color: var(--green-dark); padding: 10px 20px; border-radius: 9px; font-weight: 700; transition: .2s; }

        /* Search */
        .main-content { padding: 20px 0 32px; }
        .search-form {
            display: grid;
            grid-template-columns: 220px 1fr 185px;
            gap: 20px;
            margin-bottom: 26px;
            background: var(--surface);
            padding: 14px;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 14px rgba(6, 59, 45, 0.05);
        }
        .field-wrap { position: relative; }
        .field-wrap i { position: absolute; top: 50%; transform: translateY(-50%); color: var(--green-soft); font-size: 16px; pointer-events: none; }
        .category-wrap i { left: 14px; }
        .search-wrap i { left: 15px; font-size: 17px; }
        select, input[type="search"] {
            width: 100%; height: 44px; border: 1px solid #dcd7cb; border-radius: 9px; background: #faf8f3;
            color: var(--ink); font: 500 14.5px "DM Sans", sans-serif; outline: none; transition: .2s;
        }
        select { padding: 0 35px 0 42px; appearance: none; cursor: pointer; }
        input[type="search"] { padding: 0 15px 0 42px; }
        select:focus, input:focus { background: #ffffff; border-color: var(--green-soft); box-shadow: 0 0 0 3px rgba(21, 115, 92, 0.12); }
        .category-wrap .arrow { position: absolute; right: 14px; left: auto; font-size: 12px; color: var(--muted); }
        .search-btn { height: 44px; border: 0; border-radius: 9px; background: var(--green); color: white; font: 700 15.5px "Playfair Display", serif; cursor: pointer; transition: .2s; }
        .search-btn:hover { background: var(--green-soft); }

        /* Event cards */
        .events-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px 28px; }
        .event-card {
            background: var(--surface);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(6, 59, 45, 0.06);
            border: 1px solid var(--border);
            transition: transform .22s ease, box-shadow .22s ease;
            display: flex;
            flex-direction: column;
        }
        .event-card:hover { transform: translateY(-4px); box-shadow: 0 10px 24px rgba(6, 59, 45, 0.12); }
        .event-image { aspect-ratio: 16 / 10; position: relative; overflow: hidden; background: #e8e4da; }
        .event-image img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .35s ease; }
        .event-card:hover .event-image img { transform: scale(1.04); }
        .category-badge {
            position: absolute;
            left: 14px;
            top: 12px;
            background: var(--green);
            color: white;
            padding: 5px 12px;
            border-radius: 999px;
            font: 700 12.5px "DM Sans", sans-serif;
            border: 1px solid rgba(229, 169, 60, 0.45);
        }
        .event-body { padding: 16px 18px 18px; display: flex; flex-direction: column; flex: 1; }
        .event-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .seats-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            color: var(--green-soft);
            background: #ecf7f3;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .seats-badge.full {
            color: #9b1c1c;
            background: #fdecea;
        }
        .event-body h2 { font: 700 17px "Playfair Display", serif; margin: 0 0 12px; min-height: 42px; color: var(--ink); }
        .event-meta { display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 13.5px; flex-wrap: wrap; }
        .event-meta span { display: flex; align-items: center; gap: 7px; min-width: 0; }
        .event-meta i { color: var(--green-soft); font-size: 15px; }
        .event-meta .separator { height: 15px; width: 1px; background: #d6d1c4; flex: 0 0 1px; }
        .details {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            margin: 16px auto 0;
            color: var(--green);
            font: 700 15px "Playfair Display", serif;
            border-bottom: 2px solid var(--gold);
            padding: 0 4px 2px;
            transition: color .2s;
        }
        .details:hover { color: var(--green-soft); }
        .empty { grid-column: 1/-1; text-align: center; padding: 44px 18px; background: var(--surface); border-radius: 12px; border: 1px solid var(--border); color: var(--muted); }
        .empty i { color: var(--green); font-size: 30px; display: block; margin-bottom: 10px; }

        /* Footer */
        footer { background: var(--green-dark); color: white; padding: 26px 0; border-top: 2px solid rgba(229, 169, 60, 0.35); }
        .footer-grid { display: grid; grid-template-columns: 1.35fr 1fr 1.2fr .7fr; gap: 35px; align-items: center; }
        .footer-brand { border-right: 1px solid rgba(229, 169, 60, 0.45); padding-right: 24px; }
        .footer-brand .brand i { font-size: 44px; }
        .footer-brand .brand-name { font-size: 28px; }
        .tagline { font: italic 600 15px "Playfair Display", serif; margin: 8px 0 0; color: rgba(255,255,255,.88); }
        .footer-col { min-height: 77px; border-right: 1px solid rgba(229, 169, 60, 0.45); padding: 0 22px 0 10px; }
        .footer-col h3 { color: var(--gold); font: 700 18px "Playfair Display", serif; margin: 0 0 8px; }
        .footer-col p { margin: 5px 0; font-size: 14px; line-height: 1.55; color: rgba(255,255,255,.9); }
        .footer-col p i { width: 21px; font-size: 15px; color: var(--gold); }
        .social { border: 0; padding-right: 0; }
        .social-icons { display: flex; gap: 14px; margin-top: 12px; }
        .social-icons a { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 50%; background: white; color: var(--green-dark); font-size: 16px; transition: .2s; }
        .social-icons a:hover { background: var(--gold); transform: translateY(-1px); }

        @media (max-width: 950px) {
            .nav-links { gap: 18px; }
            .brand-name { font-size: 23px; }
            .search-form { grid-template-columns: 1fr 1fr; }
            .search-btn { grid-column: 1 / -1; }
            .events-grid { grid-template-columns: repeat(2, 1fr); gap: 18px; }
            .footer-grid { grid-template-columns: 1fr 1fr; }
            .footer-brand, .footer-col { border-right: 0; }
        }
        @media (max-width: 680px) {
            .container { width: min(100% - 30px, 520px); }
            .navbar { height: auto; padding: 13px 0; }
            .nav-inner { flex-wrap: wrap; }
            .nav-links { order: 3; width: 100%; overflow-x: auto; gap: 23px; height: 35px; }
            .search-form { grid-template-columns: 1fr; gap: 12px; }
            .events-grid { grid-template-columns: 1fr; }
            .footer-grid { grid-template-columns: 1fr; gap: 22px; }
            .footer-brand { padding: 0; }
            .footer-col { min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>

<header class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="index.php">
            <i class="fa-solid fa-graduation-cap"></i>
            <span class="brand-name">Campus<span>Events</span></span>
        </a>
        <nav class="nav-links">
            <a class="active" href="index.php">Accueil</a>
            <a href="#evenements">Événements</a>
            <a href="#recherche">Recherche</a>
            <a href="#contact">Contact</a>
        </nav>
        <a class="signup" href="inscription.php"><i class="fa-solid fa-user"></i>&nbsp; S’inscrire</a>
    </div>
</header>

<section class="hero">
    <div class="container hero-content">
        <div class="eyebrow">LA VIE UNIVERSITAIRE AUTREMENT</div>
        <h1>Découvrez les événements<br>de votre <span>campus.</span></h1>
        <p>Conférences, ateliers et rencontres universitaires, au même endroit.</p>
        <a class="hero-btn" href="#evenements">Découvrir les événements <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</section>

<main class="main-content" id="evenements">
    <div class="container">
        <!-- Formulaire de recherche et filtres connectés à la base de données -->
        <form class="search-form" method="GET" action="index.php" id="recherche">
            <div class="field-wrap category-wrap">
                <i class="fa-solid fa-grip"></i>
                <select name="category" aria-label="Choisir une catégorie">
                    <option value="">Catégories</option>
                    <?php foreach ($categories as $item): ?>
                        <option value="<?= htmlspecialchars($item) ?>" <?= $category === $item ? 'selected' : '' ?>>
                            <?= htmlspecialchars($item) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <i class="fa-solid fa-chevron-down arrow"></i>
            </div>
            <div class="field-wrap search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un événement...">
            </div>
            <button class="search-btn" type="submit">Rechercher</button>
        </form>

        <!-- Grille des événements dynamique -->
        <div class="events-grid">
            <?php if (count($conferences) > 0): ?>
                <?php foreach ($conferences as $conf): ?>
                    <?php $places = isset($conf['nombre_places']) ? (int)$conf['nombre_places'] : null; ?>
                    <article class="event-card">
                        <div class="event-image">
                            <img src="<?= htmlspecialchars($conf['image']) ?>" alt="<?= htmlspecialchars($conf['titre']) ?>">
                            <span class="category-badge"><?= htmlspecialchars($conf['categorie']) ?></span>
                        </div>
                        <div class="event-body">
                            <?php if ($places !== null): ?>
                                <div class="event-top-row">
                                    <span class="seats-badge <?= $places <= 0 ? 'full' : '' ?>">
                                        <i class="fa-solid fa-chair"></i>
                                        <?= $places > 0 ? $places . ' places restantes' : 'Complet' ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <h2><?= htmlspecialchars($conf['titre']) ?></h2>
                            <div class="event-meta">
                                <span><i class="fa-regular fa-calendar-days"></i><?= date('d M Y', strtotime($conf['date_event'])) ?></span>
                                <span class="separator"></span>
                                <span><i class="fa-solid fa-location-dot"></i><?= htmlspecialchars($conf['lieu']) ?></span>
                            </div>
                            <a class="details" href="inscription.php?id=<?= (int)$conf['id'] ?>">Voir les détails <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">
                    <i class="fa-regular fa-face-frown"></i>
                    Aucun événement ne correspond à votre recherche.
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<footer id="contact">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="index.php">
                <i class="fa-solid fa-graduation-cap"></i>
                <span class="brand-name">Campus<span>Events</span></span>
            </a>
            <p class="tagline">Ensemble pour une vie universitaire dynamique.</p>
        </div>
        <div class="footer-col">
            <h3>Contact</h3>
            <p><i class="fa-solid fa-envelope"></i> contact@campusevents.ma</p>
            <p><i class="fa-solid fa-phone"></i> +212 6 12 34 56 78</p>
        </div>
        <div class="footer-col">
            <h3>Localisation</h3>
            <p><i class="fa-solid fa-location-dot"></i> Campus Principal, Université<br> &nbsp;&nbsp; Béni Mellal, Maroc</p>
        </div>
        <div class="footer-col social">
            <h3>Suivez-nous</h3>
            <div class="social-icons">
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>
    </div>
</footer>
</body>
</html>