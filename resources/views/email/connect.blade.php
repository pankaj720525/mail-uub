@extends('email.layout')

@section('title', 'Connect Mailbox')
@section('header_title', 'Connect Mailbox')
@section('header_subtitle', 'Choose Gmail, Microsoft 365, or a custom IMAP mailbox.')

@section('content')
<div class="glass-panel" style="margin-bottom: 24px;">
    <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 12px;">OAuth Providers</h3>
    <div class="action-row">
        <a href="{{ route('gmail.connect') }}" class="btn btn-primary">
            <i class="fa-brands fa-google"></i> Connect with Google
        </a>
        <a href="{{ route('microsoft.connect') }}" class="btn btn-secondary">
            <i class="fa-brands fa-microsoft"></i> Connect with Microsoft
        </a>
        {{-- <a href="{{ route('yahoo.connect') }}" class="btn btn-secondary">
            <i class="fa-brands fa-yahoo"></i> Connect with Yahoo
        </a> --}}
    </div>
</div>

<style>
    .host-port-enc-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
    }
    @media (max-width: 768px) {
        .host-port-enc-row {
            grid-template-columns: 1fr;
        }
    }
    #btn-toggle-password:hover {
        color: var(--text-primary) !important;
    }
</style>

<div class="glass-panel">
    <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-envelope-open-text" style="color: var(--accent-blue);"></i> Connect Other Email (IMAP)
    </h3>
    
    <!-- Connection test status container -->
    <div id="test-connection-status" style="margin-bottom: 20px; display: none;"></div>

    <!-- Info banner for App Passwords -->
    <div class="alert alert-info" style="margin-bottom: 20px; font-size: 14px; line-height: 1.5; display: flex; align-items: flex-start; gap: 12px;">
        <i class="fa-solid fa-circle-info" style="font-size: 18px; margin-top: 2px;"></i>
        <span>
            <strong>Authentication Tip:</strong> Public email providers (like Gmail, Yahoo, or Outlook) block standard passwords for third-party apps. You must generate and use an <strong>App Password</strong> from your email account security settings, or use the direct OAuth buttons above.
        </span>
    </div>

    <form id="imap-connect-form" method="POST" action="{{ route('email.imap.store') }}">
        @csrf
        
        <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 20px;">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="yourname@domain.com" required value="{{ old('email') }}">
                @error('email')
                    <span style="font-size: 13px; color: var(--danger); margin-top: 4px; display: block;">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group">
                <label class="form-label">Password / App Password</label>
                <div style="position: relative;">
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required style="padding-right: 45px;">
                    <button type="button" id="btn-toggle-password" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 4px; font-size: 16px; transition: color 0.2s ease;">
                        <i class="fa-regular fa-eye" id="password-toggle-icon"></i>
                    </button>
                </div>
                @error('password')
                    <span style="font-size: 13px; color: var(--danger); margin-top: 4px; display: block;">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="host-port-enc-row">
            <div class="form-group">
                <label class="form-label">IMAP Host</label>
                <input type="text" name="imap_host" id="imap_host" class="form-control" placeholder="imap.example.com" required value="{{ old('imap_host') }}">
                @error('imap_host')
                    <span style="font-size: 13px; color: var(--danger); margin-top: 4px; display: block;">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group">
                <label class="form-label">IMAP Port</label>
                <input type="number" name="imap_port" id="imap_port" class="form-control" placeholder="993" required value="{{ old('imap_port') }}">
                @error('imap_port')
                    <span style="font-size: 13px; color: var(--danger); margin-top: 4px; display: block;">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group">
                <label class="form-label">Encryption</label>
                <select name="encryption" id="encryption" class="form-control" required>
                    <option value="ssl" {{ old('encryption') == 'ssl' ? 'selected' : '' }}>SSL (Secure)</option>
                    <option value="ssl/novalidate-cert" {{ old('encryption') == 'ssl/novalidate-cert' ? 'selected' : '' }}>SSL (Ignore Certificate errors)</option>
                    <option value="tls" {{ old('encryption') == 'tls' ? 'selected' : '' }}>TLS (Secure)</option>
                    <option value="tls/novalidate-cert" {{ old('encryption') == 'tls/novalidate-cert' ? 'selected' : '' }}>TLS (Ignore Certificate errors)</option>
                    <option value="notls" {{ old('encryption') == 'notls' ? 'selected' : '' }}>No TLS</option>
                </select>
                @error('encryption')
                    <span style="font-size: 13px; color: var(--danger); margin-top: 4px; display: block;">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div style="display: flex; gap: 12px; justify-content: flex-end;">
            <button type="button" id="btn-test-connection" class="btn btn-secondary" style="padding: 14px 28px;">
                <i class="fa-solid fa-spinner fa-spin" id="test-spinner" style="display: none;"></i>
                <i class="fa-solid fa-vial" id="test-icon"></i>
                <span>Test Connection</span>
            </button>
            <button type="submit" class="btn btn-primary" style="padding: 14px 28px;">
                <i class="fa-solid fa-circle-check"></i> Save Connection
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnTest = document.getElementById('btn-test-connection');
    const spinner = document.getElementById('test-spinner');
    const icon = document.getElementById('test-icon');
    const statusContainer = document.getElementById('test-connection-status');

    // Password Visibility Toggle
    const btnTogglePassword = document.getElementById('btn-toggle-password');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('password-toggle-icon');

    if (btnTogglePassword && passwordInput && toggleIcon) {
        btnTogglePassword.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fa-regular fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fa-regular fa-eye';
            }
        });
    }

    btnTest.addEventListener('click', function() {
        // Collect form data
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const imapHost = document.getElementById('imap_host').value.trim();
        const imapPort = document.getElementById('imap_port').value.trim();
        const encryption = document.getElementById('encryption').value;

        // Basic verification
        if (!email || !password || !imapHost || !imapPort) {
            showStatus('Please fill in all fields before testing the connection.', 'error');
            return;
        }

        // Show loading state
        btnTest.disabled = true;
        spinner.style.display = 'inline-block';
        icon.style.display = 'none';
        statusContainer.style.display = 'none';

        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // Make AJAX request
        fetch("{{ route('email.imap.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                email: email,
                password: password,
                imap_host: imapHost,
                imap_port: imapPort,
                encryption: encryption
            })
        })
        .then(response => {
            return response.json().then(data => {
                if (!response.ok) {
                    throw new Error(data.message || data.error || 'Connection failed.');
                }
                return data;
            });
        })
        .then(data => {
            showStatus('Successfully connected to the IMAP server!', 'success');
        })
        .catch(error => {
            showStatus(error.message || 'Unable to connect to IMAP server.', 'error');
        })
        .finally(() => {
            // Restore button state
            btnTest.disabled = false;
            spinner.style.display = 'none';
            icon.style.display = 'inline-block';
        });
    });

    function showStatus(message, type) {
        statusContainer.style.display = 'block';
        if (type === 'success') {
            statusContainer.innerHTML = `
                <div class="alert alert-success" style="margin-bottom: 0;">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>${escapeHtml(message)}</span>
                </div>
            `;
        } else {
            statusContainer.innerHTML = `
                <div class="alert alert-error" style="margin-bottom: 0;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>${escapeHtml(message)}</span>
                </div>
            `;
        }
    }

    function escapeHtml(str) {
        return str.replace(/&/g, "&amp;")
                  .replace(/</g, "&lt;")
                  .replace(/>/g, "&gt;")
                  .replace(/"/g, "&quot;")
                  .replace(/'/g, "&#039;");
    }
});
</script>
@endsection
