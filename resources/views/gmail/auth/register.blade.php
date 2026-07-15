<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Mail Hub</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="glass-panel auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fa-solid fa-envelope-open-text"></i>
                </div>
                <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 8px; color: var(--text-primary);">Create Account</h2>
                <p style="color: var(--text-secondary); font-size: 14px;">Set up a user account to manage mailbox integrations</p>
            </div>

            @if($errors->any())
                <div class="alert alert-error" style="margin-bottom: 20px; font-size: 14px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('register') }}" method="POST" style="margin-bottom: 20px;">
                @csrf
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="John Doe" required value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="name@domain.com" required value="{{ old('email') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 14px;">
                    Sign Up
                </button>
            </form>

            <div style="text-align: center; font-size: 14px; color: var(--text-secondary);">
                Already have an account?
                <a href="{{ route('login') }}" style="color: var(--accent-blue); text-decoration: none; font-weight: 600;">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>
