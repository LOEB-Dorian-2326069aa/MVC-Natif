<?php
$escape = static fn ($value): string =>
    htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$money = static fn ($value): string =>
    number_format((float) $value, 2, ',', ' ') . ' €';
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mon panier | MVC Natif</title>
        <link rel="stylesheet" href="assets/css/style.css?v=20261207">
    </head>
    <body>
        <header class="site-header">
            <div class="nav-container">
                <a href="index.php?action=dashboard" class="brand-title">MVC Natif</a>
                <nav aria-label="Navigation utilisateur">
                    <ul class="nav-menu">
                        <li><a href="index.php?action=catalogue" class="nav-link">Catalogue</a></li>
                        <li><a href="index.php?action=shopping-cart" class="nav-link active">Panier</a></li>
                        <li><a href="index.php?action=logout" class="nav-link">Déconnexion</a></li>
                    </ul>
                </nav>
            </div>
        </header>

        <main class="cart-page">
            <div class="cart-heading">
                <div>
                    <h1 class="page-title">Mon panier</h1>
                    <p class="page-subtitle">Vérifiez vos articles avant de continuer.</p>
                </div>
                <a href="index.php?action=catalogue" class="btn btn-secondary cart-continue">
                    Continuer mes achats
                </a>
            </div>

            <?php if ($error !== ''): ?>
                <p class="alert alert-error" role="alert"><?= $escape($error) ?></p>
            <?php endif; ?>

            <?php if ($items === []): ?>
                <section class="cart-empty card">
                    <h2>Votre panier est vide</h2>
                    <p>Parcourez le catalogue pour trouver des produits.</p>
                    <a href="index.php?action=catalogue" class="btn btn-primary">
                        Voir le catalogue
                    </a>
                </section>
            <?php else: ?>
                <div
                    id="cart"
                    class="cart-layout"
                    data-vat-rate="<?= $escape($tvaRate) ?>"
                    data-shipping="<?= $escape($shipping) ?>"
                >
                    <section class="cart-items" aria-label="Articles du panier">
                        <?php foreach ($items as $item): ?>
                            <article
                                class="cart-item cart-row"
                                data-price-ht="<?= $escape($item['priceHT']) ?>"
                            >
                                <div class="cart-item-info">
                                    <h2><?= $escape($item['product']['designation_p']) ?></h2>
                                    <p>Prix unitaire HT : <?= $money($item['priceHT']) ?></p>
                                    <p class="cart-stock">En stock : <?= $escape($item['product']['stock_p']) ?></p>
                                </div>

                                <form method="POST" action="index.php?action=shopping-cart" class="cart-update">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $escape($item['product']['id_p']) ?>"
                                    >
                                    <label for="quantity-<?= $escape($item['product']['id_p']) ?>">
                                        Quantité
                                    </label>
                                    <input
                                        class="cart-quantity"
                                        id="quantity-<?= $escape($item['product']['id_p']) ?>"
                                        type="number"
                                        name="quantity"
                                        min="0"
                                        max="<?= $escape($item['product']['stock_p']) ?>"
                                        value="<?= $escape($item['quantity']) ?>"
                                        required
                                    >
                                    <button type="submit" class="btn btn-secondary btn-small">
                                        Mettre à jour
                                    </button>
                                    <small>Entrez 0 pour retirer l’article.</small>
                                </form>

                                <p class="cart-item-total">
                                    Sous-total HT :
                                    <strong class="line-total"><?= $money($item['lineHT']) ?></strong>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </section>

                    <aside class="cart-summary" aria-label="Récapitulatif de la commande">
                        <h2>Récapitulatif</h2>
                        <p><span>Total HT</span><strong id="total-ht"><?= $money($totalHT) ?></strong></p>
                        <p><span>TVA (20 %)</span><strong id="total-vat"><?= $money($tva) ?></strong></p>
                        <p><span>Livraison</span><strong id="total-shipping"><?= $money($shipping) ?></strong></p>
                        <p class="cart-grand-total">
                            <span>Total TTC</span>
                            <strong id="total-ttc"><?= $money($totalTTC) ?></strong>
                        </p>
                        <a href="index.php?action=checkout" class="btn btn-primary cart-pay-button">
                            Payer ma commande
                        </a>
                        <p class="cart-secure-note">Le total inclut la TVA et les frais de livraison.</p>
                    </aside>
                </div>
            <?php endif; ?>
        </main>

        <footer class="site-footer">
            <p>&copy; 2026 M1 Web Application. Tous droits réservés.</p>
        </footer>

        <script src="assets/js/catalogue.js" defer></script>
    </body>
</html>