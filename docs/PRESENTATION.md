# Presentation plan and answer index

Video title: **Project3_SessionBreakers_CSC6370** · one team recording, 1200–1500 seconds inclusive, 1080p, every member on camera.
Upload as YouTube **Unlisted** (not Private) or Google Drive "Anyone with the link · Viewer", then open the link in an incognito window before submitting.
Code walkthrough: VS Code screen share through JavaScript, HTML, CSS, PHP and `database/schema.sql`, with the deployed Codd app open alongside.

Fill in the timestamp column after recording. Speakers follow the proposal (§6.1). Graduate depth: compare alternatives, show measurements, name limits.

| # | Topic | Speaker | Evidence to show live | Timestamp |
|---|---|---|---|---|
| Q1 | Puzzle invariants & algorithm behavior | Aishwarya | Anchor board in `tests/fixtures/moves.json`; `applyMove()` (js/engine.js) vs `validateAndApplyMove()` (includes/puzzle.php); `node tests/engine.test.mjs` + `php tests/engine_test.php`; A* cutoff → labelled greedy hint on 10×10 | |
| Q2 | From user action to API result | Adithya | Network tab: click tile → `POST api/actions.php` body/response; repeat the same `actionId` → stored snapshot; `api_test.php` stale-revision 409 | |
| Q3 | State ownership & Codd MySQL | Adithya | `SELECT … FROM game_sessions WHERE id=…` in the Codd CLI before/after a move; transaction in `includes/db.php transaction()`; `EXPLAIN` on the ranking query (index on mode,size,difficulty,assisted,moves,…) | |
| Q4 | Validation, trust & failure cases | Adithya | Edit a request in DevTools (bad tile, other user's run, no CSRF) → 422/403/403, row unchanged; client score fields ignored by `api/scores.php` | |
| Q5 | Semantics, keyboard use & feedback | Nirupam | Keyboard-only play with arrows, visible focus after a slide, `role=status` messages, labelled tiles; screen-reader announcement of completion | |
| Q6 | Responsive themes & motion | Nirupam | 390 px and 1440 px for all 5 sizes; Animations toggle stops 3D/tilt/cascade; reduced-motion; high contrast hides decoration | |
| Q7 | Requirements, risk & sprint decisions | Nirupam | GitHub Project board, issue → acceptance check → PR; why collaboration uses polling (risk §6.1) | |
| Q8 | Git history & regression evidence | Nirupam | The 5 feature commits; `--inject-bug` failing run vs passing run of `tests/adaptive_test.php` | |
| Q9 | Ownership, collaboration & learning | Adithya | Who owned which commit/PR; one review comment that changed code (e.g. 23000 → 409 mapping) | |
| Q10 | Boundaries & design alternatives | Aishwarya | Server-authoritative runs vs client-trusted scores; completion transaction boundary in `includes/complete.php` | |
| Q11 | Reproducibility, deployment & next steps | Nirupam | README setup on a fresh Codd folder, `bash tests/run_all.sh` output at the submitted commit, known limitations | |
| D1 | Full feature trace | Aishwarya | Anchor: tile 12 rejected, tile 15 → `actions.php` revision 1 → `skill_history`, `magic_ledger` rows → `POST scores.php` → `GET scores.php` after reload → rankings page | |
| D2 | Bug discovery & fix | Nirupam | Abandoned-run regression: `php tests/adaptive_test.php --inject-bug` (FAIL, 0.399) vs default (PASS, 0.567 → Hard); `recentEfforts()` WHERE clause; journal entry | |
| D3 | Architecture trade-off | Aishwarya | `php tests/evaluate.php`: segment vs single-slide shuffle table; Three-Run estimate MAE vs constant Normal on the team's pilot runs | |
| D4 | Data integrity scenario | Adithya | Shared board: two moves at revision 0 → one 200, one 409 + snapshot, one `move_events` row at revision 1 (`tests/social_test.php`); replayed completion adds no Snowflake | |
| D5 | Fragile area & refactor | Nirupam | `js/game.js act()` mixes network, fallback and rendering. Plan: extract a run-controller module, keep `tests/` green each step, roll back by reverting one commit; success = same test output + no behavior change on the anchor trace | |

Before recording: set `PUZZLE_ALLOW_FIXTURES=1` for the anchor demo, play three real 4×4 runs per person for the pilot data, and remove the flag afterwards. Hide credentials (never open the ini file on screen).
