<?php

const PAYPAL_BASE_URL = 'https://api-m.sandbox.paypal.com';
const PAYPAL_CURRENCY = 'EUR';

/**
 * Récupère le chemin du certificat CA.
 */
function getCa(): string
{
    $caFile = __DIR__ . '/../cacert.pem';

    if (!is_file($caFile) || !is_readable($caFile)) {
        throw new RuntimeException('Certificat CA introuvable ou inaccessible.');
    }

    return $caFile;
}

/**
 * Effectue une requête HTTP vers PayPal.
 */
function paypalRequest(
    string $endpoint,
    string $method = 'GET',
    ?array $data = null,
    ?string $accessToken = null
): array {

    $headers = [
        'Accept: application/json'
    ];

    if ($accessToken !== null) {
        $headers[] = "Authorization: Bearer $accessToken";
    }

    if ($data !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    $ch = curl_init(PAYPAL_BASE_URL . $endpoint);

    $options = [
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CAINFO => getCa(),

        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($data !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode(
            $data,
            JSON_THROW_ON_ERROR
        );
    }

    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);

        throw new RuntimeException("Erreur cURL : $error");
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException('Réponse PayPal JSON invalide.');
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        throw new RuntimeException(
            "Erreur PayPal HTTP $httpCode : " . $response
        );
    }

    return $result;
}

/**
 * Récupère le token PayPal.
 */
function getToken(): string
{

    $env = [];
    $envFile = __DIR__ . '/../.env';
    if (is_file($envFile)) {
        $env = parse_ini_file($envFile) ?: [];
    }

    $clientId = getenv('PAYPAL_CLIENT_ID') ?: ($env['PAYPAL_CLIENT_ID']);
    $secret   = getenv('PAYPAL_CLIENT_SECRET') ?: ($env['PAYPAL_CLIENT_SECRET']);

    if (!$clientId || !$secret) {
        throw new RuntimeException('Identifiants PayPal manquants.');
    }

    $ch = curl_init(PAYPAL_BASE_URL . '/v1/oauth2/token');

    curl_setopt_array($ch, [
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CAINFO => getCa(),

        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,

        CURLOPT_USERPWD => "$clientId:$secret",
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,

        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'client_credentials'
        ]),

        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);

        throw new RuntimeException("Erreur cURL : $error");
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || empty($result['access_token'])) {
        throw new RuntimeException(
            "Authentification PayPal impossible : $response"
        );
    }

    return $result['access_token'];
}

/**
 * Crée une commande PayPal.
 */
function createOrder(string $accessToken, string $amount): array
{
    $orderData = [
        'intent' => 'CAPTURE',

        'purchase_units' => [[
            'amount' => [
                'currency_code' => PAYPAL_CURRENCY,
                'value' => $amount
            ]
        ]]
    ];

    return paypalRequest(
        '/v2/checkout/orders',
        'POST',
        $orderData,
        $accessToken
    );
}

/**
 * Capture le paiement d'une commande PayPal.
 */
function captureOrder(string $accessToken, string $orderId): array
{
    if (!preg_match('/^[A-Z0-9]+$/i', $orderId)) {
        throw new InvalidArgumentException('Identifiant de commande invalide.');
    }

    return paypalRequest(
        '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture',
        'POST',
        [],
        $accessToken
    );
}
