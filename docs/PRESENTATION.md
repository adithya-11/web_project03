# Presentation plan and answer index

Video title: **Project3_SessionBreakers_CSC6370** · one team recording, 1200–1500 seconds inclusive, 1080p, every member on camera.
Upload as YouTube **Unlisted** (not Private) or Google Drive "Anyone with the link · Viewer", then open the link in an incognito window before submitting.
Code walkthrough: VS Code screen share through JavaScript, HTML, CSS, PHP and `database/schema.sql`, with the deployed Codd app open alongside.

Fill in the timestamp column after recording. Speakers follow the proposal (§6.1). Graduate depth: compare alternatives, show measurements, name limits.

| # | Topic | Speaker | Course level | Source / artifact | Evidence to show live | Timestamp |
|---|---|---|---|---|---|---|
| Q1 | Puzzle invariants & algorithm behavior | Aishwarya | Graduate (CSC 6370) | `js/engine.js applyMove · includes/puzzle.php validateAndApplyMove · tests/fixtures/moves.json` | Anchor board: tile 12 rejected, tile 15 solves; 10×10 hint hits the A* cutoff and is labelled greedy | |
| Q2 | From user action to API result | Adithya | Graduate (CSC 6370) | `js/game.js act · js/service.js send · api/actions.php` | DevTools: payload and response; same actionId replayed returns the stored snapshot | |
| Q3 | State ownership & Codd MySQL | Adithya | Graduate (CSC 6370) | `database/schema.sql · includes/db.php transaction · includes/complete.php` | Codd CLI SELECT before/after a move; EXPLAIN on the ranking query | |
| Q4 | Validation, trust & failure cases | Adithya | Graduate (CSC 6370) | `includes/api.php serve/snapshot/currentRevision` | Tampered tile → 422, row unchanged; client check vs server check | |
| Q5 | Semantics, keyboard use & feedback | Nirupam | Graduate (CSC 6370) | `includes/board.php · js/game.js onkeydown · role=status regions` | Keyboard-only move, focus after slide, live status message | |
| Q6 | Responsive themes & motion | Nirupam | Graduate (CSC 6370) | `css/winter.css · css/pages.css · js/theme.js` | 390 vs 1440 px; Day/Night/High contrast; Animations toggle; the phone-overflow fix from the audit | |
| Q7 | Requirements, risk & sprint decisions | Nirupam | Graduate (CSC 6370) | `GitHub issues/PR · docs/EVIDENCE.md` | Requirement → acceptance check → commit → review | |
| Q8 | Git history & regression evidence | Nirupam | Graduate (CSC 6370) | `tests/adaptive_test.php · git log` | --inject-bug fails (0.399), default passes (0.567) | |
| Q9 | Ownership, collaboration & learning | Adithya | Graduate (CSC 6370) | `PR review comments · docs/JOURNAL.md` | A review comment that changed code; handoff between members | |
| Q10 | Boundaries & design alternatives | Aishwarya | Graduate (CSC 6370) | `includes/complete.php · api/scores.php` | Server-authoritative runs vs client-reported scores; accepted cost | |
| Q11 | Reproducibility, deployment & next steps | Nirupam | Graduate (CSC 6370) | `README setup · tests/run_all.sh · config.example.ini` | Fresh Codd setup, run_all.sh output, PUZZLE_SIMULATE_OUTAGE drill and recovery | |
| D1 | Full feature trace | Aishwarya | Graduate (CSC 6370) | `index → js/game.js → api/actions.php → MySQL → api/scores.php → leaderboard.php` | Anchor tile 15: rev 1, skill + magic rows, saved rank after reload | |
| D2 | Bug discovery & fix | Nirupam | Graduate (CSC 6370) | `includes/adaptive.php recentEfforts · js/winter3d.js window.winterScene` | Abandoned-run query (fail/pass pair) and the no-WebGL save bug, with commits | |
| D3 | Architecture trade-off | Aishwarya | Graduate (CSC 6370) | `tests/evaluate.php` | Segment vs single-slide shuffles table; rule MAE vs constant Normal | |
| D4 | Data integrity scenario | Adithya | Graduate (CSC 6370) | `tests/social_test.php · api/runs.php · magic_ledger keys` | Two moves at one revision → 200 + 409; replayed completion adds nothing | |
| D5 | Fragile area & refactor | Nirupam | Graduate (CSC 6370) | `js/game.js act()` | Ordered plan to extract a run controller; regression = same test output and anchor trace | |

Before recording: set `PUZZLE_ALLOW_FIXTURES=1` for the anchor demo. For F1, set `PUZZLE_SIMULATE_OUTAGE = "1"` in `~/winter_workshop.ini`, reload to show the practice copy, then set it back to `"0"` and show a save working again (never stop Codd services). Also play three real 4×4 runs per person for the pilot data, and remove the flag afterwards. Hide credentials (never open the ini file on screen).
