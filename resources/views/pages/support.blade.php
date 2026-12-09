@extends('layouts.guest.app')

@section('title', 'Support')

{{-- Public support page (routes/web.php "support", no login needed). Contact details come from
     config('app.support') — SUPPORT_EMAIL / SUPPORT_PHONE in .env — and are hidden when blank. --}}

@php
    $supportEmail = config('app.support.email');
    $supportPhone = config('app.support.phone');
@endphp

@section('content')
<div class="w-full max-w-5xl text-left">
    <div class="mb-8">
        <p class="text-xs font-semibold tracking-widest uppercase text-primary">Support</p>
        <h1 class="text-3xl font-bold mt-1">How can we help?</h1>
        <p class="opacity-70 mt-2 max-w-3xl">
            Most questions are answered in the <a href="{{ route('documentation') }}" class="link link-primary">Documentation</a>.
            The fixes below cover the problems we see most often.
        </p>
    </div>

    <div class="grid md:grid-cols-2 gap-6 mb-6">
        {{-- Contact --}}
        <div class="card bg-base-100 border border-base-300/50 shadow-sm">
            <div class="card-body space-y-3">
                <h2 class="card-title">Contact</h2>
                @if ($supportEmail || $supportPhone)
                    <ul class="space-y-2">
                        @if ($supportEmail)
                            <li>Email: <a href="mailto:{{ $supportEmail }}" class="link link-primary">{{ $supportEmail }}</a></li>
                        @endif
                        @if ($supportPhone)
                            <li>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}" class="link link-primary">{{ $supportPhone }}</a></li>
                        @endif
                    </ul>
                @else
                    <p>Contact your site's system administrator — the person who set up your account.</p>
                @endif
                <p class="text-sm opacity-70">To help us help you, include the machine's name or code, what you did, what you expected and the time it happened. A screenshot helps.</p>
            </div>
        </div>

        {{-- Before you contact us --}}
        <div class="card bg-base-100 border border-base-300/50 shadow-sm">
            <div class="card-body space-y-3">
                <h2 class="card-title">For administrators</h2>
                <p>On the server PC, the install folder's <code>deploy\windows</code> has tools that check and fix the most common problems:</p>
                <ul class="list-disc pl-5 space-y-1 text-sm">
                    <li><code>diagnose.bat</code> — checks the website, services, database and backups and saves a report to <code>storage\logs</code>. Attach it when asking for help.</li>
                    <li><code>restart.bat</code> — restarts the website and background services, e.g. after changing <code>.env</code>.</li>
                    <li><code>backup-database.bat</code> — takes a database backup now (one is also taken every Sunday at 23:00).</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Troubleshooting --}}
    <div class="card bg-base-100 border border-base-300/50 shadow-sm">
        <div class="card-body space-y-3">
            <h2 class="card-title">Troubleshooting</h2>

            <div class="join join-vertical w-full">
                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq" checked>
                    <div class="collapse-title font-medium">I can't sign in</div>
                    <div class="collapse-content text-sm space-y-2">
                        <p>Use <strong>Forgot password?</strong> on the <a href="{{ route('login') }}" class="link link-primary">sign-in page</a> to get a reset link by email. If no email arrives, ask an administrator to reset your password from the Users page — accounts can't be created from the sign-in page.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">A menu item or button is missing</div>
                    <div class="collapse-content text-sm">
                        <p>Your role doesn't include it. An administrator can change your role, or add the permission to your role or group — see <a href="{{ route('documentation') }}#users" class="link link-primary">Users, roles &amp; groups</a>.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">A machine shows Offline</div>
                    <div class="collapse-content text-sm space-y-2">
                        <p>Its sensor hasn't sent a reading within the offline timeout (10 minutes by default). Check that the sensor has power and network, and that it can reach this server. The alert closes by itself on the next reading.</p>
                        <p>If the machine is switched off on purpose, set its status to <strong>inactive</strong> so it stops raising offline alerts.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">My sensor's readings are rejected</div>
                    <div class="collapse-content text-sm space-y-2">
                        <ul class="list-disc pl-5 space-y-1">
                            <li><strong>401</strong> — the <code>X-Device-Key</code> header is missing or the key was regenerated. Copy the current key from the machine page.</li>
                            <li><strong>422</strong> — a value was refused. The response says which: a key that isn't one of the machine's parameters, a wrong type, or a value outside the parameter's min/max.</li>
                            <li><strong>429</strong> — more than 1,200 requests a minute. Slow down and retry.</li>
                        </ul>
                        <p>The machine page's <strong>API Integration</strong> card shows a working example for that machine. See <a href="{{ route('documentation') }}#sensor-api" class="link link-primary">Connecting a sensor</a>.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">Alert emails aren't arriving</div>
                    <div class="collapse-content text-sm space-y-2">
                        <p>An administrator can check <strong>Settings → Email (SMTP)</strong> and press <strong>Send test email to me</strong>. Also check your spam folder, and that you're an admin or manager, in the machine's assigned group, or on the extra recipients list in Settings → Alerting.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">The chart stopped updating live</div>
                    <div class="collapse-content text-sm">
                        <p>Refresh the page. If it still only updates every few seconds, the live-update service on the server isn't running — an administrator can run <code>restart.bat</code>. Readings are still being stored meanwhile.</p>
                    </div>
                </div>

                <div class="collapse collapse-arrow join-item border border-base-300">
                    <input type="radio" name="support-faq">
                    <div class="collapse-title font-medium">I was signed out / a page says my session expired</div>
                    <div class="collapse-content text-sm">
                        <p>Sessions end after a period without activity. Sign in again; nothing you saved is lost.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
