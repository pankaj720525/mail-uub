@extends('email.layout')

@section('title', 'Sync History')
@section('header_title', 'Sync History')
@section('header_subtitle', 'Synchronization events and outcomes for the selected mailbox.')

@section('content')
<div class="glass-panel" style="margin-bottom: 16px;">
    <div style="color: var(--text-primary);"><strong>Email:</strong> {{ $account->email }}</div>
    <div style="color: var(--text-secondary); margin-top: 4px;"><strong>Provider:</strong> {{ ucfirst($account->provider) }}</div>
</div>

<div class="glass-panel">
    @if($account->syncLogs->isEmpty())
        <p class="text-muted">No sync history yet.</p>
    @else
        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Event</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($account->syncLogs as $log)
                        <tr class="table-row">
                            <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->event }}</td>
                            <td>{{ $log->message }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
