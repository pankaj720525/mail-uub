<?php

namespace App\Services;

use App\Models\EmailAccount;
use Carbon\Carbon;
use Google\Client as GoogleClient;
use Google\Service\Gmail as GoogleGmailService;
use Google\Service\Gmail\BatchModifyMessagesRequest;
use Google\Service\Gmail\Label as GoogleGmailLabel;
use Illuminate\Support\Facades\Log;

class GmailService
{
    protected GmailTokenService $tokenService;
    protected ?EmailAccount $account = null;
    protected ?GoogleGmailService $gmailService = null;

    public function __construct(GmailTokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * Set the active Gmail account.
     */
    public function setAccount(EmailAccount $account): self
    {
        $this->account = $account;
        $this->gmailService = null; // reset service to rebuild with new account credentials
        return $this;
    }

    /**
     * Get the authenticated Google Gmail API service.
     */
    protected function getGmailService(): GoogleGmailService
    {
        if ($this->gmailService) {
            return $this->gmailService;
        }

        if (!$this->account) {
            throw new \Exception("EmailAccount is not set in GmailService.");
        }

        // Refresh token if needed
        $this->account = $this->tokenService->refreshTokenIfNeeded($this->account);

        $client = new GoogleClient();
        $client->setClientId(config('gmail.client_id'));
        $client->setClientSecret(config('gmail.client_secret'));
        $expiresIn = $this->account->token_expiry ? ($this->account->token_expiry->timestamp - time()) : 3600;
        $client->setAccessToken([
            'access_token' => $this->account->access_token,
            'expires_in' => max(0, $expiresIn),
            'created' => time(),
        ]);

        $this->gmailService = new GoogleGmailService($client);

        return $this->gmailService;
    }

    /**
     * List message IDs from the Inbox with optional filtering.
     *
     * Filters array supports:
     * - sender (string)
     * - subject (string)
     * - label (string, default INBOX)
     * - is_unread (bool, default true)
     * - date_after (string, YYYY/MM/DD)
     * - date_before (string, YYYY/MM/DD)
     */
    public function listMessages(array $filters = [], string $pageToken = null, int $maxResults = 100): array
    {
        $gmailService = $this->getGmailService();

        // Build query string
        $queryParts = [];
        
        // Always filter by has:attachment since we only want emails with files
        $queryParts[] = 'has:attachment';
        
        if ($filters['is_unread'] ?? false) {
            $queryParts[] = 'is:unread';
        }

        $label = $filters['label'] ?? 'INBOX';
        $queryParts[] = "label:{$label}";

        if (!empty($filters['sender'])) {
            $queryParts[] = "from:{$filters['sender']}";
        }

        if (!empty($filters['subject'])) {
            $queryParts[] = "subject:\"{$filters['subject']}\"";
        }

        if (!empty($filters['date_after'])) {
            $queryParts[] = "after:{$filters['date_after']}";
        }

        if (!empty($filters['date_before'])) {
            $queryParts[] = "before:{$filters['date_before']}";
        }

        $query = implode(' ', $queryParts);

        $optParams = [
            'q' => $query,
            'maxResults' => $maxResults,
        ];

        if ($pageToken) {
            $optParams['pageToken'] = $pageToken;
        }

        try {
            Log::info("Searching Gmail with query: {$query}");
            $response = $gmailService->users_messages->listUsersMessages('me', $optParams);
            
            $messages = $response->getMessages() ?? [];
            $nextPageToken = $response->getNextPageToken();

            return [
                'messages' => $messages,
                'nextPageToken' => $nextPageToken,
            ];
        } catch (\Exception $e) {
            Log::error("Error listing Gmail messages: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get details for a specific message.
     */
    public function getMessageDetails(string $gmailMessageId): array
    {
        $gmailService = $this->getGmailService();

        try {
            $message = $gmailService->users_messages->get('me', $gmailMessageId);
            $payload = $message->getPayload();
            $headers = $payload->getHeaders();

            $subject = null;
            $from = null;
            $receivedDateStr = null;

            foreach ($headers as $header) {
                $name = strtolower($header->getName());
                if ($name === 'subject') {
                    $subject = $header->getValue();
                } elseif ($name === 'from') {
                    $from = $header->getValue();
                } elseif ($name === 'date') {
                    $receivedDateStr = $header->getValue();
                }
            }

            // Parse Sender Name and Sender Email
            $senderName = null;
            $senderEmail = null;
            if ($from) {
                if (preg_match('/^(.*?)\s*<(.*?)>$/', $from, $matches)) {
                    $senderName = trim($matches[1], '"\' ');
                    $senderEmail = trim($matches[2]);
                } else {
                    $senderEmail = trim($from);
                    $senderName = trim($from);
                }
            }

            $receivedAt = $receivedDateStr ? Carbon::parse($receivedDateStr) : Carbon::now();

            // Extract attachments structure
            $attachments = [];
            $this->parseAttachments($payload, $attachments);

            return [
                'gmail_message_id' => $message->getId(),
                'thread_id' => $message->getThreadId(),
                'subject' => $subject,
                'sender_name' => $senderName,
                'sender_email' => $senderEmail,
                'received_at' => $receivedAt,
                'attachments' => $attachments,
            ];
        } catch (\Exception $e) {
            Log::error("Error fetching message details for ID {$gmailMessageId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Recursively parse parts to extract attachment details.
     */
    protected function parseAttachments($part, array &$attachments): void
    {
        $body = $part->getBody();
        $attachmentId = $body ? $body->getAttachmentId() : null;
        $filename = $part->getFilename();

        if ($filename && $attachmentId) {
            $attachments[] = [
                'attachment_id' => $attachmentId,
                'filename' => $filename,
                'mime_type' => $part->getMimeType(),
                'size' => $body->getSize() ?? 0,
            ];
        }

        $parts = $part->getParts();
        if ($parts) {
            foreach ($parts as $subPart) {
                $this->parseAttachments($subPart, $attachments);
            }
        }
    }

    /**
     * Fetch the binary content of a specific attachment.
     */
    public function getAttachmentContent(string $gmailMessageId, string $attachmentId): string
    {
        $gmailService = $this->getGmailService();

        try {
            $attachment = $gmailService->users_messages_attachments->get('me', $gmailMessageId, $attachmentId);
            $data = $attachment->getData();
            
            // Decrypt raw base64url data
            return base64_decode(strtr($data, '-_', '+/'));
        } catch (\Exception $e) {
            Log::error("Error downloading attachment content: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get or create a label in Gmail.
     */
    public function getOrCreateLabelId(string $labelName): string
    {
        $gmailService = $this->getGmailService();

        try {
            $labelsResponse = $gmailService->users_labels->listUsersLabels('me');
            $labels = $labelsResponse->getLabels() ?? [];

            foreach ($labels as $label) {
                if (strcasecmp($label->getName(), $labelName) === 0) {
                    return $label->getId();
                }
            }

            // Create new label
            $newLabel = new GoogleGmailLabel();
            $newLabel->setName($labelName);
            $newLabel->setLabelListVisibility('labelShow');
            $newLabel->setMessageListVisibility('show');

            $createdLabel = $gmailService->users_labels->create('me', $newLabel);
            Log::info("Created Gmail label '{$labelName}' with ID: " . $createdLabel->getId());
            return $createdLabel->getId();
        } catch (\Exception $e) {
            Log::error("Error finding/creating label '{$labelName}': " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Move message: remove from Inbox and add to a Processed label.
     */
    public function moveMessage(string $gmailMessageId, string $removeLabel = 'INBOX', string $addLabel = 'Processed'): void
    {
        $gmailService = $this->getGmailService();

        try {
            $addLabelId = $this->getOrCreateLabelId($addLabel);

            $request = new BatchModifyMessagesRequest();
            $request->setIds([$gmailMessageId]);
            $request->setRemoveLabelIds([$removeLabel]);
            $request->setAddLabelIds([$addLabelId]);

            $gmailService->users_messages->batchModify('me', $request);
            Log::info("Moved message {$gmailMessageId} from {$removeLabel} to {$addLabel}.");
        } catch (\Exception $e) {
            Log::error("Error moving message {$gmailMessageId}: " . $e->getMessage());
            throw $e;
        }
    }
}
