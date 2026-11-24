# Deployment and live acceptance record

Last updated: 2026-11-24

Status: the live test path is working. Campaign launch remains blocked on deploying the owner-approved matcher change, the 24-hour re-arm test, Meta Live-mode confirmation, the host inventory checks, and local cleanup below.

## Deployment facts

| Fact | Recorded value | Evidence / limitation |
|---|---|---|
| Inbox URL | `https://wa.xonixs.com` | Live staff login and thread verified in the browser. |
| Webhook URL | `https://wa.xonixs.com/wa/webhook` | Meta verification succeeded; real signed callbacks were stored. |
| WABA ID | `1717463009877473` | Real callback entry IDs matched this value. |
| Phone number ID | `1427706937088002` | Real callbacks matched; Meta Test dummy ID `123456123` was correctly ignored. |
| Business number | `+1 224-214-4261` | Configured production number. |
| Approved test handset | `+918790794686` | Owner-approved substitution for the handset in the original runbook. |
| Application root observed | `/var/www/vhosts/xonixs.com/wa.xonixs.com` | Artisan commands ran from this path. |
| Document root | Not verified | Must be the application's `public/` directory; confirm in Plesk before closing Task 16. |
| PHP | 8.2.36 reported | Required extensions have not yet been recorded from this host. |
| Database | MySQL/MariaDB | Database name/user and UTC checks are not yet recorded here. No credentials are stored in this document. |
| Queue | Database + every-minute Plesk scheduler | `schedule:run` executed the queue worker successfully; jobs and failed jobs were zero after the live retest. |
| TLS | Valid HTTPS | `/up` returned 200 and Meta accepted the callback URL. |
| Webhook subscription date | 2026-11-23 | `messages` field shown as Subscribed; real callbacks began arriving. |
| Deployed commit | Not verified on the host | Local verified baseline is `927737f57da9561d900c57a5b6cdd3deac9240bf`; do not claim the host matches it until checked. |
| Meta app mode | Development in the last captured evidence | Live mode has not been confirmed. Production campaign use is not yet approved. |
| Meta app ID | Unreconciled | Dashboard showed `11319335402886734`; subscribed-app evidence showed `1131935402886734` (`ETP`). |

## Public endpoint checks

| Check | Result |
|---|---|
| `GET /login` | 200 |
| `GET /up` | 200 over valid HTTPS |
| Webhook verification with wrong token | 403 |
| Unauthenticated `GET /wa/suppressions` | 401 |
| Meta webhook verification | Passed; owner captured the green verified state |
| Encryption round-trip | `ok` |
| Host configuration presence | `app_key=set`, `token=set`, `debug=off`, `ack=set`, `opt_out=set`, `export_token=set`, `my_number=set` |

## Live acceptance

| # | Acceptance line | Status | Evidence |
|---|---|---|---|
| 1 | Send one approved template to the approved test handset | PASS — approved handset substitution | `etp_welcome_c` was accepted by Meta and received on `+918790794686`. Its local outbound row was lost during the first APP_KEY failure and has not been fabricated. |
| 2 | Outbound row appears and advances to delivered | PASS for the staff reply; original template row unavailable | The live thread showed the non-automatic staff reply `Test reply from E Tax Planner inbox.` as `sent`, then `delivered`. |
| 3 | Handset reply appears and receives one automatic acknowledgement | PASS | Real inbound was stored; the automatic acknowledgement was delivered. |
| 4 | A second reply is stored without a second acknowledgement | PASS | Four inbound messages produced exactly one automatic acknowledgement. |
| 5 | Staff answers from the inbox reply box | PASS | Reply sent from `https://wa.xonixs.com/inbox/2`; UI showed the new outbound row and then `delivered`. Handset receipt still needs owner confirmation. |
| 6 | `STOP` opts out, sends one confirmation, and appears in suppressions | PASS | Live thread shows `STOP`, `OPTED OUT (inbound_keyword Tue, Nov 24, 2026 2:50 PM)`, and exactly one automatic confirmation marked `delivered`. The live-configured bench suppression list contains `918790794686`. |
| 7 | Bench refuses a send to the suppressed number | PASS | Bench returned HTTP 400: `918790794686 is on the suppression list (opted out)`. The log row is `refused` with an empty Meta message ID. The temporary allow-list entry was removed immediately afterward. |
| 8 | Bench refuses all sends when the suppression endpoint is unreachable | PASS | A dead-port run of the bench send path returned `send refused: suppression list unreachable` with `status=refused` and no Meta message ID. The live bench remained healthy and retained the real suppression list afterward. |
| 9 | R47 opt-out wording sign-off | PENDING HOST DEPLOYMENT | Owner approved the bounded wording change on 2026-11-24. Local result: 39 caught, 7 missed opt-outs, 10 false hits, 20 correct silences; 342 tests / 845 assertions and Pint pass. Live wording is not changed until this code is deployed and rechecked. |
| 10 | `WA_OPT_OUT_TEXT` is set on the host | PASS | Host verification printed `opt_out=set`. |
| 11 | Automatic acknowledgement re-arms after more than 24 hours | NOT RUN | Requires a real handset message after the previous service window expires. |

## Live evidence retained

- Real webhook events carried `entry_id=1717463009877473` and `signature_valid=valid`.
- The retest recorded four inbound messages, one outbound automatic acknowledgement, one automatic-ack row, zero queued jobs, and zero failed jobs.
- The automatic acknowledgement advanced to `delivered`, proving receipt processing.
- The staff reply advanced from `sent` to `delivered` in the live thread.
- After the owner-approved test-data reset, all WhatsApp test tables and the test contact's acknowledgement cache key were cleared; staff users and sessions were retained.
- A fresh APP_KEY was generated, configuration was cleared, and encryption round-trip plus scheduler execution passed afterward.

## Required before campaign launch

1. Acceptance lines 6–8 passed on 2026-11-24 with the bench pointed at `https://wa.xonixs.com`; keep that live configuration for future campaign sends.
2. Deploy the owner-approved matcher change, then record a fresh host wording check. The approved local result is 39 caught, 7 missed opt-outs, 10 false hits, and 20 correct silences; the six ambiguous `end`/`remove` shapes and invalid UTF-8 remain deliberate misses.
3. Run acceptance line 11 after a real 24-hour window expiry.
4. Reconcile the two Meta app IDs and switch/confirm the correct app is Live for production use.
5. Record the host document root, PHP extensions, database name/user, deployed commit, and matching PHP/database UTC instants.
6. Complete the local demo-data and credential-file cleanup.
7. Final local verification for the matcher change passed on 2026-11-24: 342 tests / 845 assertions, and Pint passed across 66 files. Host deployment, branch review, and the finish step remain.
