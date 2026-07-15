@extends('gmail.layout')

@section('title', 'Dashboard - Gmail Integration')
@section('header_title', 'Gmail Integration Hub')
@section('header_subtitle', 'Monitor account connection, status, and synchronization history.')

@section('content')
<div class="stats-grid">
    <!-- Connection Status Card -->
    <div class="glass-panel stat-card">
        <div class="stat-icon {{ $stats['connected'] ? 'green' : 'orange' }}">
            <i class="fa-solid {{ $stats['connected'] ? 'fa-circle-link' : 'fa-link-slash' }}"></i>
        </div>
        <div>
            <div class="stat-label">Connection Status</div>
            <div class="stat-value" style="font-size: 20px; color: {{ $stats['connected'] ? 'var(--success)' : 'var(--warning)' }}">
                {{ $stats['status'] }}
            </div>
            @if($stats['connected'])
                <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px; word-break: break-all;">
                    {{ $stats['email'] }}
                </div>
            @endif
        </div>
    </div>

    <!-- Last Sync Card -->
    <div class="glass-panel stat-card">
        <div class="stat-icon blue">
            <i class="fa-solid fa-rotate"></i>
        </div>
        <div>
            <div class="stat-label">Last Synchronized</div>
            <div class="stat-value" style="font-size: 18px;">
                {{ $stats['last_sync'] ? \Carbon\Carbon::parse($stats['last_sync'])->diffForHumans() : 'Never' }}
            </div>
            @if($stats['last_sync'])
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
                    {{ \Carbon\Carbon::parse($stats['last_sync'])->format('M d, Y h:i A') }}
                </div>
            @endif
        </div>
    </div>

    <!-- Total Processed Emails Card -->
    <div class="glass-panel stat-card">
        <div class="stat-icon purple">
            <i class="fa-solid fa-envelope-open"></i>
        </div>
        <div>
            <div class="stat-label">Processed Emails</div>
            <div class="stat-value">{{ $stats['total_messages'] }}</div>
        </div>
    </div>

    <!-- Total Downloaded Attachments Card -->
    <div class="glass-panel stat-card">
        <div class="stat-icon green">
            <i class="fa-solid fa-paperclip"></i>
        </div>
        <div>
            <div class="stat-label font-medium">Downloaded Attachments</div>
            <div class="stat-value">{{ $stats['total_attachments'] }}</div>
        </div>
    </div>
</div>

<!-- Controls and Account Details Panel -->
<div class="glass-panel" style="margin-bottom: 40px;">
    <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 12px;">Integration Actions</h3>
    <p style="color: var(--text-secondary); margin-bottom: 24px; font-size: 15px;">
        Connect your Gmail account using Google OAuth 2.0 to begin automatic syncing of attachments.
    </p>

    <div class="action-row">
        @if(!$stats['connected'])
            <a href="{{ route('gmail.connect') }}" class="btn btn-primary">
                <i class="fa-brands fa-google"></i> Connect Gmail Account
            </a>
        @else
            <!-- Trigger Manual Sync -->
            <form id="sync-form" action="{{ route('gmail.sync') }}" method="POST" style="display: inline-block;">
                @csrf
                <button type="submit" id="sync-btn" class="btn btn-primary">
                    <i class="fa-solid fa-arrows-rotate" id="sync-icon"></i> <span id="sync-text">Sync Now</span>
                </button>
            </form>
            
            <!-- Disconnect Integration -->
            <form action="{{ route('gmail.disconnect') }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to disconnect Gmail? This will stop all synchronization.');">
                @csrf
                <button type="submit" class="btn btn-danger">
                    <i class="fa-solid fa-unlink"></i> Disconnect Gmail
                </button>
            </form>
        @endif
    </div>
</div>

<div class="glass-panel">
    <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 16px;">Quick Setup Guide</h3>
    <div style="display: flex; flex-direction: column; gap: 16px; font-size: 15px; color: var(--text-secondary);">
        <div style="display: flex; gap: 12px;">
            <div style="background: rgba(99, 102, 241, 0.1); width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--accent-blue); font-weight: 600; flex-shrink: 0;">1</div>
            <div>
                <strong style="color: var(--text-primary);">Configure environment credentials:</strong>
                Ensure the Google Client credentials (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`) are set in your `.env` file.
            </div>
        </div>
        <div style="display: flex; gap: 12px;">
            <div style="background: rgba(99, 102, 241, 0.1); width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--accent-blue); font-weight: 600; flex-shrink: 0;">2</div>
            <div>
                <strong style="color: var(--text-primary);">Connect Gmail:</strong>
                Click "Connect Gmail Account" to log in with Google and authorize the application scopes.
            </div>
        </div>
        <div style="display: flex; gap: 12px;">
            <div style="background: rgba(99, 102, 241, 0.1); width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--accent-blue); font-weight: 600; flex-shrink: 0;">3</div>
            <div>
                <strong style="color: var(--text-primary);">Automatic Synchronizations:</strong>
                The application runs the `gmail:sync` command automatically every 5 minutes in the background to import messages and enqueue attachment downloads.
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const syncForm = document.getElementById('sync-form');
        if (syncForm) {
            syncForm.addEventListener('submit', function() {
                const btn = document.getElementById('sync-btn');
                const icon = document.getElementById('sync-icon');
                const text = document.getElementById('sync-text');
                
                btn.disabled = true;
                btn.style.opacity = '0.8';
                icon.classList.add('fa-spin', 'spinner');
                text.innerText = 'Synchronizing...';
            });
        }
    });
</script>
@endsection
