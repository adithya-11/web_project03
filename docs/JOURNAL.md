# Development Journal

Each entry: problem, alternatives, failed attempts, fix, evidence, assistance. Members add their own entries for the work they own.

## Dec 13 · Integration sprint (final features)

**Ranking eligibility and idempotent saves.** Problem: the client could retry a save after a timeout. Alternatives: client-side "already saved" flag, or keying the row by run id. Chose `leaderboard_results.run_id` as the primary key and returning the stored row on retry; the rank is recomputed from the stored row. Evidence: `api_test.php` "repeated save returns the same stored result".

**Starting a new run returned 409 in the test harness.** The harness started a second run without naming the current run's revision; `runs.php` (correctly) treats that as a stale request. Fixed the harness rather than loosening the server check.

**Skill input JSON update failed on MariaDB.** `JSON_SET(..., CAST(? AS JSON))` is MySQL-only. Replaced it by building the inputs object in PHP and writing it whole, which works on MySQL and MariaDB.

**Anchor fixture typo.** The first shared move fixture expected tile 10 to move into a blank that was diagonal to it; both the PHP and JS suites failed on the same case, which confirmed parity. Corrected the fixture to tile 11.

**Abandoned runs and adaptation (injected failure).** Reading the latest three sessions without a status filter pulled the abandoned fourth run into the estimate (0.399, still Hard here but the wrong number). Moved eligibility into one query (`recentEfforts()`), kept the buggy version in `tests/adaptive_test.php --inject-bug` as the failing half of the test pair.

**Race test passed for the wrong reason.** PHP's built-in server is single-threaded, so the "two moves at revision 0" test serialized the requests. Re-ran with `PHP_CLI_SERVER_WORKERS=4` three times: still one 200 and one 409, and exactly one `move_events` row at revision 1, because the run row is locked and `UNIQUE(run_id, revision)` backs it up.

**Duplicate-key races reported "Database unavailable".** A unique-constraint violation was mapped to 503. Now SQLSTATE 23000 returns 409.

**Page headings broke into flex rows.** `base.css` styled every `<header>`, including the intro headers inside pages. Scoped it to `body>header`.

**Board tilt made clicks miss in automated tests.** The tilt animated while the pointer moved, shifting tile positions mid-click. Reduced it to ±2.4°/±3° and kept it mouse-only; touch and keyboard are unaffected.

**Completed boards looked dim.** Finished/preview tiles are disabled buttons and inherited `opacity:.55`. Disabled tiles now keep full opacity.

**Codd driver risk.** The submission guide only promises `mysqli` and `mbstring` on Codd, but the data layer used PDO. Rather than rewrite every query, `includes/db.php` now wraps `mysqli` behind the same calls (`fetch`, `fetchAll`, `fetchColumn`, `rowCount`, transactions) and rethrows errors as `PDOException` with SQLSTATE `23000` for constraint violations. First attempt set the exception code with a bound closure, which PHP refuses for internal classes; a small subclass fixed it. Ran the whole suite with `PUZZLE_DB_DRIVER=mysqli` and again with PDO: same results.

**Hub route names.** The guide's verification steps use `api/scores_list.php` and `api/scores_save.php`. Added both as thin aliases of `api/scores.php` with tests, so either set of instructions works.

**Completion not saved without WebGL (found by the screen recording).** `window.winter3d` also names the `<canvas id="winter3d">` element, so when WebGL was unavailable `celebrate()` called a method on the canvas, threw, and `finish()` never saved the run. Renamed the module global to `window.winterScene`; verified in a browser with WebGL disabled that the run saves and ranks.

**Day palette unreadable (found in the final audit).** `--glass` was computed once at `:root` from the night panel colour, so the Day settings panel stayed dark under dark text, and pages other than the game never received the palette variables. Moved the variables to `body`, applied palette, accent and contrast on every page from saved preferences.

**Phone overflow and accessibility audit.** An axe-core scan of every page in Night, Day and High contrast at 1440 px and 390 px found: wide tables stretching the page grid on phones (fixed with `minmax(0,1fr)`), scrollable table regions keyboard users could not reach (now focusable regions), and dimmed labels in high contrast (now full strength). Re-scan: zero violations, no failed requests, no PHP warnings. Also tested a live database outage: the game switches to the labelled practice copy and Progress reports that nothing changed.

Assistance: Claude (Anthropic) drafted code, tests and this entry during the session; the team must run the suites on Codd and confirm each item before submitting.
