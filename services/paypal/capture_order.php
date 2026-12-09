
<?php

require_once __DIR__ . '/paypal.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // 1. Récupérer les données envoyées par JavaScript
    $input = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $orderID = $input['orderID'] ?? '';

    if (!is_string($orderID) || $orderID === '') {
        throw new InvalidArgumentException('Order ID manquant.');
    }

    // 2. Récupérer le token PayPal
    $accessToken = getToken();

    // 3. Capturer le paiement
    $capture = captureOrder($accessToken, $orderID);

    // 4. Vérifier le statut du paiement
    if (($capture['status'] ?? '') !== 'COMPLETED') {

        http_response_code(422);

        echo json_encode([
            'error' => 'Le paiement n\'est pas terminé.',
            'status' => $capture['status'] ?? 'UNKNOWN'
        ]);

        exit;
    }

    // 5. Enregistrer le paiement en BDD
    // TODO : Vérifier la commande locale et son montant.
    // TODO : Enregistrer le statut PAID.
    // TODO : Enregistrer l'identifiant de transaction.

    // 6. Retourner le résultat
    echo json_encode([
        'status' => $capture['status'],
        'id' => $capture['id']
    ]);
} catch (Throwable $e) {

    error_log('PayPal Capture : ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Impossible de capturer le paiement.'
    ]);
}
