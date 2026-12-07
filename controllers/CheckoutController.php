<?php

require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../services/paypal/paypal.php';

class CheckoutController
{
    private ProductModel $productModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->productModel = new ProductModel();
    }

    public function index(): void
    {
        $this->requireAuthentication();

        $productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
        $quantityInput = filter_input(INPUT_GET, 'qty', FILTER_VALIDATE_INT);
        $quantity = (is_int($quantityInput) && $quantityInput > 0) ? $quantityInput : 1;

        $product = null;
        if ($productId) {
            $product = $this->productModel->findById($productId);
        }

        // Calcul du montant côté serveur (avec promotion éventuelle)
        if ($product !== null) {
            $unitPrice = (float)$product['prix_ht'];
            if (!empty($product['ppromo'])) {
                $unitPrice *= (1 - ((int)$product['ppromo'] / 100));
            }
            $totalAmount = round($unitPrice * $quantity, 2);
            $items = [[
                'designation' => $product['designation_p'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $totalAmount,
            ]];
        } else {
            // Montant par défaut si aucun produit n'est passé en paramètre
            $totalAmount = 25.00;
            $items = [[
                'designation' => 'Commande standard',
                'quantity' => 1,
                'unit_price' => $totalAmount,
                'subtotal' => $totalAmount,
            ]];
        }

        // On mémorise le montant officiel en session pour createOrder()
        $_SESSION['checkout_amount'] = number_format($totalAmount, 2, '.', '');

        $envFile = __DIR__ . '/../.env';
        $env = is_file($envFile) ? (parse_ini_file($envFile) ?: []) : [];
        $paypalClientId = getenv('PAYPAL_CLIENT_ID') ?: ($env['PAYPAL_CLIENT_ID'] ?? '');

        require __DIR__ . '/../views/products/checkout.php';
    }

    public function createOrderAction(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $this->requireAuthentication();

            $amount = $_SESSION['checkout_amount'] ?? '25.00';
            if (!preg_match('/^\d+\.\d{2}$/', (string)$amount) || (float)$amount <= 0) {
                throw new InvalidArgumentException('Montant de commande invalide.');
            }

            $accessToken = getToken();
            $order = createOrder($accessToken, (string)$amount);

            if (empty($order['id'])) {
                throw new RuntimeException('ID de commande PayPal absent.');
            }

            $_SESSION['paypal_order_id'] = $order['id'];

            http_response_code(201);
            echo json_encode(['id' => $order['id']]);
        } catch (Throwable $e) {
            error_log('Checkout createOrder : ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Impossible de créer la commande PayPal.']);
        }
        exit;
    }

    public function captureOrderAction(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $this->requireAuthentication();

            $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            $orderID = $input['orderID'] ?? '';

            if (!is_string($orderID) || $orderID === '') {
                throw new InvalidArgumentException('Order ID manquant.');
            }

            $accessToken = getToken();
            $capture = captureOrder($accessToken, $orderID);

            if (($capture['status'] ?? '') !== 'COMPLETED') {
                http_response_code(422);
                echo json_encode([
                    'error' => "Le paiement n'est pas terminé.",
                    'status' => $capture['status'] ?? 'UNKNOWN'
                ]);
                exit;
            }

            // TODO : enregistrer la commande / transaction en BDD et décrémenter stock_p si besoin
            unset($_SESSION['checkout_amount'], $_SESSION['paypal_order_id']);

            echo json_encode([
                'status' => $capture['status'],
                'id' => $capture['id']
            ]);
        } catch (Throwable $e) {
            error_log('Checkout captureOrder : ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Impossible de capturer le paiement.']);
        }
        exit;
    }

    private function requireAuthentication(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?action=login');
            exit;
        }
    }
}