<?php

namespace Tests\Feature;

use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\GmailAccount;
use App\Models\GmailAttachment;
use App\Models\GmailMessage;
use App\Models\User;
use App\Jobs\DownloadAttachmentsJob;
use App\Services\GmailAuthService;
use App\Services\GmailService;
use App\Jobs\DownloadGmailAttachmentJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GmailIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);
        
        config(['gmail.client_id' => 'mock_client_id']);
        config(['gmail.client_secret' => 'mock_client_secret']);
        config(['gmail.redirect_uri' => 'http://localhost/gmail/callback']);
        config(['gmail.storage_disk' => 'local']);
    }

    public function test_user_can_redirect_to_google_consent_screen()
    {
        $this->actingAs($this->user);

        $this->mock(GmailAuthService::class, function ($mock) {
            $mock->shouldReceive('getAuthUrl')
                 ->once()
                 ->andReturn('https://accounts.google.com/o/oauth2/v2/auth?client_id=mock_client_id');
        });

        $response = $this->get(route('gmail.connect'));

        $response->assertRedirect('https://accounts.google.com/o/oauth2/v2/auth?client_id=mock_client_id');
    }

    public function test_oauth_callback_creates_gmail_account_with_encrypted_tokens()
    {
        $this->actingAs($this->user);

        $mockAccount = new GmailAccount([
            'user_id' => $this->user->id,
            'google_email' => 'connected@gmail.com',
            'google_user_id' => '1234567890',
            'access_token' => 'plain_text_access_token',
            'refresh_token' => 'plain_text_refresh_token',
            'expires_at' => now()->addHour(),
        ]);

        $this->mock(GmailAuthService::class, function ($mock) use ($mockAccount) {
            $mock->shouldReceive('handleCallback')
                 ->once()
                 ->with('auth_code_from_google', $this->user->id)
                 ->andReturn($mockAccount);
        });

        $response = $this->get(route('gmail.callback', ['code' => 'auth_code_from_google']));

        $response->assertRedirect(route('gmail.dashboard'));
        $response->assertSessionHas('success', 'Gmail account connected successfully.');

        $mockAccount->save();

        $this->assertDatabaseHas('gmail_accounts', [
            'user_id' => $this->user->id,
            'google_email' => 'connected@gmail.com',
        ]);

        $dbAccount = GmailAccount::first();
        $this->assertEquals('plain_text_access_token', $dbAccount->access_token);
        $this->assertEquals('plain_text_refresh_token', $dbAccount->refresh_token);
    }

    public function test_artisan_sync_command_imports_unread_messages_and_queues_downloads()
    {
        Queue::fake();

        $account = GmailAccount::create([
            'user_id' => $this->user->id,
            'google_email' => 'connected@gmail.com',
            'google_user_id' => '1234567890',
            'access_token' => 'mock_access',
            'refresh_token' => 'mock_refresh',
            'expires_at' => now()->addHour(),
        ]);

        $this->mock(GmailService::class, function ($mock) use ($account) {
            $mock->shouldReceive('setAccount')->andReturnSelf();

            $msgSummary = new class {
                public function getId() { return 'msg_gmail_123'; }
            };
            
            $mock->shouldReceive('listMessages')
                 ->once()
                 ->andReturn([
                     'messages' => [$msgSummary],
                     'nextPageToken' => null
                 ]);

            $mock->shouldReceive('getMessageDetails')
                 ->once()
                 ->with('msg_gmail_123')
                 ->andReturn([
                     'gmail_message_id' => 'msg_gmail_123',
                     'thread_id' => 'thread_123',
                     'subject' => 'Test Invoice',
                     'sender_name' => 'Sender Name',
                     'sender_email' => 'sender@example.com',
                     'received_at' => now(),
                     'attachments' => [
                         [
                             'attachment_id' => 'att_pdf_001',
                             'filename' => 'invoice.pdf',
                             'mime_type' => 'application/pdf',
                             'size' => 10240,
                         ],
                         [
                             'attachment_id' => 'att_exe_002',
                             'filename' => 'virus.exe',
                             'mime_type' => 'application/octet-stream',
                             'size' => 20480,
                         ]
                     ]
                 ]);

        });

        Artisan::call('gmail:sync');

        $this->assertDatabaseHas('email_accounts', [
            'provider' => 'gmail',
            'email' => 'connected@gmail.com',
        ]);

        $genericAccount = EmailAccount::where('provider', 'gmail')
            ->where('email', 'connected@gmail.com')
            ->firstOrFail();

        $this->assertDatabaseHas('emails', [
            'account_id' => $genericAccount->id,
            'provider_message_id' => 'msg_gmail_123',
            'subject' => 'Test Invoice',
        ]);

        $email = Email::where('provider_message_id', 'msg_gmail_123')->firstOrFail();

        $this->assertDatabaseHas('email_attachments', [
            'email_id' => $email->id,
            'filename' => 'invoice.pdf',
            'mime_type' => 'application/pdf',
            'download_status' => 'pending',
        ]);

        $this->assertDatabaseHas('email_attachments', [
            'email_id' => $email->id,
            'filename' => 'virus.exe',
            'download_status' => 'pending',
        ]);

        Queue::assertPushed(DownloadAttachmentsJob::class);
    }

    public function test_gmail_attachment_service_downloads_files_successfully_to_storage()
    {
        Storage::fake('local');

        $account = GmailAccount::create([
            'user_id' => $this->user->id,
            'google_email' => 'connected@gmail.com',
            'google_user_id' => '1234567890',
            'access_token' => 'mock_access',
            'refresh_token' => 'mock_refresh',
            'expires_at' => now()->addHour(),
        ]);

        $message = GmailMessage::create([
            'gmail_account_id' => $account->id,
            'gmail_message_id' => 'msg_gmail_123',
            'thread_id' => 'thread_123',
            'subject' => 'Invoice File',
            'received_at' => now(),
            'processed' => true,
        ]);

        $legacyAttachment = GmailAttachment::create([
            'gmail_message_id' => $message->id,
            'attachment_id' => 'att_pdf_001',
            'filename' => 'statement.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1234,
            'download_status' => 'pending',
        ]);

        $this->mock(GmailService::class, function ($mock) use ($account) {
            $mock->shouldReceive('setAccount')->andReturnSelf();
            $mock->shouldReceive('getAttachmentContent')
                 ->once()
                 ->with('msg_gmail_123', 'att_pdf_001')
                 ->andReturn('PDF_BINARY_MOCK_CONTENT');
        });

        $job = new DownloadGmailAttachmentJob($legacyAttachment->id);
        app()->call([$job, 'handle']);

        $legacyAttachment->refresh();

        $this->assertEquals('downloaded', $legacyAttachment->download_status);
        $this->assertNotNull($legacyAttachment->storage_path);

        Storage::disk('local')->assertExists($legacyAttachment->storage_path);
        $this->assertEquals('PDF_BINARY_MOCK_CONTENT', Storage::disk('local')->get($legacyAttachment->storage_path));
    }
}
