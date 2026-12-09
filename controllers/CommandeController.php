<?php

require_once __DIR__ . '/../models/ProductModel.php';

class CommandeController
{
    private ProductModel $productModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

        $this->productModel = new ProductModel();
    }

    public function addToCart(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendJson(['message' => 'Méthode non autorisée.'], 405);
        }

        if (!isset($_SESSION['user']['user_id'])) {
            $this->sendJson(['message' => 'Connectez-vous pour utiliser le panier.'], 401);
        }

        if (!$this->hasValidCsrfToken()) {
            $this->sendJson(['message' => 'La demande a expiré. Rechargez la page.'], 403);
        }

        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

        if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
            $this->sendJson(['message' => 'Produit ou quantité invalide.'], 400);
        }

        $product = $this->productModel->findById($productId);

        if ($product === null || $quantity > (int) $product['stock_p']) {
            $this->sendJson(['message' => 'Produit indisponible ou stock insuffisant.'], 400);
        }

        $newQuantity = (int) ($_SESSION['cart'][$productId] ?? 0) + $quantity;

        if ($newQuantity > (int) $product['stock_p']) {
            $this->sendJson(['message' => 'La quantité dépasse le stock disponible.'], 400);
        }

        $_SESSION['cart'][$productId] = $newQuantity;

        $this->sendJson([
            'message' => 'Produit ajouté au panier.',
            'cartCount' => array_sum($_SESSION['cart']),
        ]);
    }

    public function shoppingCart(): void
    {
        $this->requireAuthentication();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->hasValidCsrfToken()) {
                $error = 'La demande a expiré. Rechargez la page.';
            } else {
                $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

                if ($productId === false || $productId < 1 || $quantity === false || $quantity < 0) {
                    $error = 'Produit ou quantité invalide.';
                } elseif ($quantity === 0) {
                    unset($_SESSION['cart'][$productId]);
                } else {
                    $product = $this->productModel->findById($productId);

                    if ($product === null || $quantity > (int) $product['stock_p']) {
                        $error = 'Quantité indisponible : vérifiez le stock.';
                    } else {
                        $_SESSION['cart'][$productId] = $quantity;
                    }
                }

                if ($error === '') {
                    header('Location: index.php?action=shopping-cart');
                    exit;
                }
            }
        }

        $items = [];
        $totalHT = 0.0;

        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = $this->productModel->findById((int) $productId);

            if ($product === null || (int) $quantity < 1) {
                continue;
            }

            $priceHT = (float) $product['prix_ht'];

            if ($product['ppromo'] !== null && $product['ppromo'] !== '') {
                $priceHT *= 1 - ((int) $product['ppromo'] / 100);
            }

            $lineHT = round($priceHT * (int) $quantity, 2);
            $totalHT += $lineHT;

            $items[] = [
                'product' => $product,
                'quantity' => (int) $quantity,
                'priceHT' => round($priceHT, 2),
                'lineHT' => $lineHT,
            ];
        }

        $totalHT = round($totalHT, 2);
        $tvaRate = 0.20;
        $tva = round($totalHT * $tvaRate, 2);
        $shipping = $items === [] ? 0.0 : 5.90;
        $totalTTC = round($totalHT + $tva + $shipping, 2);

        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        $csrfToken = $_SESSION['csrf_token'];

        require __DIR__ . '/../views/commande/panier.php';    
    }

    private function requireAuthentication(): void
    {
        if (!isset($_SESSION['user']['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postedToken = $_POST['csrf_token'] ?? '';

        return is_string($sessionToken)
            && is_string($postedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $postedToken);
    }

    private function sendJson(array $payload, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_THROW_ON_ERROR);
        exit;
    }
}