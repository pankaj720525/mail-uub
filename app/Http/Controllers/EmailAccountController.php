<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyncMailboxRequest;
use App\Jobs\DownloadAttachmentsJob;
use App\Jobs\SyncMailboxJob;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EmailAccountController extends Controller
{
    public function sync(SyncMailboxRequest $request, int $id)
    {
        $account = EmailAccount::findOrFail($id);
        Gate::authorize('sync', $account);

        SyncMailboxJob::dispatch($account->id, [
            'sender' => $request->validated('sender'),
            'subject' => $request->validated('subject'),
            'label' => $request->validated('label', 'INBOX'),
            'is_unread' => (bool) $request->validated('unread_only', false),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sync queued successfully.',
            ], 202);
        }

        return back()->with('success', 'Sync queued successfully.');
    }

    public function downloadPending(Request $request, int $id)
    {
        $account = EmailAccount::findOrFail($id);
        Gate::authorize('view', $account);

        $allowedExtensions = array_map('strtolower', config('email.allowed_file_types', ['pdf']));

        $ids = EmailAttachment::query()
            ->where('download_status', 'pending')
            ->whereIn('extension', $allowedExtensions)
            ->whereHas('email', fn ($query) => $query->where('account_id', $account->id))
            ->pluck('id');

        foreach ($ids as $attachmentId) {
            DownloadAttachmentsJob::dispatch((int) $attachmentId);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pending attachment downloads queued.',
                'count' => $ids->count(),
            ]);
        }

        return back()->with(
            'success',
            $ids->count() > 0
                ? "Queued {$ids->count()} pending attachment downloads."
                : 'No pending attachments found. Open Synced Emails to inspect which messages have files, then click Sync Now to rediscover attachment metadata.'
        );
    }

    public function disconnect(int $id)
    {
        $account = EmailAccount::findOrFail($id);
        Gate::authorize('delete', $account);

        $account->update(['status' => 'disconnected']);

        return back()->with('success', 'Mailbox disconnected safely.');
    }
}
