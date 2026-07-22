<?php

namespace App\Services;

use App\Models\EmailAccount;
use Google\Client as GoogleClient;
use Google\Service\Oauth2 as GoogleOauth2;
use Google\Service\Gmail as GoogleGmailService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GmailAuthService
{
    protected GmailTokenService $tokenService;

    public function __construct(GmailTokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    public function getClient(): GoogleClient
    {
        $client = new GoogleClient();
        $client->setClientId(config('gmail.client_id'));
        $client->setClientSecret(config('gmail.client_secret'));
        $client->setRedirectUri(config('gmail.redirect_uri'));
        
        // Add Gmail modify scope to sync messages & move labels
        $client->addScope(GoogleGmailService::GMAIL_MODIFY);
        $client->addScope('email');
        $client->addScope('profile');
        
        // Offline access to get the refresh token
        $client->setAccessType('offline');
        $client->setApprovalPrompt('force');
        
        return $client;
    }

    public function getAuthUrl(): string
    {
        return $this->getClient()->createAuthUrl();
    }

    public function handleCallback(string $code, int $userId): EmailAccount
    {
        try {
            $client = $this->getClient();
            $token = $client->fetchAccessTokenWithAuthCode($code);

            if (isset($token['error'])) {
                throw new \Exception("OAuth callback error: " . ($token['error_description'] ?? $token['error']));
            }

            $client->setAccessToken($token);
            
            // Get user information
            $oauth = new GoogleOauth2($client);
            $userInfo = $oauth->userinfo->get();
            
            $googleEmail = $userInfo->getEmail();
            
            $accessToken = $token['access_token'];
            $refreshToken = $token['refresh_token'] ?? null;
            
            $created = $token['created'] ?? time();
            $expiresIn = $token['expires_in'] ?? 3600;
            $expiresAt = Carbon::createFromTimestamp($created + $expiresIn);

            // Fetch existing account if it exists to preserve refresh token if Google didn't send a new one
            $existingAccount = EmailAccount::where('user_id', $userId)
                ->where('provider', 'gmail')
                ->where('email', $googleEmail)
                ->first();

            $account = EmailAccount::updateOrCreate(
                [
                    'user_id' => $userId,
                    'provider' => 'gmail',
                    'email' => $googleEmail,
                ],
                [
                    'auth_type' => 'oauth',
                    'access_token' => $accessToken,
                    'refresh_token' => $refreshToken ?? ($existingAccount?->refresh_token ?? null),
                    'token_expiry' => $expiresAt,
                    'status' => 'connected',
                ]
            );

            if (empty($account->refresh_token)) {
                Log::warning("No refresh token stored for Gmail account: " . $googleEmail);
            }

            return $account;
        } catch (\Exception $e) {
            Log::error("Failed handling Google OAuth callback: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}

