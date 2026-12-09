# Setup & Operations

## Local setup

```bash
composer install
npm install

cp .env.example .env         # if .env doesn't already exist
php artisan key:generate

# Edit .env: set DB_* to a running MySQL instance, and DB_DATABASE (default: bms_vishay)

php artisan migrate
php artisan db:seed          # creates roles/permissions + the default admin user + sample buildings/floors

npm run build                # or `npm run dev` while actively working on resources/js or resources/css
php artisan serve
```

`composer.json` also defines a `composer run dev` script that runs the PHP server, a queue listener, and Vite concurrently — convenient for local development:

```bash
composer run dev
```

## Default accounts

After `php artisan db:seed` (or on the first start of the Docker install, see the README):

| Email | Password | Role |
|---|---|---|
| `admin@olterra.net` | `Olterra@202612345` | `admin` |
| `admin@collins.com` | `Collins@12345` | `viewer` (dashboard, machines: view/edit/delete (no create) and alerts) |

Change this password (or delete the account and create a real one) before any non-local deployment.

## Environment variables

See `.env.example` for the full list. Application-specific ones worth knowing:

| Variable | Purpose | Default |
|---|---|---|
| `AI_PROVIDER` | `openai` or `gemini` | `openai` |
| `OPENAI_API_KEY` / `GEMINI_API_KEY` | AI provider credentials | placeholder — must be set for AI chat to work |
| `APP_EDITION` | `full` or `lite` — see [Editions & module toggles](#editions--module-toggles) below | `full` |
| `MODULE_BUILDINGS` / `MODULE_WORK_ORDERS` / `MODULE_MAINTENANCE` / `MODULE_REPORTS` / `MODULE_AI` | Force one module on or off regardless of edition | follows `APP_EDITION` |
| `SUPPORT_EMAIL` / `SUPPORT_PHONE` | Contact details on the public Support page (`/support`); blank hides them and the page says to contact the administrator | blank |
| `QUEUE_CONNECTION` | Queue driver | `database` |
| `BROADCAST_CONNECTION` | `reverb` for live updates; `null`/`log` turns them off (the machine page just polls) | `reverb` in `.env.example` |
| `REVERB_APP_ID` / `REVERB_APP_KEY` / `REVERB_APP_SECRET` | This install's Reverb credentials — make up your own random values; nothing is registered with anyone | placeholders |
| `REVERB_HOST` / `REVERB_PORT` / `REVERB_SCHEME` | Where **Laravel itself** reaches Reverb to publish — same PC, so `127.0.0.1` / `8080` / `http` | see `.env.example` |
| `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` | What the Reverb process listens on — `0.0.0.0` so browsers on the LAN can connect | `0.0.0.0` / `8080` |
| `VITE_REVERB_HOST` | **Leave blank**: the browser then connects to the host the page was opened from, so the build works unchanged if the PC's IP changes. Any `VITE_*` change needs `npm run build` | blank |
| `MAIL_MAILER` | Mail driver | `log` (emails write to `storage/logs/laravel.log` instead of sending — fine for local dev, must be changed before Phase 5's email alerts are useful in production) |
| `MAIL_TIMEOUT` | Seconds before a stalled SMTP server gives up. Keep it set: on Windows the queue worker can't time jobs out | `30` |

## Editions & module toggles

One codebase, two (or more) deployments. Rather than keeping a "lite" copy of the app in a separate repo or a long-lived branch — both of which drift from `master` the moment a machine, user or API fix lands in only one of them — a deployment chooses which modules it exposes through its own `.env`:

```
APP_EDITION=lite
```

| Edition | What's on |
|---|---|
| `full` (default) | Everything. Behaves exactly as the app did before editions existed — no `.env` change needed. |
| `lite` | The always-on core: **Machines, Machine Types, Alerts, Users/Roles/Permissions, Settings, Profile, and the sensor API** (`POST /api/machine-logs`). **Buildings & Floors, Work Orders, Maintenance, Reports and the AI chat are switched off.** |

Any single module can still be forced independently of the edition — e.g. a lite install that also wants Buildings is `APP_EDITION=lite` plus `MODULE_BUILDINGS=true`. The switchable modules are the cases of `App\Enums\AppModule` (`buildings`, `work-orders`, `maintenance`, `reports`, `ai`); the core isn't listed there because it can't be switched off. `config/modules.php` is where the env values are read; run `php artisan config:clear` after changing them if config is cached.

The `ai` module owns no permissions (the chat rides on `machines.view`): switching it off hides the machine page's floating chat button and makes `ai.questions`, `ai.chat` and `ai.check-status` answer 404.

**Nothing is deleted.** Every migration still runs and every table still exists in a lite database — `machines.building_id`/`floor_id` are simply left null, and switching a module back on later restores it with its data intact. Disabling a module changes what the app *shows and accepts*, not what it stores.

**What "off" means for a module** (see [02-architecture.md](02-architecture.md#editions--module-toggles-two-layer-enforcement) for how it's enforced):
- Its pages and endpoints answer **404**, for every role including admin.
- Its sidebar entries, dashboard cards, quick actions and "Create Work Order" buttons disappear.
- The machine form drops its Building/Floor selects, and the machines list its Building filter/columns; a Building/Floor value posted anyway is ignored, and a machine's existing location is left untouched on edit.
- Its permissions (`buildings.*`, `floors.*`, `work-orders.*`, `maintenance.view`, `reports.view`) are denied at the Gate and hidden from the role matrix and Permissions page — but kept in the database, and kept on any role that holds them when that role is saved from the (now shorter) matrix.
- `app:generate-preventive-work-orders` is skipped by the scheduler when Work Orders is off. Settings → Preventive Lead Time is hidden (its value is still carried through unchanged, since the Settings form requires it).

**Deploying two editions** is the same `master` checked out twice (or built into two images) with a different `.env` each — typically a separate database per deployment too, since the two have different users and data. Fixes to machines, users or the API land in both on the next deploy of each.

## Queue worker

**Alert and work-order emails are sent by the queue, never inside the request** - a slow or unreachable mail server must not hold up a device's POST or a button click. `MachineAlertNotification` / `WorkOrderAssignedNotification` are queued per channel: the **bell row is written immediately** (`viaConnections()` -> sync), while **email and the live push wait for the worker** (3 tries, 10 s then 60 s back-off). In Docker the `queue` container is that worker; for local `php artisan serve` run `php artisan queue:work` (or `composer run dev`), or emails stay queued. The only immediate email is Settings' "Send test email", so its error can be shown on screen.

AI insight generation ([07-ai-insights.md](07-ai-insights.md)) runs through the `database` queue driver — nothing is processed until a worker is running.

**Local development**: `php artisan queue:listen --tries=1` (already included in `composer run dev`), or `php artisan queue:work`.

**Custom commands** ([app/Console/Commands](../app/Console/Commands)):

- `php artisan app:process-queue` — checks `Queue::size()` first and skips entirely if empty (logs to the `queue_processing` channel), otherwise runs `queue:work --stop-when-empty --max-time=50 --timeout=60`. Designed to be triggered on a schedule (e.g. every minute) without leaving a worker running permanently.
- `php artisan app:run-queue-worker` — simpler variant, always runs `queue:work --stop-when-empty` and logs start/finish.
- `php artisan app:check-offline-devices {--minutes=}` — raises an `offline` alert for any machine whose `last_seen_at` is older than `--minutes` (default 10, see `AlertInterface::OFFLINE_AFTER_MINUTES`). Prints a summary either way, but only writes to `storage/logs/laravel.log` when it actually raises something — see [02-architecture.md](02-architecture.md) for the full flow.
- `php artisan app:generate-preventive-work-orders {--lead-days=}` — creates a `preventive` work order for any machine whose `next_maintenance_date` falls within `--lead-days` (default: the `preventive_lead_days` setting, see [Settings](#settings) below), skipping `inactive` machines and any machine that already has an open preventive work order (so a missed day, or running it twice, never produces a duplicate). The work order is system-generated (`created_by` null) and unassigned unless a technician is added afterward.
- `php artisan app:rollup-readings` — summarises newly stored sensor readings into per-minute rows (`machine_reading_rollups`) that the 24h / 7d / 30d chart windows read and that let detailed logs be pruned after `reading_retention_days`. Prints how many logs it read and minutes it recomputed. Safe to run any time and as often as you like (idempotent).
- `php artisan model:prune {--model=}` — Laravel's built-in pruning command; `--model=App\Models\MachineLog` (as passed on the scheduler entry below) deletes `machine_logs` rows older than the `log_retention_days` setting (default 365).

`app:process-queue` and `app:check-offline-devices` run every minute; `app:generate-preventive-work-orders` and `model:prune` run once daily — all four are registered on the scheduler (below).

## Scheduler

`routes/console.php` registers five `Schedule::command(...)` entries (`app:rollup-readings` is the newest, every minute):

```php
Schedule::command('app:check-offline-devices')->everyMinute()->withoutOverlapping();
Schedule::command('app:rollup-readings')->everyMinute()->withoutOverlapping();
Schedule::command('app:process-queue')->everyMinute()->withoutOverlapping();
Schedule::command('app:generate-preventive-work-orders')->dailyAt('01:00')->withoutOverlapping()
    ->when(fn () => AppModule::WorkOrders->isEnabled());
Schedule::command('model:prune', ['--model' => [MachineLog::class, MachineReadingRollup::class]])->daily();
```

**Storage with a fast device** (one machine, two number parameters, a reading every 100 ms; the server keeps one log per second): about 86,400 logs a day, so `reading_retention_days` = 7 holds roughly 600,000 logs (about 180 MB) plus about 2,900 summary rows a day (about 80 MB a year). Without the merge it would be 864,000 logs a day. Lower `reading_retention_days` on the Settings page if the disk is tight - the long charts keep working from the summaries.

(The `->when(...)` on the preventive-work-order entry is what skips it in a deployment with Work Orders switched off — see [Editions & module toggles](#editions--module-toggles). The entry still shows up in `schedule:list` either way.)

The offline check is listed **first** among the per-minute entries deliberately — `schedule:run` runs due commands in registration order, and `app:process-queue` can hold the process for up to ~50s, which would otherwise delay the offline check by that long on every run. The preventive-work-order generator only needs to run once a day since `next_maintenance_date` doesn't move minute to minute, and its own dedupe (an existing open preventive work order blocks a new one) makes a missed day harmless — it just catches up the next run. `model:prune` is passed `--model` explicitly (rather than relying on auto-discovery of every `Prunable` model) so it only ever touches `MachineLog`. `withoutOverlapping()` uses a cache-backed lock, which works out of the box here since `CACHE_STORE=database` and the cache table is already migrated. None of the four entries use `runInBackground()` — it shells out with POSIX-style command construction that doesn't work correctly under Windows Task Scheduler, a supported production target for this app.

A single cron/Task Scheduler entry drives all of them:

**Linux / cPanel**:
```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

**Windows**: `deploy\windows\install.bat` (or `install-services.bat`) installs the `BMS-Scheduler` service, which runs `php artisan schedule:work`, so nothing else is needed. Without that service, create a Task Scheduler task that runs every minute:
```
Program: php.exe
Arguments: artisan schedule:run
Start in: C:\path\to\BMS_VISHAY
```

For local development, `php artisan schedule:work` runs the scheduler in the foreground without needing cron/Task Scheduler. Useful commands while developing: `php artisan schedule:list` (shows all four entries and their next run time) and `php artisan schedule:test` (runs a scheduled command on demand, without waiting for its next due time).

## Live updates (Laravel Reverb) and hosting on the plant PC

**What it is.** The machine page's sensor chart, Online/Offline badge and logs table update the moment an ESP32's reading is stored, instead of on a poll. It uses [Laravel Reverb](https://laravel.com/docs/reverb): a free, open-source WebSocket server that is just another PHP process (`php artisan reverb:start`) on the same PC as the app. Nothing is rented or registered — no Pusher, no cloud account, no per-message fees. (The browser side uses the `laravel-echo` and `pusher-js` npm packages; `pusher-js` is only a client library for the Pusher *protocol* that Reverb implements and never contacts Pusher.)

It is deliberately an **add-on**: if Reverb isn't running, readings are still accepted and stored, and the page falls back to polling (the footer under the chart says `Live · instant` when pushed, `Live · every 5s` when polling).

```
ESP32 --HTTP POST--> Apache (XAMPP) :80/8080 --> Laravel --stores--> database
                                                   |
                                                   +--publishes--> Reverb :8081 --WebSocket--> browsers on the LAN
```

### Setting up the plant PC (Windows, same LAN as the ESP32s)

1. **Fixed IP.** Give the PC a DHCP reservation on the router (or a static IP). The ESP32 firmware posts to `http://<pc-ip>/api/machine-logs` and browsers open `http://<pc-ip>/`; if the address changes, devices go silent.
2. **Prerequisites.** Install the Windows software in [12-software-requirements.md](12-software-requirements.md): XAMPP (PHP 8.2), MySQL Community Server 8, Composer, Node.js, Git and NSSM (`winget install NSSM.NSSM`, then copy the 64-bit `nssm.exe` to `C:\tools\nssm\nssm.exe`). Clone the project, then run `deploy\windows\install.bat check`. It needs no admin rights, changes nothing, and lists anything missing.
3. **Run the installer.** Right-click `deploy\windows\install.bat` and choose **Run as administrator**. It asks for:
   - the website port (80, or 8080 if 80 is taken);
   - this PC's fixed IP (detected for you);
   - the MySQL login, typed hidden;
   - the edition (lite or full).

   Then it:
   - offers to switch on OPcache and intl in XAMPP's `php.ini`;
   - writes `.env` in production mode, with fresh `APP_KEY` and Reverb secrets;
   - creates the database;
   - runs `composer install --no-dev`, the migrations, and the seeders, but only on the first install;
   - runs `storage:link`, `npm ci`, `npm run build` (deleting any `public\hot`) and `php artisan optimize`;
   - installs XAMPP's Apache as the Windows service `Apache2.4`, serving `public\` on your port only. It comments out XAMPP's own `Listen 80` and HTTPS-on-443 lines, and keeps `httpd.conf.logxense-backup`. The site is `conf\extra\httpd-logxense.conf`, and its access log leaves out the sensor API;
   - installs the background services `BMS-Reverb` (live updates on port 8081), `BMS-Queue` and `BMS-Scheduler`;
   - adds inbound firewall rules for both ports on the **Domain and Private** profiles;
   - schedules the weekly database backup (every Sunday at 23:00, see [Database backups](#database-backups-windows));
   - finally runs `deploy\windows\test-install.bat`.

   Run it again after every `git pull`. It keeps `.env` (and backs it up), never seeds twice, and puts the site in maintenance mode while it updates. Don't use `php artisan serve` for production: on Windows it handles one request at a time.

   **When something looks wrong**, run `deploy\windows\diagnose.bat`. It needs no admin rights and takes about half a minute. It runs the same checks as `test-install.bat` (without the test reading), and then shows the details someone helping from afar needs:
   - the `.env` settings, with passwords and keys only shown as *set* or *EMPTY*;
   - this PC's IPs, whether each is fixed or automatic, and whether `APP_URL` still points at this PC;
   - which program holds which port;
   - each service's state, command and running-since time, including the old NSSM setting that makes stops hang;
   - the database size, the queued and failed jobs, and how long ago the last sensor reading arrived;
   - the backup task's last result and the newest backups;
   - free disk space and log file sizes;
   - the last 24 hours of `laravel.log` errors, and the last lines of the service and Apache logs.

   It saves everything to `storage\logs\diagnostic-<date>-<time>.txt`, to send to whoever supports the install. Read it first: it has no passwords, but it does show the PC's name, IPs and error messages.

   **Send test readings** without an ESP32 with `deploy\windows\send-reading.bat`. Its menu offers a normal, warning or critical temperature, your own values, or a simulation that sends a reading every 2 seconds. `send-reading.bat 25.4 61` sends one reading. The device key and the values are set at the top of the file. Don't commit it with a real key in it.

   **Test any time** with `deploy\windows\test-install.bat`. It needs no admin rights and checks:
   - the files;
   - the four services (running, and starting with Windows);
   - the database and migrations;
   - a real job through the queue worker, and that the scheduler log is fresh;
   - `/up` and the login page, on 127.0.0.1 and on the IP in `APP_URL`;
   - Reverb, with a browser-style WebSocket and a signed private-channel subscription;
   - a test reading posted with `DEMO_DEVICE_KEY` (labelled "Installation test" in the demo machine's logs), and that it's pushed back over the WebSocket;
   - the firewall rules.

   `--no-post` skips the test reading.

4. **Power.** Windows power options: never sleep or hibernate, and set Windows Update's active hours so restarts don't land mid-shift (the services come back on their own after a reboot).
5. **Check it from another PC.** Open a machine page from another PC on the LAN. The footer should read `Live · instant`. Point the ESP32 at `http://<pc-ip>[:port]/api/machine-logs` with its `X-Device-Key` (see [05-device-api.md](05-device-api.md)) and watch the chart move with no refresh.

#### What the installer does, for a manual install

- **The app.** `composer install --no-dev --optimize-autoloader`, then copy `.env.example` to `.env` and fill it in:
  - `APP_ENV=production`, `APP_DEBUG=false`;
  - the database;
  - the `REVERB_*` secrets;
  - `REVERB_PORT` / `REVERB_SERVER_PORT` = 8081 if the website uses 8080.

  Then run `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`, `npm ci && npm run build` and `php artisan optimize`. Make sure there is **no `public/hot` file**: a leftover from `npm run dev` makes pages load assets from a dev server that isn't running.
- **Website.** Point Apache at `public\` with `AllowOverride All`, using `deploy\windows\installer.php apache` or your own vhost. Install it as a service with `C:\xampp\apache\bin\httpd.exe -k install -n Apache2.4`, then open the port in the firewall.
- **Always-on processes.** `deploy\windows\install-services.bat` installs three services. Run it **as Administrator**; `install-services.bat check` previews it without admin rights:

  | Service | Runs | For |
  |---|---|---|
  | `BMS-Reverb` | `reverb:start` | live updates |
  | `BMS-Queue` | `queue:work` | alert e-mails, AI replies |
  | `BMS-Scheduler` | `schedule:work` | offline detection, per-minute summaries, pruning (the same as the Docker `scheduler` container) |

  The services start with Windows and restart if they crash. There is nothing to edit:
  - **`php.exe`:** `where php`, else `C:\xampp\php\php.exe`.
  - **`nssm.exe`:** `C:\tools\nssm\`, else `where nssm`. Set `PHP=` or `NSSM=` first to use others.
  - **Reverb port:** `REVERB_SERVER_PORT` in `.env`, else 8080.

  The script waits up to a minute for Reverb to listen. The first start as a service can take about 20 s. It opens the Reverb port on the Domain and Private profiles, and stops without installing if something else holds that port, typically a `composer run dev` window on a development PC. `deploy\windows\uninstall-services.bat` reverses it. With the scheduler service, no Task Scheduler entry is needed. Use one *instead* only if you skip `BMS-Scheduler`; see [Scheduler](#scheduler).

**Windows can't time jobs out.** The queue worker's job timeout needs PHP's `pcntl` extension, which doesn't exist on Windows, so a job that hangs would block every job behind it. The likeliest hang is a stalled SMTP server. That's capped by `MAIL_TIMEOUT` (30 seconds, `config/mail.php`): the send fails and is retried.

**After changing only `.env` (or `php.ini`):** run `deploy\windows\restart.bat` as administrator. It runs `php artisan optimize`, restarts Apache and the three background services, and checks that the website answers and Reverb listens again. It takes about 20 seconds. If a `VITE_*` value changed, run `npm run build` first. If `APP_URL`, the port, the IP or the database login changed, run `install.bat` instead.

**After changing code or `.env`:** run `install.bat` again. By hand: `php artisan optimize` (config is cached), then `php artisan reverb:restart` and `php artisan queue:restart`, because the long-running processes only re-read config when restarted. Also run `npm run build` if any `VITE_*` value changed.

**Capacity.** One Reverb process comfortably serves the handful of dashboards a plant keeps open; Reverb's horizontal scaling (Redis) is not needed here.

**Cost.** None beyond the PC: XAMPP, MySQL Community, Reverb, NSSM, Laravel Echo and `pusher-js` are all free.

#### Database backups (Windows)

`deploy\windows\backup-database.bat` dumps the database named in `.env`. It needs no admin rights and changes nothing in the database. Each run makes a folder, `storage\app\backups\<database>-<date and time>\`, with three files:

| File | Contains |
|---|---|
| `schema.sql` | Tables, views, triggers and routines, with no rows |
| `data.sql` | The rows only (`INSERT` statements) |
| `full.sql` | Both |

- **Finding `mysqldump.exe`:** `MYSQLDUMP=` if set, else the newest MySQL or MariaDB under `C:\Program Files`, else `where mysqldump`, else `C:\xampp\mysql\bin`.
- **The login** goes in a temporary option file that is deleted afterwards, so the password never appears on a command line or the screen.
- **Nothing is deleted.** Old backups stay until you remove them, and the folder is ignored by git. Copy it off the PC now and then.
- **The three files are dumped one after another**, so sensor readings that arrive in between can make them differ slightly.
- **Restore** into an empty database: `mysql -u USER -p DATABASE < full.sql`, or `schema.sql` and then `data.sql`.
- **`backup-database.bat unattended`** skips the final pause.

**Weekly, automatic.** `install.bat` creates the Task Scheduler task `LogXense\Weekly database backup`, which runs every **Sunday at 23:00** as SYSTEM, whether or not anyone is logged on. It needs administrator rights to be created, which `install.bat` already has. If the PC was off at 23:00, it runs as soon as the PC is next on.
- **Log:** each run adds its output to `storage\logs\backup.log`.
- **Check:** `test-install.bat` reports whether the task exists and how old the newest backup is (a failure after 8 days).
- **Run it now:** `schtasks /run /tn "LogXense\Weekly database backup"`. Or see it in Task Scheduler, under the *LogXense* folder.
- **Remove it:** `schtasks /delete /tn "LogXense\Weekly database backup" /f`. Running `install.bat` again puts it back.
- **Only the task is scheduled.** Nothing is deleted, so a weekly backup adds a few files every week; remove old folders by hand.
- Docker installs don't have this task.

#### Uninstalling (Windows)

`deploy\windows\uninstall.bat` undoes `install.bat`. Run it **as Administrator**; it asks before doing anything, and it is safe to run again. In order, it:

1. Removes `BMS-Reverb`, `BMS-Queue` and `BMS-Scheduler`, and the Reverb firewall rule. This is `uninstall-services.bat`.
2. Stops and removes the `Apache2.4` service, and removes the website firewall rule. It puts XAMPP's `httpd.conf` back: only the lines the installer marked are undone, so later changes of your own stay. It then deletes `conf\extra\httpd-logxense.conf`, and `httpd.conf.logxense-backup` once the file matches it again. The XAMPP Control Panel then runs Apache as before.
3. Deletes the weekly backup task.
4. Makes one last backup into `storage\app\backups`.
5. Offers to delete the database. The default answer is **No**, and it isn't offered at all unless step 4 made a complete backup in the last 30 minutes.

**Kept:**
- the project folder: `.env` with its passwords, `vendor`, `node_modules`, `public\build`, the backups and the logs;
- XAMPP, MySQL, NSSM, Node.js and Composer;
- OPcache and intl in `php.ini`.

`install.bat` puts everything back.

## Outgoing email (SMTP)

Alert emails are sent from the queue worker. Out of the box (`MAIL_MAILER=log`) they are only written to the log. To send real email, an admin opens **Settings -> Email (SMTP)**, fills in the server, port, username/password, encryption and From address, saves, and presses **Send test email to me** (it reports the server's own error if something is wrong). The password is stored encrypted and is never shown again; leaving it blank on a later save keeps it.

`MailSettings::apply()` copies the saved values over `config('mail.*')` on boot and **before every queued job** (so the long-running worker picks up changes without a restart). Setting **Site Address** makes the links inside emails use that address instead of the `APP_URL` env value. With no SMTP server saved, nothing changes and the environment mailer stays in force.

## Settings

The admin-only Settings page (`/settings`, `settings.view`/`settings.update`) holds operational configuration that used to be hardcoded: company name, extra alert-notification emails, the offline-detection timeout (`offline_timeout_minutes`, read by `app:check-offline-devices` when `--minutes` isn't passed), the preventive-maintenance lead time (`preventive_lead_days`, read by `app:generate-preventive-work-orders` when `--lead-days` isn't passed), an auto-fault-on-critical toggle, default alert thresholds applied to newly-created machines, and the machine-log retention window (`log_retention_days`, read by `MachineLog::prunable()`). Backed by `SettingInterface`/`SettingService`, cached forever and invalidated on every save — see [02-architecture.md](02-architecture.md#container-binding-registry). A change takes effect on the *next* run of the affected command/query; nothing needs restarting.

## AI agent tooling (Laravel Boost)

[laravel/boost](https://laravel.com/framework/docs/boost) is a dev-only dependency that gives AI coding agents (currently just Claude Code) Laravel-ecosystem guidelines, on-demand skills, and an MCP server for inspecting this app directly (schema, queries, logs, installed package versions) instead of guessing.

```bash
php artisan boost:mcp     # starts the MCP server manually (usually launched by the agent via .mcp.json)
php artisan boost:update  # refreshes guidelines/skills after a package upgrade (also runs on every `composer update` via post-update-cmd)
```

Generated, machine-regenerated files are gitignored (`.mcp.json`, `boost.json`) and re-created by `boost:install`/`boost:update` — don't hand-edit them. `AGENTS.md` (Boost's guidelines file for this app) and `.claude/skills/**` **are** committed, same as `docs/`.

App-specific conventions ([10-conventions.md](10-conventions.md)) are additionally mirrored into `.ai/rules/*` so an agent consults them automatically per file glob — see that doc's "AI agent rules" section for how a rule gets recorded.

Set `BOOST_RULES_ENABLED=false` to disable the `.ai/rules` feature entirely (removes the `record-rule` MCP tool).

## Logs

- Application logs: `storage/logs/laravel.log` (default `single` channel). This is also where mail bodies land while `MAIL_MAILER=log`.
- A dedicated `queue_processing` log channel is referenced by `app:process-queue` — add it to [config/logging.php](../config/logging.php) if you want it split into its own file (`storage/logs/queue_processing.log`) instead of falling back to the default channel.

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| Live chart/alerts do nothing (page looks normal, pill missing, chart says "Live · every 5s") while using `npm run dev` and opening the app by its LAN address | The browser refused the Vite dev server's scripts (CORS) so Echo never loaded. `vite.config.js` sets `server.cors: true` for this - restart `npm run dev`. `public/hot` is also stale if `npm run dev` is not running: delete it or run `npm run build` |
| Live updates stop after a restart | `php artisan reverb:start` and `php artisan queue:work` must both be running (`composer run dev` starts them); the header pill shows Live / Offline |
| AI chat stays "processing..." forever | No queue worker running — start `php artisan queue:work` (or `queue:listen`) |
| AI chat returns a generic error message | Check `storage/logs/laravel.log` for `Gemini API...`/`OpenAI...` log entries — usually a missing/invalid API key |
| Sensor POST returns 401 | Device key missing, wrong, or regenerated since the device last got it — see [05-device-api.md](05-device-api.md) |
| Sensor POST returns 422 | A field failed validation — check the response body's `errors` object against the field reference in [05-device-api.md](05-device-api.md) |
| `permission:xxx` middleware always 403s for everyone including admin | Run `php artisan db:seed --class=RolesAndPermissionsSeeder`, and if permissions were changed without re-seeding, clear Spatie's cache: `php artisan permission:cache-reset` |
| Device key card missing entirely on a machine page | The logged-in user doesn't have the `machines.view-device-key` permission — this is by design, see [06-security.md](06-security.md) |
| New migration errors about a table already existing | Someone ran `migrate:fresh` or the DB is out of sync — check `php artisan migrate:status` before creating a new migration that touches the same table |
| A list page's table never loads (spinner or blank) | Open devtools → Network and check the `/…/data` ajax request. A 403 means the role lacks the `.view` permission for that module; a 500 usually means a column name mismatch between the JS `columns` array and the DataTable class's `addColumn`/`editColumn` names — see [02-architecture.md](02-architecture.md) for the DataTables pattern |
| A table's columns look squeezed into the left half on first load | The main layout reveals page content ~300ms after load; the shared DataTables assets partial re-adjusts column widths ~400ms after load as a safety net. If it's still off, check the page sets `autoWidth: false` in its `.DataTable({...})` call |
| A machine shows "Offline" on the page but the device is actively sending readings | Either the scheduler isn't running in this environment (`schedule:run`/`schedule:work`/cron/Task Scheduler — see Scheduler above), or check `machines.last_seen_at` directly: it's only stamped by `MachineLogService::store()`, so a reading inserted any other way (a seeder, a manual DB edit) won't update it |
| The Live Sensor Readings chart on a machine page is empty even though `machine_logs` has rows for it | The chart only offers the machine's **number parameters** (edit page → Sensor Parameters) — a machine with none shows "no numeric parameters to chart". If it has some, the selected one has no `readings.<key>` values in the chosen range — the empty state says when it last reported and offers a "Show it" button; **Auto** (the default range) opens on the smallest window that contains the latest reading, so only a manual range can come up empty. If the parameter *never* reports, check the logs' `readings` JSON actually uses the parameter's `key` |
| The chart footer says `Live · every 5s` instead of `Live · instant` | The browser couldn't open the WebSocket, so it is polling (nothing is lost). Check, on the PC: `sc query BMS-Reverb` is RUNNING; `storage\logs\reverb-service.log`; that port 8080 is open on the Private network profile (`netsh advfirewall firewall show rule name="BMS Reverb (private network)"`); that `VITE_REVERB_APP_KEY` was present when `npm run build` ran (without it Echo isn't created at all); and that `public/hot` doesn't exist in production |
| `laravel.log` shows `Live broadcast failed (is Reverb running?)` | Reverb isn't reachable from Laravel (`REVERB_HOST`/`REVERB_PORT` wrong, or the service is stopped). Readings are unaffected; after the first failure Laravel stops trying for 30s, so expect at most a couple of these lines per minute while it's down |
| A device gets `422` for a reading it used to send fine | Since Phase 10 sensor values go inside a `readings` object and must match the machine's parameter keys — the response message lists the accepted keys. Check the machine's API Integration card |
| A machine due for maintenance never gets a preventive work order | Either the scheduler isn't running (see Scheduler above), the machine has no `next_maintenance_date` set (nothing to compare against), the machine's `status` is `inactive` (deliberately excluded), or it already has an open preventive work order — `app:generate-preventive-work-orders` only ever creates one at a time per machine |
| The maintenance dashboard shows a different overdue count than expected | It excludes `inactive` machines from every count (matching the work-order generator's own exclusion) — an inactive machine past its `next_maintenance_date` won't appear as overdue, since it's deliberately out of service |
