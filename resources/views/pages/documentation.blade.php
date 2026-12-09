@extends('layouts.guest.app')

@section('title', 'Documentation')

{{--
    Public user guide (routes/web.php "documentation", no login needed). It documents the edition
    that ships — machines, machine types, alerts, users/groups/roles, settings and the sensor API —
    so it deliberately says nothing about Buildings, Work Orders, Maintenance, Reports or the AI
    chat, and never names the edition (see docs/01-overview.md).
--}}

@php
    $sections = [
        'getting-started' => 'Getting started',
        'dashboard' => 'Dashboard',
        'machines' => 'Machines',
        'parameters' => 'Sensor parameters & thresholds',
        'machine-types' => 'Machine types',
        'alerts' => 'Alerts & notifications',
        'sensor-api' => 'Connecting a sensor',
        'users' => 'Users, roles & groups',
        'settings' => 'Settings',
        'profile' => 'Your profile',
    ];
@endphp

@section('content')
<div class="w-full max-w-6xl text-left">
    <div class="mb-8">
        <p class="text-xs font-semibold tracking-widest uppercase text-primary">Documentation</p>
        <h1 class="text-3xl font-bold mt-1">{{ config('app.name', 'LogXense Enterprise') }} user guide</h1>
        <p class="opacity-70 mt-2 max-w-3xl">
            How to monitor your machines, set alert limits, respond to alerts and connect a sensor.
            Need help instead? See the <a href="{{ route('support') }}" class="link link-primary">Support</a> page.
        </p>
    </div>

    <div class="grid lg:grid-cols-4 gap-6">
        {{-- Table of contents --}}
        <aside class="lg:col-span-1">
            <nav class="card bg-base-100 border border-base-300/50 shadow-sm lg:sticky lg:top-20" aria-label="Contents">
                <div class="card-body p-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wider opacity-60 mb-1">Contents</h2>
                    <ul class="menu menu-sm p-0 w-full">
                        @foreach ($sections as $anchor => $label)
                            <li><a href="#{{ $anchor }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </nav>
        </aside>

        {{-- Sections --}}
        <div class="lg:col-span-3 space-y-6">

            <section id="getting-started" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body prose-sm max-w-none space-y-3">
                    <h2 class="card-title text-xl">Getting started</h2>
                    <p>There is no public sign-up: an administrator creates your account on the <strong>Users</strong> page and gives you your email and a first password.</p>
                    <ol class="list-decimal pl-5 space-y-1">
                        <li>Open the site and sign in with your email and password.</li>
                        <li>Forgot it? Use <strong>Forgot password?</strong> on the sign-in page to get a reset link by email, or ask an administrator to reset it for you.</li>
                        <li>Change the first password from <strong>Profile</strong> (top-right menu) once you're in.</li>
                    </ol>
                    <p>What you see depends on your role. A menu item or button that's missing usually means your role doesn't include it — see <a href="#users" class="link link-primary">Users, roles &amp; groups</a>.</p>
                    <p>The header has a <strong>search box</strong> (find a machine by name or code), the <strong>notification bell</strong> (new alerts) and a <strong>light/dark</strong> switch.</p>
                </div>
            </section>

            <section id="dashboard" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Dashboard</h2>
                    <p>The first page after signing in. It summarises the whole site: how many machines are running, open alerts, a 7-day alert trend and the most recent alerts. Every number is live — click through to the machine or alert behind it.</p>
                </div>
            </section>

            <section id="machines" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Machines</h2>
                    <p><strong>Machines</strong> lists every machine with its type and status. Search and filter the list, or open a machine to see its page.</p>

                    <h3 class="font-semibold mt-2">Adding a machine</h3>
                    <ol class="list-decimal pl-5 space-y-1">
                        <li>Click <strong>Add Machine</strong>.</li>
                        <li>Enter a name and a unique machine code, pick its <a href="#machine-types" class="link link-primary">type</a> and status, and fill in the type's specification fields.</li>
                        <li>Add its <a href="#parameters" class="link link-primary">sensor parameters</a> — what the sensor will report — or copy them from a similar machine.</li>
                        <li>Save, then generate a device key so the sensor can start sending (see <a href="#sensor-api" class="link link-primary">Connecting a sensor</a>).</li>
                    </ol>

                    <h3 class="font-semibold mt-2">The machine page</h3>
                    <ul class="list-disc pl-5 space-y-1">
                        <li><strong>At a glance</strong> — online/offline, last reading, readings today and open alerts.</li>
                        <li><strong>Live Sensor Readings</strong> — a chart that updates as readings arrive. Pick a window from 5 minutes to 30 days; warning and critical limits are drawn as bands. Hover a point to see the value, its range and how many readings it covers.</li>
                        <li><strong>Recent Alert-Level Logs</strong> and <strong>Machine Logs</strong> — every reading and event, filterable by severity, type and date.</li>
                        <li><strong>Device API Key</strong> and <strong>API Integration</strong> — the machine's sensor key and a ready-made example request.</li>
                        <li><strong>Activity</strong> — who changed what on this machine, and when.</li>
                    </ul>
                    <p>Set a machine to <strong>inactive</strong> when it's switched off on purpose: it won't raise "offline" alerts while it's silent.</p>
                </div>
            </section>

            <section id="parameters" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Sensor parameters &amp; thresholds</h2>
                    <p>A parameter is one value a machine's sensor reports, such as "Coolant temperature (°C)". Manage them on the machine's <strong>Edit</strong> page, under <strong>Sensor Parameters</strong>.</p>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead><tr><th>Setting</th><th>What it does</th></tr></thead>
                            <tbody>
                                <tr><td>Label &amp; unit</td><td>How the value is shown on charts and logs. The <em>key</em> the sensor sends is generated from the label and never changes once saved.</td></tr>
                                <tr><td>Data type</td><td>Number, yes/no or text. Only number parameters are charted and can raise alerts.</td></tr>
                                <tr><td>Min / max</td><td>The valid range. A reading outside it is rejected as a sensor fault, not stored.</td></tr>
                                <tr><td>Required</td><td>Every sensor reading must include this value.</td></tr>
                                <tr><td>Warning low / high</td><td>Going below the low or above the high value raises a <span class="badge badge-warning badge-sm">warning</span> alert.</td></tr>
                                <tr><td>Critical low / high</td><td>Going below the low or above the high value raises a <span class="badge badge-error badge-sm">critical</span> alert.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-info text-sm">
                        <span>Example: a cold room with warning below 20 / above 40 and critical below 10 / above 80. A reading of 30 is normal, 45 is a warning and 85 is critical. Leave a bound empty to not check it.</span>
                    </div>
                </div>
            </section>

            <section id="machine-types" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Machine types</h2>
                    <p><strong>Machine Types</strong> (e.g. Chiller, Generator, Pump) decide which specification fields a machine of that type has — text or number fields such as "Capacity (kW)". Edit a type to add, rename or remove its fields.</p>
                    <p>A type can't be deleted while any machine still uses it; move those machines to another type first.</p>
                </div>
            </section>

            <section id="alerts" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Alerts &amp; notifications</h2>
                    <p>Alerts are raised automatically — nobody has to watch the charts.</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li><strong>Threshold alerts</strong> — a reading crosses a parameter's warning or critical limit. There's one open alert per machine and parameter: repeated bad readings update it, and it's escalated if a warning becomes critical.</li>
                        <li><strong>Offline alerts</strong> — a machine's sensor has stopped reporting for longer than the offline timeout (10 minutes unless changed in <a href="#settings" class="link link-primary">Settings</a>). Machines that have never reported, or are set to inactive, are skipped.</li>
                        <li><strong>Automatic resolve</strong> — once readings stay back within limits for a few seconds, or an offline sensor reports again, the alert closes by itself.</li>
                    </ul>

                    <h3 class="font-semibold mt-2">Working an alert</h3>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="badge badge-error">Open</span><span class="opacity-50">→</span>
                        <span class="badge badge-warning">Acknowledged</span><span class="opacity-50">→</span>
                        <span class="badge badge-success">Resolved</span>
                    </div>
                    <p><strong>Acknowledge</strong> an alert to show the team someone is on it, and <strong>Resolve</strong> it once fixed. The alert's page keeps a trail of who did what and when.</p>

                    <h3 class="font-semibold mt-2">Who is notified</h3>
                    <p>Each new or escalated alert goes to the notification bell and by email to administrators and managers, members of the machine's assigned group, and any extra addresses in Settings → Alerting.</p>
                </div>
            </section>

            <section id="sensor-api" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Connecting a sensor</h2>
                    <p>A sensor (ESP32, PLC gateway, script…) sends readings over HTTP. The machine's <strong>API Integration</strong> card shows the exact keys and an example built for that machine — start there.</p>

                    <h3 class="font-semibold mt-2">1. Get the device key</h3>
                    <p>On the machine page, <strong>Device API Key → Generate Key</strong>. Each machine has one key; regenerating it stops the old one working straight away.</p>

                    <h3 class="font-semibold mt-2">2. Send readings</h3>
                    <div class="mockup-code text-xs">
                        <pre data-prefix=""><code>POST {{ url('/api/machine-logs') }}</code></pre>
                        <pre data-prefix=""><code>Content-Type: application/json</code></pre>
                        <pre data-prefix=""><code>X-Device-Key: &lt;the machine's key&gt;</code></pre>
                        <pre data-prefix=""><code></code></pre>
                        <pre data-prefix=""><code>{ "log_type": "sensor_reading",</code></pre>
                        <pre data-prefix=""><code>  "readings": { "temperature": 42.7, "humidity": 55.2 } }</code></pre>
                    </div>
                    <ul class="list-disc pl-5 space-y-1 text-sm">
                        <li>The keys inside <code>readings</code> must be the machine's parameter keys. The key identifies the machine, so no machine ID is sent.</li>
                        <li><code>log_type</code> is required; use <code>sensor_reading</code> for normal readings.</li>
                        <li>Optional: <code>event</code>, <code>notes</code>, <code>severity</code> (<code>info</code>, <code>warning</code>, <code>error</code>, <code>critical</code>) and <code>logged_at</code> (ISO 8601, to replay buffered readings).</li>
                        <li>Sensors may send up to 1,200 requests a minute (20 a second).</li>
                    </ul>

                    <h3 class="font-semibold mt-2">3. Check the response</h3>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead><tr><th>Status</th><th>Meaning</th><th>What the sensor should do</th></tr></thead>
                            <tbody>
                                <tr><td><span class="badge badge-success badge-sm">201</span></td><td>Reading stored</td><td>Carry on.</td></tr>
                                <tr><td><span class="badge badge-error badge-sm">401</span></td><td>Key missing or wrong</td><td>Stop retrying; get the current key from the machine page.</td></tr>
                                <tr><td><span class="badge badge-warning badge-sm">422</span></td><td>A value was rejected</td><td>Read the message: unknown key, wrong type or out of range.</td></tr>
                                <tr><td><span class="badge badge-warning badge-sm">429</span></td><td>Too many requests</td><td>Wait a few seconds, then retry.</td></tr>
                                <tr><td><span class="badge badge-ghost badge-sm">5xx</span></td><td>Server or network problem</td><td>Retry with a growing delay; buffer readings and resend them with their <code>logged_at</code>.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <h3 class="font-semibold mt-2">Example: curl</h3>
                    <div class="mockup-code text-xs">
                        <pre data-prefix="$"><code>curl -X POST {{ url('/api/machine-logs') }} \</code></pre>
                        <pre data-prefix=""><code>  -H "Content-Type: application/json" \</code></pre>
                        <pre data-prefix=""><code>  -H "X-Device-Key: YOUR_DEVICE_KEY" \</code></pre>
                        <pre data-prefix=""><code>  -d '{"log_type":"sensor_reading","readings":{"temperature":42.7}}'</code></pre>
                    </div>

                    <h3 class="font-semibold mt-2">Example: ESP32 (Arduino)</h3>
                    <div class="mockup-code text-xs">
                        <pre data-prefix=""><code>HTTPClient http;</code></pre>
                        <pre data-prefix=""><code>http.begin("{{ url('/api/machine-logs') }}");</code></pre>
                        <pre data-prefix=""><code>http.addHeader("Content-Type", "application/json");</code></pre>
                        <pre data-prefix=""><code>http.addHeader("X-Device-Key", "YOUR_DEVICE_KEY");</code></pre>
                        <pre data-prefix=""><code>int status = http.POST("{\"log_type\":\"sensor_reading\",\"readings\":{\"temperature\":42.7}}");</code></pre>
                        <pre data-prefix=""><code>http.end();</code></pre>
                    </div>
                    <p class="text-sm opacity-70">Sending many readings a second is fine: they're combined into one point per second (average, lowest and highest), and every single reading is still checked against the alert limits.</p>
                </div>
            </section>

            <section id="users" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Users, roles &amp; groups</h2>
                    <p>Each user has one <strong>role</strong>, which decides what they can see and do. The built-in roles:</p>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead><tr><th>Role</th><th>Can</th></tr></thead>
                            <tbody>
                                <tr><td><span class="badge badge-primary badge-sm">admin</span></td><td>Everything, including users, roles, groups and Settings.</td></tr>
                                <tr><td><span class="badge badge-sm">manager</span></td><td>Add and edit machines and machine types, view device keys, work alerts, and view users and roles. Receives alert emails.</td></tr>
                                <tr><td><span class="badge badge-sm">technician</span></td><td>View machines and edit their details, view device keys and work alerts.</td></tr>
                                <tr><td><span class="badge badge-sm">viewer</span></td><td>View, edit and delete machines, view device keys and work alerts.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="list-disc pl-5 space-y-1">
                        <li><strong>Users</strong> — add people, change their role, reset a password or remove an account.</li>
                        <li><strong>Roles</strong> — create your own roles with a permission checklist, and move users between roles. The admin role can't be changed.</li>
                        <li><strong>Groups</strong> — a team of users (e.g. "Night shift"). A group can hold roles and extra permissions its members inherit, and can be assigned to machines so its members get those machines' alert emails.</li>
                        <li><strong>Permissions</strong> — a read-only list of every permission and which roles hold it.</li>
                    </ul>
                </div>
            </section>

            <section id="settings" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Settings</h2>
                    <p>Administrators only.</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li><strong>Company</strong> — the company name shown in the app and emails.</li>
                        <li><strong>Data Retention</strong> — how long detailed sensor readings are kept (7 days by default) and how long logs and per-minute summaries are kept (365 days by default). Older data is removed once a day.</li>
                        <li><strong>Alerting</strong> — the offline timeout and extra email addresses that receive every alert.</li>
                        <li><strong>Email (SMTP)</strong> — the mail server used for alert and password-reset emails. Use <strong>Send test email to me</strong> to check it.</li>
                        <li><strong>Theme Selection</strong> — the colour scheme.</li>
                    </ul>
                </div>
            </section>

            <section id="profile" class="card bg-base-100 border border-base-300/50 shadow-sm scroll-mt-20">
                <div class="card-body space-y-3">
                    <h2 class="card-title text-xl">Your profile</h2>
                    <p>Open <strong>Profile</strong> from the top-right menu to change your name, email or password. Changing the password asks for your current one.</p>
                </div>
            </section>

        </div>
    </div>
</div>
@endsection
