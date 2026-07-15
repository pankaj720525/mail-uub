@extends('gmail.layout')

@section('title', 'Synced Emails - Gmail Integration')
@section('header_title', 'Synced Emails')
@section('header_subtitle', 'Browse imported message records synced from connected inbox.')

@section('content')
<div class="glass-panel">
    <div class="table-container">
        @if($messages->isEmpty())
            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                <i class="fa-solid fa-envelope-open" style="font-size: 48px; margin-bottom: 16px; color: var(--panel-border);"></i>
                <h4 style="font-size: 18px; color: var(--text-primary); margin-bottom: 8px;">No Synced Emails</h4>
                <p>Click "Sync Now" on the dashboard to pull new messages with attachments from your inbox.</p>
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Received Date</th>
                        <th>Attachments</th>
                        <th>Sync Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($messages as $msg)
                        <tr class="table-row">
                            <td>
                                <div style="font-weight: 600; color: var(--text-primary);">{{ $msg->sender_name ?? 'Unknown Sender' }}</div>
                                <div style="font-size: 13px; color: var(--text-secondary); margin-top: 2px;">{{ $msg->sender_email }}</div>
                            </td>
                            <td>
                                <div style="max-width: 350px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $msg->subject ?? '(No Subject)' }}
                                </div>
                            </td>
                            <td>
                                <div>{{ $msg->received_at->format('M d, Y') }}</div>
                                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">{{ $msg->received_at->format('h:i A') }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $msg->attachments_count > 0 ? 'badge-info' : 'badge-secondary' }}" style="background: rgba(99, 102, 241, 0.1); color: var(--accent-blue);">
                                    <i class="fa-solid fa-paperclip"></i> {{ $msg->attachments_count }}
                                </span>
                            </td>
                            <td>
                                @if($msg->processed)
                                    <span class="badge badge-success">
                                        <i class="fa-solid fa-circle-check"></i> Processed
                                    </span>
                                @else
                                    <span class="badge badge-warning">
                                        <i class="fa-solid fa-spinner fa-spin"></i> Syncing
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            
            <div class="pagination-links">
                {{ $messages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
