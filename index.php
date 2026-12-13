<?php
// Connexion à la base de données
require_once 'config/db.php';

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
    <link rel="stylesheet" href="assets/css/style.css">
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
                            <a class="details" href="details.php?id=<?= (int)$conf['id'] ?>">Voir les détails <i class="fa-solid fa-arrow-right"></i></a>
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