<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Initialiser un paiement avec Wave.
     * Cette méthode fait un appel à l'API de Wave pour générer un lien de paiement.
     *
     * @param float $amount Le montant à payer
     * @param string $currency La devise (par défaut XOF)
     * @param string $successUrl L'URL de redirection en cas de succès
     * @param string $errorUrl L'URL de redirection en cas d'erreur
     * @return array|null Un tableau contenant typiquement 'checkout_url'
     */
    public function processWavePayment($amount, $currency = 'XOF', $successUrl = null, $errorUrl = null)
    {
        $apiKey = config('services.wave.api_key');
        $baseUrl = config('services.wave.base_url', 'https://api.wave.com/v1/checkout/sessions');

        try {
            // Remplacer par vos routes par défaut si aucune n'est passée
            $successUrl = $successUrl ?? url('/paiement/success');
            $errorUrl = $errorUrl ?? url('/paiement/error');

            // Log des URLs pour diagnostic
            Log::info('Wave payment URLs', [
                'success_url' => $successUrl,
                'error_url'   => $errorUrl,
                'amount'      => $amount,
            ]);

            // En production, il est crucial de vérifier les certificats SSL.
            // On désactive la vérification uniquement en local (comme ngrok).
            $http = Http::withToken($apiKey);
            if (config('app.env') === 'local') {
                $http = $http->withoutVerifying();
            }

            $response = $http->post($baseUrl, [
                    'amount' => (string) $amount,
                    'currency' => $currency,
                    'success_url' => $successUrl,
                    'error_url' => $errorUrl,
                ]);

            if ($response->successful()) {
                $waveData = $response->json();
                Log::info('Wave Response API success:', $waveData);
                
                // Return the data directly, we might need a different key
                return $waveData;
            }

            Log::error('Erreur lors de l\'initialisation Wave: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('Exception Stripe/Wave : ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Valider la signature du webhook Wave pour sécuriser les appels entrants.
     *
     * @param Request $request
     * @return bool
     */
    public function validateWaveSignature(Request $request): bool
    {
        $waveSignature = $request->header('wave-signature');
        $waveWebhookSecret = config('services.wave.webhook_secret');

        if (!$waveWebhookSecret || !$waveSignature) {
            return true; // Si pas de secret ou signature, on passe (environnement de test)
        }

        $timestamp = null;
        $signatures = [];

        $parts = explode(',', (string) $waveSignature);
        foreach ($parts as $part) {
            list($prefix, $value) = array_pad(explode('=', trim($part), 2), 2, null);
            if ($prefix === 't') {
                $timestamp = $value;
            } elseif ($prefix === 'v1') {
                $signatures[] = $value;
            }
        }

        if (!$timestamp || empty($signatures)) {
            return false;
        }

        $payload = $timestamp . $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $waveWebhookSecret);

        return in_array($expectedSignature, $signatures);
    }

    /**
     * Initialiser un paiement avec MTN Mobile Money.
     */
    public function processMtnPayment($amount, $telephone)
    {
        // Implémentation de l'API Momo API de MTN...
        // ...
        
        return null;
    }

    /**
     * Initialiser un paiement avec Orange Money.
     */
    public function processOrangePayment($amount, $telephone)
    {
        // Implémentation de l'API Orange Money Web Payment...
        // ...
        
        return null;
    }

    /**
     * Initialiser un paiement avec Moov Money.
     */
    public function processMoovPayment($amount, $telephone)
    {
        // Implémentation de l'API Moov Money...
        // ...
        
        return null;
    }
}
