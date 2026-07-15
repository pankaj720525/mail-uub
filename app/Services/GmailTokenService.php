<?php

namespace App\Services;

use App\Models\GmailAccount;
use Carbon\Carbon;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Log;

class GmailTokenService
{
    /**
     * Refresh the access token of the Gmail account if it's expired or about to expire.
     */
    public function refreshTokenIfNeeded(GmailAccount $account): GmailAccount
    {
        if (!$account->expiresSoon(5)) {
            return $account;
        }

        try {
            $client = new GoogleClient();
            $client->setClientId(config('gmail.client_id'));
            $client->setClientSecret(config('gmail.client_secret'));
            
            if (!$account->refresh_token) {
                throw new \Exception("Refresh token is missing for Google Account: " . $account->google_email);
            }

            Log::info("Refreshing Gmail token for account: " . $account->google_email);
            
            $client->refreshToken($account->refresh_token);
            $token = $client->getAccessToken();

            if (isset($token['access_token'])) {
                $account->access_token = $token['access_token'];
                
                // If a new refresh token is returned, store it
                if (isset($token['refresh_token'])) {
                    $account->refresh_token = $token['refresh_token'];
                }
                
                $created = $token['created'] ?? time();
                $expiresIn = $token['expires_in'] ?? 3600;
                $account->expires_at = Carbon::createFromTimestamp($created + $expiresIn);
                $account->save();
                
                Log::info("Refreshed access token successfully for: " . $account->google_email);
            } else {
                throw new \Exception("Failed to retrieve new access token during refresh flow.");
            }
        } catch (\Exception $e) {
            Log::error("Error refreshing Gmail token: " . $e->getMessage(), [
                'account_id' => $account->id,
                'email' => $account->google_email,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return $account;
    }
}
