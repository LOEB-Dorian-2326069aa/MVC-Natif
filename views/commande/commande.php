<!DOCTYPE html>
<html lang="fr">
    <!-- Vue de la commande/panier  -->
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Détails de la ligne de commande pour la commande spécifique">
        <meta name="author" content="Étudiant M1">
        <meta name="copyright" content="© 2026 M1 Web Application">
        <title>Détails de la ligne de commande | Portail MVC Natif</title>
        <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
        <link rel="stylesheet" href="assets/css/style.css?v=20261109">
    </head>
    <body>
        <header class="site-header" role="banner">
            <div class="nav-container">
                <a href="index.php?action=dashboard" class="brand-title">
                    MVC Natif
                </a>
                <nav role="navigation" aria-label="Navigation utilisateur">
                    <ul class="nav-menu">
                        <li><span class="nav-link active">Bienvenue, <?= htmlspecialchars($user['user_login'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li><a href="index.php?action=catalogue" class="nav-link">Catalogue</a></li>
                        <li><a href="index.php?action=orders" class="nav-link">Mes commandes</a></li>
                        <li><a href="index.php?action=logout" class="nav-link">Déconnexion</a></li>
                    </ul>
                </nav>
            </div>
        </header>
        <main class="site-main" role="main">
            <section class="commande-details">
                <h1 class="page-title">Panier</h1>
                <h2 class="page-subtitle">Lignes de commande</h2>
                <div class="commande-totals">
                    <p><strong>Total HT :</strong> <?= htmlspecialchars((string)($commande['total_ht'] ?? ''),ENT_QUOTES, 'UTF-8') ?> €</p>
                    <p><strong>TVA :</strong> <?= htmlspecialchars((string)($commande['tva'] ?? ''), ENT_QUOTES, 'UTF-8') ?> €</p>
                    <p><strong>Frais de livraison :</strong> <?= htmlspecialchars((string)($commande['frais_livraison'] ?? ''), ENT_QUOTES, 'UTF-8') ?> €</p>
                    <p><strong>Total TTC :</strong> <?= htmlspecialchars((string)($commande['total_ttc'] ?? ''), ENT_QUOTES, 'UTF-8') ?> €</p>
                </div>
                <div class="commande-actions">
                    <a href="index.php?action=orders" class="btn btn-primary">Retour à mes commandes</a>
                </div>
            </section>
        </main>
        <footer class="site-footer" role="contentinfo">
            <p>&copy; 2026 Projet Fil Rouge MVC Natif - Programmation Web M1</p>
        </footer>
    </body>
</html>