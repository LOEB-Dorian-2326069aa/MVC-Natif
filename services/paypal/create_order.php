
<?php

require_once __DIR__ . '/paypal.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $accessToken = getToken();

    // Montant fixé côté serveur
    $order = createOrder($accessToken, '25.00');

    if (empty($order['id'])) {
        throw new RuntimeException('ID de commande PayPal absent.');
    }

    http_response_code(201);

    echo json_encode([
        'id' => $order['id']
    ]);

} catch (Throwable $e) {

    error_log('PayPal : ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Impossible de créer la commande PayPal.'
    ]);
}
