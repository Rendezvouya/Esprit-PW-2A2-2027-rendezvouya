<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Flouci — Paiement en ligne (https://docs.flouci.com, API v2), sans Composer.
 * Les clés FLOUCI_PUBLIC_KEY et FLOUCI_PRIVATE_KEY restent côté serveur (config/secrets.php ou Railway).
 * Sans clés, le site garde la carte simulée.
 */
final class Flouci
{
    private const API = 'https://developers.flouci.com/api/v2';
    /** Durée de la page de paiement, en secondes. */
    private const SESSION_SECONDS = 1200;

    public static function isConfigured(): bool
    {
        return app_env('FLOUCI_PUBLIC_KEY') !== '' && app_env('FLOUCI_PRIVATE_KEY') !== '';
    }

    /** Flouci compte en millimes : 1 TND = 1000. */
    public static function toMillimes(float $amountTnd): int
    {
        return (int) round($amountTnd * 1000);
    }

    /**
     * Crée un paiement et renvoie l'adresse de la page Flouci, ou null si Flouci ne répond pas.
     * @return array{payment_id: string, url: string}|null
     */
    public static function createPayment(string $reference, float $amountTnd, string $returnUrl, string $webhookUrl = ''): ?array
    {
        $response = self::call('POST', '/generate_payment', [
            'amount'                => (string) self::toMillimes($amountTnd),
            'developer_tracking_id' => $reference,
            'accept_card'           => true,
            'success_link'          => $returnUrl,
            'fail_link'             => $returnUrl, // même page : seule la réponse de verify_payment compte
            'session_timeout_secs'  => self::SESSION_SECONDS,
        ] + ($webhookUrl !== '' ? ['webhook' => $webhookUrl] : []));

        $id = (string) ($response['result']['payment_id'] ?? '');
        $url = (string) ($response['result']['link'] ?? '');
        $isValid = preg_match('/\A[\w-]{1,64}\z/', $id) === 1 && strlen($url) <= 255
            && parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === 'checkout.flouci.com';
        return $isValid ? ['payment_id' => $id, 'url' => $url] : null;
    }

    /**
     * Demande à Flouci l'état réel d'un paiement. L'adresse de retour ne prouve rien : n'importe qui peut l'ouvrir.
     * @return array<string, mixed>|null réponse complète, null si Flouci ne répond pas
     */
    public static function verifyPayment(string $paymentId): ?array
    {
        return self::call('GET', '/verify_payment/' . rawurlencode($paymentId));
    }

    /**
     * Lit la réponse de verify_payment : 'paid', 'failed', 'pending' ou 'unknown' (réponse absente ou incohérente).
     * Payé seulement si le statut, le montant et la référence correspondent à la commande.
     */
    public static function readState(?array $response, string $reference, float $amountTnd): string
    {
        $result = is_array($response['result'] ?? null) ? $response['result'] : [];
        return match ($result['status'] ?? '') {
            'SUCCESS' => ($response['success'] ?? false) === true
                && ($result['developer_tracking_id'] ?? '') === $reference
                && (int) ($result['amount'] ?? 0) === self::toMillimes($amountTnd) ? 'paid' : 'unknown',
            'FAILURE', 'EXPIRED', 'SYSTEM_FAILURE' => 'failed',
            'PENDING', 'PREAUTH_SUCCESS'           => 'pending',
            default                                => 'unknown',
        };
    }

    /** @return array<string, mixed>|null */
    private static function call(string $method, string $path, array $body = []): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $curl = curl_init(self::API . $path);
        if ($curl === false) {
            return null;
        }
        $protoOpt = defined('CURLOPT_PROTOCOLS_STR')
            ? [CURLOPT_PROTOCOLS_STR => 'https']
            : [CURLOPT_PROTOCOLS => CURLPROTO_HTTPS];
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . app_env('FLOUCI_PUBLIC_KEY') . ':' . app_env('FLOUCI_PRIVATE_KEY'),
                'Content-Type: application/json',
            ],
        ] + $protoOpt + ($method === 'POST' ? [CURLOPT_POSTFIELDS => (string) json_encode($body, JSON_UNESCAPED_SLASHES)] : []));
        $raw = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        unset($curl);

        $response = is_string($raw) ? json_decode($raw, true) : null;
        if ($code !== 200 || !is_array($response)) {
            error_log("Flouci {$method} : réponse {$code} {$error}"); // jamais les clés
        }
        return is_array($response) ? $response : null;
    }
}
