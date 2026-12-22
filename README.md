# Subsystem 3 - Module 1: Passenger Check-in & Pass Verification (Sprint 1)
# Subsystem 3 - Module 2: Service Disruption & Delay Alerts (Sprint 2)

Module 2 is described in the last section of this file.

A passenger enters a pass code and picks a shuttle. The backend checks the pass (exists, active, inside its dates),
applies the single-trip and duplicate rules, and logs every attempt. An admin page lists the log.

## Run on XAMPP
1. Put the repo folder in `C:\xampp\htdocs\` and start Apache + MySQL.
2. phpMyAdmin > Import: `database/s3_schema.sql`, then `database/s3_seed.sql` (creates database `utcompass_s3_demo`).
3. Open `http://localhost/<repo-folder>/reservations/checkin.php`. Try UTC-1001 (valid), 1002 (expired), 1003 (suspended), 1004 (single-trip), 1005 (not yet valid), 1006 (cancelled).
4. Admin log: `http://localhost/<repo-folder>/reservations/history.php`.

Database settings default to XAMPP (`root`, no password). Override with `UTCOMPASS_DB_HOST`, `UTCOMPASS_DB_PORT`, `UTCOMPASS_DB_NAME`, `UTCOMPASS_DB_USER`, `UTCOMPASS_DB_PASSWORD`.

## Files (team project structure)
| Part | Files |
|------|-------|
| Pages | `reservations/checkin.php` (passenger), `reservations/history.php` (admin) |
| Style / script / image | `assets/style/utcompass-s3.css`, `assets/script/checkin.js`, `assets/img/logo.png` |
| API | `api/reservations/checkin.php`, `verify_pass.php`, `checkin_history.php`, `shuttles.php`, `csrf.php` |
| Shared PHP | `includes/pass_verification.php` (rules), `config/db_s3.php` (connection) |
| Database | `database/s3_schema.sql`, `database/s3_seed.sql` |
| Tests | `tests/subsystem3/pass_verification_test.php`, `postman_collection.json`, `test_cases.md` |

## API
| Endpoint | Method | Input |
|----------|--------|-------|
| `api/reservations/verify_pass.php` | GET | `pass_code` (checks only, no log) |
| `api/reservations/checkin.php` | POST | `csrf`, `pass_code`, `shuttle_id` (rejections are HTTP 200 with `success:false` and a `reason_code`) |
| `api/reservations/checkin_history.php` | GET | optional `result`, `shuttle_id`, `date`, `limit` |
| `api/reservations/shuttles.php`, `csrf.php` | GET | none |

`reason_code`: ok, not_found, suspended, cancelled, not_yet_valid, expired, single_used, duplicate.

## Styling
Pages use `assets/style/utcompass-s3.css` (maroon / teal palette from the team Canva designs and logo, set as CSS variables at the top of the file) and the team logo in `assets/img/logo.png`.

## Tests
`php tests/subsystem3/pass_verification_test.php` runs on an in-memory SQLite copy of the tables (no MySQL needed). Postman: import `tests/subsystem3/postman_collection.json`, set `base_url`, run request 0 first (it fetches the CSRF token and the session cookie).

## Known limits
- No login yet: the history page and API are open. Campus login and admin protection come at Sprint 4 integration.
- `shuttles` is this module's own list (separate database). At integration, map it to Subsystem 2's vehicles table.

---

# Module 2: Service Disruption & Delay Alerts (Sprint 2)

An admin posts an alert (delay, disruption or route change) for one shuttle or for all shuttles, with a severity of info, warning or critical. Passengers see the active alerts on a board, filtered by shuttle or type. The admin resolves an alert when the problem is over, and it leaves the board.

## Run on XAMPP
1. Module 1 must already be imported (`database/s3_schema.sql`).
2. phpMyAdmin > Import: `database/s3_alerts_schema.sql`, then `database/s3_alerts_seed.sql`.
3. Passenger board: `http://localhost/<repo-folder>/reservations/alerts.php`
4. Admin page: `http://localhost/<repo-folder>/reservations/admin_alerts.php`

## Files
| Part | Files |
|------|-------|
| Pages | `reservations/alerts.php` (passenger), `reservations/admin_alerts.php` (admin) |
| Script | `assets/script/admin_alerts.js` (style is added to `assets/style/utcompass-s3.css`) |
| API | `api/reservations/alerts_list.php`, `alert_create.php`, `alert_resolve.php` |
| Shared PHP | `includes/service_alerts.php` (rules, function names start with `sa_`) |
| Database | `database/s3_alerts_schema.sql`, `database/s3_alerts_seed.sql` |
| Tests | `tests/subsystem3/service_alerts_test.php` |

## API
| Endpoint | Method | Input |
|----------|--------|-------|
| `api/reservations/alerts_list.php` | GET | optional `status` (active, resolved, all), `shuttle_id`, `alert_type`, `limit` |
| `api/reservations/alert_create.php` | POST | `csrf`, `alert_type`, `severity`, `title`, `message`, `shuttle_id` (empty = all), `delay_minutes` (needed for delay). Bad input = HTTP 422 with an `errors` object |
| `api/reservations/alert_resolve.php` | POST | `csrf`, `id`. Unknown id = 404, already resolved = 409 |

Get the `csrf` value from `api/reservations/csrf.php`, the same as Module 1.

## Tests
`php tests/subsystem3/service_alerts_test.php` runs on an in-memory SQLite copy of the tables (no MySQL needed).

## Known limits
- No login yet: the admin page and the create and resolve APIs are open. Admin protection comes at Sprint 4 integration.
- Alerts are shown on their own board. They are not pushed to phones yet.
