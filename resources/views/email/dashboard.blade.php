@extends('email.layout')

@section('title', 'Mailboxes')
@section('header_title', 'Mailboxes')
@section('header_subtitle', 'Manage all connected mailboxes across Gmail, Microsoft, Yahoo, and IMAP.')

@section('content')
<div class="glass-panel" style="margin-bottom: 16px; display:flex; gap:12px; flex-wrap:wrap; align-items:center; justify-content:space-between;">
    <div style="color:var(--text-secondary); font-size:14px;">
        Allowed attachment types for auto-queue:
        <strong style="color:var(--text-primary);">{{ implode(', ', config('email.allowed_file_types', ['pdf'])) }}</strong>
    </div>
    <a href="{{ route('email.connect') }}" class="btn btn-primary">
        <i class="fa-solid fa-plug"></i> Connect New Mailbox
    </a>
</div>

@if($accounts->isEmpty())
    <div class="glass-panel text-muted">No mailboxes connected yet.</div>
@else
    <div class="glass-panel">
        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Provider</th>
                        <th>Status</th>
                        <th>Last Sync</th>
                        <th>Emails</th>
                        <th>Attachments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accounts as $account)
                        <tr class="table-row">
                            <td>{{ $account->email }}</td>
                            <td>{{ ucfirst($account->provider) }}</td>
                            <td>
                                <span class="badge {{ $account->status === 'connected' ? 'badge-success' : 'badge-warning' }}">
                                    {{ ucfirst($account->status) }}
                                </span>
                            </td>
                            <td>{{ $account->last_sync_at?->diffForHumans() ?? 'Never' }}</td>
                            <td>
                                <a href="{{ route('email.emails', ['account_id' => $account->id]) }}" style="color:var(--accent-blue); font-weight:600;">
                                    {{ $account->emails_count }}
                                </a>
                            </td>
                            <td>
                                <div>Pending: {{ $account->pending_attachments_count }}</div>
                                <div style="font-size:12px; color:var(--text-secondary);">Downloaded: {{ $account->downloaded_attachments_count }}</div>
                            </td>
                            <td>
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <form action="{{ route('email.accounts.sync', $account->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary" style="padding:8px 12px; font-size:13px;">Sync Now</button>
                                    </form>
                                    <form action="{{ route('email.accounts.download', $account->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;">Download</button>
                                    </form>
                                    <a href="{{ route('email.emails', ['account_id' => $account->id]) }}" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;">Emails</a>
                                    <a href="{{ route('email.attachments', ['account_id' => $account->id]) }}" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;">Attachments</a>
                                    <a href="{{ route('email.sync-history', $account->id) }}" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;">History</a>
                                    @if($account->provider === 'imap')
                                        <a href="{{ route('email.connect') }}" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;">Edit</a>
                                    @endif
                                    <form action="{{ route('email.accounts.disconnect', $account->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" style="padding:8px 12px; font-size:13px;">Disconnect</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
