<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formattedTotal = number_format((float)($_SESSION['checkout_amount'] ?? 0), 2, ',', ' ');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement | MVC Natif</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header" role="banner">
        <div class="nav-container">
            <a href="index.php?action=dashboard" class="brand-title">MVC Natif</a>
            <nav role="navigation" aria-label="Navigation checkout">
                <ul class="nav-menu">
                    <li><a href="index.php?action=products" class="nav-link">Produits</a></li>
                    <li><a href="index.php?action=logout" class="nav-link">Déconnexion</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-wrapper" role="main">
        <section class="auth-container">
            <article class="card">
                <h1 class="page-title">Récapitulatif de commande</h1>

                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Quantité</th>
                                <th>Sous-total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= $escape($item['designation']) ?></td>
                                    <td><?= $escape($item['quantity']) ?></td>
                                    <td><?= number_format((float)$item['subtotal'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <p><strong>Total à payer : <?= $escape($formattedTotal) ?> €</strong></p>

                <div id="paypal-button-container"></div>
                <div id="checkout-message" class="alert" style="display:none;" role="status"></div>

                <div class="auth-footer-links">
                    <a href="index.php?action=products">Retour aux produits</a>
                </div>
            </article>
        </section>
    </main>

    <footer class="site-footer" role="contentinfo">
        <p>&copy; 2026 Projet Fil Rouge MVC Natif - Programmation Web M1</p>
    </footer>

    <script src="https://www.paypal.com/sdk/js?client-id=<?= urlencode($paypalClientId) ?>&currency=EUR"></script>
    <script>
        const messageBox = document.getElementById('checkout-message');

        function showMessage(text, isError = false) {
            messageBox.style.display = 'block';
            messageBox.className = 'alert ' + (isError ? 'alert-error' : 'alert-success');
            messageBox.textContent = text;
        }

        paypal.Buttons({
            createOrder: function() {
                return fetch('index.php?action=checkout-create-order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                })
                .then(async (res) => {
                    const data = await res.json();
                    if (!res.ok || !data.id) {
                        throw new Error(data.error || 'Erreur lors de la création de la commande.');
                    }
                    return data.id;
                });
            },

            onApprove: function(data) {
                return fetch('index.php?action=checkout-capture-order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ orderID: data.orderID })
                })
                .then(async (res) => {
                    const details = await res.json();
                    if (!res.ok || details.status !== 'COMPLETED') {
                        throw new Error(details.error || "Le paiement n'a pas été finalisé.");
                    }
                    showMessage('Paiement validé ! Référence transaction : ' + details.id, false);
                })
                .catch((err) => {
                    showMessage(err.message || 'Erreur lors de la capture du paiement.', true);
                });
            },

            onCancel: function() {
                showMessage('Paiement annulé.', true);
            },

            onError: function(err) {
                console.error('Erreur PayPal SDK :', err);
                showMessage('Une erreur PayPal est survenue.', true);
            }
        }).render('#paypal-button-container');
    </script>
</body>
</html>