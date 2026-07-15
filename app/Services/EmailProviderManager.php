<?php

namespace App\Services;

use App\Contracts\EmailProviderInterface;
use App\Services\Providers\GmailProvider;
use App\Services\Providers\ImapProvider;
use App\Services\Providers\MicrosoftGraphProvider;
use App\Services\Providers\YahooProvider;
use InvalidArgumentException;

class EmailProviderManager
{
    public function __construct(
        protected GmailProvider $gmailProvider,
        protected MicrosoftGraphProvider $microsoftProvider,
        protected ImapProvider $imapProvider,
        protected YahooProvider $yahooProvider
    ) {
    }

    public function provider(string $provider): EmailProviderInterface
    {
        return match ($provider) {
            'gmail' => $this->gmailProvider,
            'microsoft' => $this->microsoftProvider,
            'imap' => $this->imapProvider,
            'yahoo' => $this->yahooProvider,
            default => throw new InvalidArgumentException("Unsupported provider [{$provider}]"),
        };
    }
}
