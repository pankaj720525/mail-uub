<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mail Hub')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div>
                <div class="logo-section">
                    <i class="fa-solid fa-envelope-open-text logo-icon"></i>
                    <span class="logo-text">Mail Hub</span>
                </div>

                <nav>
                    <ul class="nav-links">
                        <li class="nav-item {{ Route::is('email.dashboard') ? 'active' : '' }}">
                            <a href="{{ route('email.dashboard') }}">
                                <i class="fa-solid fa-inbox"></i> Mailboxes
                            </a>
                        </li>
                        <li class="nav-item {{ Route::is('email.connect') ? 'active' : '' }}">
                            <a href="{{ route('email.connect') }}">
                                <i class="fa-solid fa-plug"></i> Connect
                            </a>
                        </li>
                        <li class="nav-item {{ Route::is('email.emails') ? 'active' : '' }}">
                            <a href="{{ route('email.emails') }}">
                                <i class="fa-solid fa-envelope"></i> Synced Emails
                            </a>
                        </li>
                        <li class="nav-item {{ Route::is('email.attachments') ? 'active' : '' }}">
                            <a href="{{ route('email.attachments') }}">
                                <i class="fa-solid fa-paperclip"></i> Attachments
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="sidebar-user">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="font-size: 13px; color: var(--text-secondary);">Logged in as:</div>
                    <div style="font-weight: 600; font-size: 15px; word-break: break-all; color: var(--text-primary);">
                        {{ Auth::user()->name }}
                    </div>
                    <form action="{{ route('logout') }}" method="POST" style="margin-top: 8px;">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="width: 100%; padding: 8px; justify-content: center; font-size: 13px;">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="header-bar">
                <div>
                    <h1 class="header-title">@yield('header_title')</h1>
                    <p style="color: var(--text-secondary); margin-top: 4px; font-size: 14px;">
                        @yield('header_subtitle')
                    </p>
                </div>

                <div class="user-profile">
                    <div class="user-avatar">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                </div>
            </header>

            @if(session('success') || session('error'))
                <div class="alert-container">
                    @if(session('success'))
                        <div class="alert alert-success">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @yield('scripts')
</body>
</html>
