<?php
$escape = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Détails de la ligne de commande pour la commande spécifique">
    <meta name="author" content="Étudiant M1">
    <meta name="copyright" content="© 2026 M1 Web Application">
    <title>Catalogue | Portail MVC Natif</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css?v=20261117">
</head>
<body>
    <header class="site-header" role="banner">
        <div class="nav-container">
            <a href="index.php?action=dashboard" class="brand-title">
                MVC Natif
            </a>
            <nav role="navigation" aria-label="Navigation utilisateur">
                <ul class="nav-menu">
                    <li><a href="index.php?action=catalogue" class="nav-link">Catalogue</a></li>
                    <li><a href="index.php?action=shopping-cart" class="nav-link">Panier <span id="cart-count">(<?= $escape($cartCount) ?>)</span></a></li>
                    <li><a href="index.php?action=logout" class="nav-link">Déconnexion</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main class="site-main" role="main">
        <section class="catalogue">
            <h1 class="page-title">Catalogue de produits</h1>
            <p id="cart-feedback" class="cart-feedback" role="status" aria-live="polite"></p>
            <form method="GET" action="index.php" class="product-filter catalogue-filter">
                <input type="hidden" name="action" value="catalogue">
                <label for="catalogue-type-filter">Filtrer par catégorie</label>
                <select id="catalogue-type-filter" name="type">
                    <option value="">Tous les types</option>
                    <?php foreach ($productTypes as $productType): ?>
                        <option value="<?= $escape($productType) ?>"<?= $selectedType === $productType ? ' selected' : '' ?>>
                            <?= $escape($productType) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-auto">Filtrer</button>
                <?php if ($selectedType !== null): ?>
                    <a href="index.php?action=catalogue" class="btn btn-small">Réinitialiser</a>
                <?php endif; ?>
            </form>

            <p class="catalogue-results" aria-live="polite">
                <?= $escape($totalProducts) ?> produit<?= $totalProducts > 1 ? 's' : '' ?>
                <?php if ($totalPages > 1): ?>
                    <span>— page <?= $escape($currentPage) ?> sur <?= $escape($totalPages) ?></span>
                <?php endif; ?>
            </p>
            <div class="product-grid">
                <?php if (empty($products)): ?>
                    <p class="catalogue-empty">Aucun produit disponible pour le moment.</p>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <article class="product-card">
                        <div class="product-image-wrap">
                            <?php if ($product['ppromo'] !== null && $product['ppromo'] !== ''): ?>
                                <span class="product-badge">-<?= $escape($product['ppromo']) ?> %</span>
                            <?php endif; ?>
                            <img src="<?= !empty($product['has_image']) ? 'index.php?action=product-image&amp;id=' . $escape($product['id_p']) : 'assets/images/default-product.png' ?>" alt="Image de <?= $escape($product['designation_p']) ?>" width="300" height="240" loading="lazy">
                        </div>
                        <div class="product-card-content">
                            <p class="product-type"><?= $escape($product['type_p']) ?></p>
                            <h2 class="product-title"><?= $escape($product['designation_p']) ?></h2>
                            <p class="product-stock<?= (int)$product['stock_p'] < 1 ? ' out-of-stock' : '' ?>">
                                <?= (int)$product['stock_p'] > 0 ? 'En stock : ' . $escape($product['stock_p']) : 'Rupture de stock' ?>
                            </p>
                            <p class="product-price">
                            <?php if ($product['ppromo'] !== null && $product['ppromo'] !== ''): ?>
                                <del><?= number_format((float)$product['prix_ht'], 2, ',', ' ') ?> €</del>
                                <strong><?= number_format((float)$product['prix_ht'] * (1 - ((int)$product['ppromo'] / 100)), 2, ',', ' ') ?> €</strong>
                            <?php else: ?>
                                <strong><?= number_format((float)$product['prix_ht'], 2, ',', ' ') ?> €</strong>
                            <?php endif; ?>
                            </p>
                            <form class="add-to-cart-form" method="POST" action="index.php?action=add-to-cart">
                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="product_id" value="<?= $escape($product['id_p']) ?>">

                                <label for="quantity-<?= $escape($product['id_p']) ?>">Quantité</label>
                                <input
                                    type="number"
                                    id="quantity-<?= $escape($product['id_p']) ?>"
                                    name="quantity"
                                    min="1"
                                    max="<?= $escape($product['stock_p']) ?>"
                                    value="1"
                                    required<?= (int)$product['stock_p'] < 1 ? ' disabled' : '' ?>
                                >

                                <button type="submit" class="btn btn-primary"<?= (int)$product['stock_p'] < 1 ? ' disabled' : '' ?>>
                                    Ajouter au panier
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $firstPage = max(1, $currentPage - 2);
                $lastPage = min($totalPages, $firstPage + 4);
                $firstPage = max(1, $lastPage - 4);
                $pageUrl = static fn (int $page): string => 'index.php?' . http_build_query([
                    'action' => 'catalogue',
                    'type' => $selectedType,
                    'page' => $page,
                ]);
                ?>
                <nav aria-label="Pagination du catalogue" class="pagination-container">
                    <ul class="pagination">
                        <li>
                            <?php if ($currentPage > 1): ?>
                                <a href="<?= $escape($pageUrl($currentPage - 1)) ?>" aria-label="Page précédente">Précédent</a>
                            <?php else: ?>
                                <span class="disabled" aria-disabled="true">Précédent</span>
                            <?php endif; ?>
                        </li>
                        <?php for ($page = $firstPage; $page <= $lastPage; $page++): ?>
                            <li>
                                <?php if ($page === $currentPage): ?>
                                    <span class="active" aria-current="page"><?= $escape($page) ?></span>
                                <?php else: ?>
                                    <a href="<?= $escape($pageUrl($page)) ?>"><?= $escape($page) ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endfor; ?>
                        <li>
                            <?php if ($currentPage < $totalPages): ?>
                                <a href="<?= $escape($pageUrl($currentPage + 1)) ?>" aria-label="Page suivante">Suivant</a>
                            <?php else: ?>
                                <span class="disabled" aria-disabled="true">Suivant</span>
                            <?php endif; ?>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </section>
    </main>
    <footer class="site-footer" role="contentinfo">
        <p>&copy; 2026 M1 Web Application. Tous droits réservés.</p>
    </footer>
    <script src="assets/js/catalogue.js" defer></script>
</body>
</html>