# Winter Workshop · Santa's Workshop (Project 3)

A winter image-tile Fifteen Puzzle. Players restore three illustrated scenes (Snowfall, Aurora, Gift Glow), earn and spend Snowflake magic, unlock a branching story, solve boards with friends, and get a next difficulty picked from the runs they actually finished.

**Team:** Session Breakers · CSC 6370 (Graduate), Section 1 · Aishwarya Nuni (Product Owner, Project Leader) · Adithya Godavarthi (Scrum Master) · Nirupamarayudu Chitturi (Developer, QA Lead)

| | |
|---|---|
| Codd application | https://codd.cs.gsu.edu/~anuni1/Project03_WinterWorkshop/ |
| Repository | https://github.com/adithya-11/web_project03 |
| Team video | _add the unlisted YouTube / Drive link before submitting_ |

Track: Graduate (all six graduate features). Version: 01, Santa's Workshop.

![Landing page with the 3D winter scene](docs/screenshots/01-landing.png)

| Workshop (4×4) | Finished board | 10×10 board | Phone (390 px) |
|---|---|---|---|
| ![](docs/screenshots/02-workshop-4x4.png) | ![](docs/screenshots/03-completed-results.png) | ![](docs/screenshots/04-workshop-10x10.png) | ![](docs/screenshots/10-mobile-390.png) |
| **Story** | **Progress** | **Rankings** | **Friends** |
| ![](docs/screenshots/05-story.png) | ![](docs/screenshots/06-progress.png) | ![](docs/screenshots/07-rankings.png) | ![](docs/screenshots/08-friends.png) |

Presentation answer index (speaker, question, evidence, timestamp): [`docs/PRESENTATION.md`](docs/PRESENTATION.md). Evidence per feature: [`docs/EVIDENCE.md`](docs/EVIDENCE.md). Development journal: [`docs/JOURNAL.md`](docs/JOURNAL.md).

## Data flow

```
tile click / key / swipe ─► js/game.js act() ─► js/service.js POST api/actions.php {actionId, runId, revision, tile}
   ▲                                                     │
   │                                  includes/api.php serve(): session, CSRF, JSON, lock user + run row
   │                                                     │
   │                          includes/puzzle.php validateAndApplyMove()  ── reject ─► 422 / 409 + snapshot
   │                                                     │ accept
   │                       UPDATE game_sessions, INSERT move_events (one transaction)
   │                       on completion: includes/complete.php → magic_ledger, skill_history, gifts, story
   └──── render(snapshot) ◄── JSON {data: snapshot} ◄────┘
finish ─► POST api/scores.php {runId} ─► leaderboard_results ─► GET api/scores.php ─► leaderboard.php
```

## What is in the build

| Area | Where it lives |
|---|---|
| Board engine, legal moves, row/column segment shuffle | `js/engine.js` (client), `includes/puzzle.php` (server, authoritative) |
| Run lifecycle (start, reset, abandon, resume, sync) | `api/runs.php` |
| Moves and assistance (hint, preview, magic) | `api/actions.php`, `includes/magic.php` |
| Completion transaction (magic, skill, gifts, story, analytics) | `includes/complete.php` |
| Rankings save/list | `api/scores.php`, `leaderboard.php`, `js/rankings.js` |
| Adaptive difficulty (Three-Run Effort Estimate) | `includes/adaptive.php` |
| Player analytics | `progress.php`, `api/analytics.php` |
| Branching story | `includes/story.php`, `api/story.php`, `story.php`, `js/story.js` |
| Gifts | `includes/gifts.php` (catalog, grants, inventory) |
| Friends, gift sharing, challenges, shared boards | `api/social.php`, `social.php`, `js/social.js` |
| Themes, audio, motion, board tilt | `js/theme.js`, `css/theme.css`, `css/winter.css` |
| 3D backdrop and celebration burst | `js/winter3d.js` (three.js r187 in `assets/vendor/`) |
| Schema | `database/schema.sql` |
| Tests | `tests/` (see below) |

## Setup on Codd

1. Clone into `~/public_html/Project03_WinterWorkshop`.
2. Credentials stay outside source and outside the web root. Either set the environment variables `PUZZLE_DB_HOST`, `PUZZLE_DB_PORT`, `PUZZLE_DB_NAME`, `PUZZLE_DB_USER`, `PUZZLE_DB_PASS`, or copy `config.example.ini` to `~/winter_workshop.ini` (one level above `public_html`), fill in the course-assigned values and `chmod 644` it. Environment variables win if both exist. `*.ini` is git-ignored.
3. Create the tables with the MySQL CLI (handwritten SQL, no GUI tools). **Re-running drops and recreates every table.**
   ```
   mysql -h "$PUZZLE_DB_HOST" -u "$PUZZLE_DB_USER" -p "$PUZZLE_DB_NAME" < database/schema.sql
   mysql -h "$PUZZLE_DB_HOST" -u "$PUZZLE_DB_USER" -p "$PUZZLE_DB_NAME" -e "SHOW TABLES;"
   ```
4. Open the Codd URL, create an account and play.
5. Outage drill (rubric F1): set `PUZZLE_SIMULATE_OUTAGE = "1"` in `~/winter_workshop.ini` (or the environment). Every database call for this app fails as if MySQL were unreachable: sign-in reports the service as unavailable and the game switches to a labelled visit-only practice copy with no saves. Set it back to `"0"` and reload to recover. Shared Codd services are never stopped.
6. Optional, for the recorded defense only: put `PUZZLE_ALLOW_FIXTURES=1` in the environment (or the ini file) to allow the exact 4×4 anchor board. Remove it afterwards.

Database driver: Codd guarantees `mysqli`; the app uses `pdo_mysql` when it is installed and otherwise falls back to `mysqli` automatically (same interface, same error codes). Force one with `PUZZLE_DB_DRIVER=pdo` or `mysqli`. The full test suite passes on both.

Score routes: the proposal's `api/scores.php` (GET list, POST save) plus the hub-style aliases `GET api/scores_list.php` and `POST api/scores_save.php`, which run the same code. To confirm a saved row in the Codd CLI:
```
SELECT run_id,mode,size,difficulty,assisted,moves,elapsed_ms,completed_at FROM leaderboard_results ORDER BY saved_at DESC LIMIT 5;
```

Requirements: PHP 8.0+ with `mysqli` (or `pdo_mysql`) and `mbstring`, MySQL 5.7+/8 or MariaDB 10.4+ (uses JSON, CHECK, generated columns). Checked locally on PHP 8.3 + MariaDB 10.11; verify once on Codd.

## Tests

```
php tests/engine_test.php          # PHP move rules + generator solvability (no DB)
node tests/engine.test.mjs         # same fixtures against js/engine.js (PHP/JS parity)
BASE=<app url> php tests/api_test.php       # 21 checks: illegal/stale/malformed/CSRF/ownership, save, rank, reset
BASE=<app url> php tests/adaptive_test.php  # anchor + abandoned 4th run (add PUZZLE_ALLOW_FIXTURES=1 for replay checks)
BASE=<app url> php tests/adaptive_test.php --inject-bug   # same checks against an "all sessions" query: FAILS on purpose
BASE=<app url> php tests/story_test.php     # 20 checks: early/incompatible requests, both branches, gifts
BASE=<app url> php tests/social_test.php    # 32 checks incl. a real concurrent two-move race on a shared board
bash tests/run_all.sh              # everything
php tests/evaluate.php             # measured comparisons (see below)
```
API suites need `PUZZLE_DB_*` set in the shell too: they read stored solution paths to finish runs and read rows back to prove what did and did not change. They create throwaway accounts with random names.

Last local run (PHP 8.3, MariaDB 10.11, both PDO and mysqli drivers): engine PHP and JS all passed; api 21/21, adaptive 15/15, story 20/20, social 32/32. **Re-run on Codd and paste that output here before submitting.**

## API contract

All responses: `{"data": …}` or `{"error": {"code", "message", "snapshot"}}`. State-changing calls are `POST`, JSON, need the session cookie, the `X-CSRF-Token` header and a 32-hex `actionId` (a retry with the same `actionId` is answered from what was stored).

| Route | Request | Response / outcomes |
|---|---|---|
| `POST api/runs.php` | `type`: start, reset, abandon, resume, check, sync; `runId`, `revision`; for start `size`, `mode`, `tier` (Easy/Normal/Hard/Adaptive) | snapshot: id, board, revision, moves, status, kind, tier, allowances, balance, `reason` for Adaptive |
| `POST api/actions.php` | `runId`, `revision`, `type` slide/hint/preview/extend/extra, `tile` | new snapshot; on completion also `rewards`, `next`, `story` |
| `POST api/scores.php` | `runId` | stored result + rank. 409 not completed, 422 shared board, 403 not yours; retries return the same row |
| `GET api/scores.php` | `mode`, `size`, `tier`, `assisted` (0/1) | top 25 ordered by moves, time, completion time, run id |
| `POST api/story.php` | `type` state/choose/start/restart, `branch`, `tier` | chapter state; 409 early or incompatible requests |
| `POST api/social.php` | request, respond, visibility, share, challenge, accept_challenge, collab, join | see the comment block at the top of the file |
| `POST api/analytics.php` | `type:'hint'`, `label`, `ms`, `size` | client-measured hint outcome |
| `POST api/preferences.php` | `settings` (6 fields) or none to read | stored preferences |

Status codes: 400 malformed JSON, 401 signed out, 403 CSRF/ownership, 404 unknown user, 405 wrong method, 409 stale revision / ended run / duplicate, 422 invalid field, 503 database unavailable. On timeout the client asks `runs.php type:check` whether its action landed before retrying. If the database stays down the game switches to a clearly labelled visit-only practice copy with no saves, rewards or later sync.

## Architecture anchor (proposal §3.7)

State owner: the PHP run service (`game_sessions` row). The JS controller (`js/game.js`) holds the displayed snapshot. `applyMove()` (`js/engine.js`) and `validateAndApplyMove()` (`includes/puzzle.php`) enforce the same rule, fixture-tested in `tests/fixtures/moves.json`.

Anchor board `[1..12, 13, 14, 0, 15]`: tile 12 is rejected (diagonal), revision and moves stay 0; tile 15 completes at revision 1 in one transaction that also writes skill, gift and magic rows once; `POST scores` saves the one-move result under the run id; `GET scores` reads it back after reload. `tests/adaptive_test.php` runs exactly this.

Injected failure: three completed 4×4 Normal runs with effort 0.70, 0.60, 0.50 → weighted estimate (0.70·1 + 0.60·2 + 0.50·3)/6 = **0.567** → below 0.80 → **Hard**. A fourth run abandoned after three moves and a hint leaves `skill_history` unchanged and the next tier still Hard. The eligibility filter lives in one query, `recentEfforts()` in `includes/adaptive.php`. With `--inject-bug` the test reads every session instead and fails with estimate 0.399.

The completion boundary, not a timer or a screen event, owns the skill update: `onComplete()` runs inside the same transaction as the final accepted slide, so a run either produces exactly one skill row or none.

## Measured comparisons

Shuffle strategy, same seeds and step budget (`php tests/evaluate.php --shuffle-only`, local PHP 8.3):

```
Shuffle comparison, 100 seeds per cell (seed k*7919), PHP 8.3.6
board      tier    | segment shuffle (shipped)    | single slides (same budget) 
                   |    swaps manhattan  ms/board |    swaps manhattan  ms/board
3×3       Easy    |      8.1       7.9     0.007 |      6.0       5.9     0.003
3×3       Normal  |     20.1      12.2     0.018 |     15.0      10.8     0.006
3×3       Hard    |     40.5      14.1     0.030 |     30.0      12.5     0.012
4×4       Easy    |     13.5      12.8     0.014 |      8.0       7.8     0.004
4×4       Normal  |     33.5      21.3     0.031 |     20.0      14.8     0.009
4×4       Hard    |     65.9      29.2     0.062 |     40.0      21.6     0.017
6×6       Easy    |     28.4      25.3     0.036 |     12.0      11.3     0.008
6×6       Normal  |     70.0      47.0     0.086 |     30.0      23.7     0.017
6×6       Hard    |    139.8      68.1     0.168 |     60.0      38.1     0.029
8×8       Easy    |     48.4      42.7     0.075 |     16.0      14.9     0.013
8×8       Normal  |    118.5      81.9     0.179 |     40.0      31.8     0.025
8×8       Hard    |    238.5     122.0     0.358 |     80.0      53.4     0.045
10×10     Easy    |     76.2      65.5     0.137 |     20.0      18.3     0.018
10×10     Normal  |    185.9     125.1     0.332 |     50.0      39.6     0.036
10×10     Hard    |    365.5     186.7     0.655 |    100.0      70.4     0.064
```
Segment shuffles give about 1.3–2.7× the starting Manhattan distance of single slides for the same number of random decisions, at well under 1 ms per board even for 10×10 Hard. Accepted cost: shuffle length overstates difficulty, which is why effort uses measured time and moves, not the path length.

Predictor: `php tests/evaluate.php` compares the Three-Run Effort Estimate with a constant Normal prediction (E = 1.00) on stored completions, each predicted only from earlier ones. **Run it on Codd after the team's pilot runs and record the MAE, sample size and size coverage here.** (Local numbers came from test fixtures and are not evidence.) Pars v1 are provisional: move par = 1.5 × mean generated path length, time par = 1.2 s per par move.

## Graduate features: evidence map

See `docs/EVIDENCE.md` for each feature's user action, state owner, before/after readback, failure path, test and source.

## Submitting

Each member uploads their own `.txt` to iCollege by December 14, 2026, 11:59 PM Eastern, using [`docs/submission_template.txt`](docs/submission_template.txt). Open all three links in an incognito window first. If the repository is private, add the instructor as a collaborator. No ZIP is required.

## Known limitations

- Shared boards use 1.5 s polling, not push; a partner sees moves up to ~1.5 s late. Conflicts are still resolved by the server.
- Pars are calibrated from generator statistics, not players. Expect the thresholds to need one recalibration pass.
- Large boards (8×8, 10×10) often get the labelled greedy hint because A* hits its time budget.
- The 3D backdrop needs WebGL; without it the page keeps a CSS gradient. High contrast and the Animations toggle switch it off.
- Times shown on Progress use the database server's clock.

## Credits and assistance

- three.js r187, MIT licence (`assets/vendor/three.LICENSE`), bundled tree-shaken and unmodified.
- Scene art is drawn in code by the team (`js/theme.js`); music and effects are synthesized with the Web Audio API.
- Visual direction for the 3D hero was inspired by the browsing style of threeui.com; no code or assets were copied.
- AI assistance: the proposal was prepared with ChatGPT; parts of the implementation, tests and documentation were drafted with Claude (Anthropic). The team reviewed, ran and is responsible for all of it. Details per change are in `docs/JOURNAL.md`.
