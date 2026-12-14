<?php
require 'includes/session.php';
if (!$uid) go('index.php');
page('Rankings');
?>
<link rel="stylesheet" href="css/pages.css">
<main class="page">
<header class="intro"><small>WORKSHOP RANKINGS</small><h1>Fastest restorations</h1>
<p>Ranked by fewest moves, then time, then completion time. Assisted and clean runs are ranked separately.</p></header>
<form id="filters" class="card filters" aria-label="Ranking filters">
<label>Scene<select name="mode"><option>Snowfall</option><option>Aurora</option><option>Gift Glow</option></select></label>
<label>Board<select name="size"><?php foreach ([3,4,6,8,10] as $n) echo "<option value=\"$n\"".($n===4?' selected':'').">$n × $n</option>"; ?></select></label>
<label>Difficulty<select name="tier"><option>Easy</option><option selected>Normal</option><option>Hard</option></select></label>
<label>Assistance<select name="assisted"><option value="0">Clean runs</option><option value="1">Assisted runs</option></select></label>
</form>
<section class="card">
<p id="status" role="status" aria-live="polite">Loading rankings…</p>
<div class="scroll" tabindex="0" role="region" aria-label="Rankings table"><table id="ranks"><caption class="sr">Leaderboard for the selected filters</caption>
<thead><tr><th scope="col">#</th><th scope="col">Player</th><th scope="col">Variant</th><th scope="col">Moves</th><th scope="col">Time</th><th scope="col">Date</th></tr></thead>
<tbody></tbody></table></div>
</section>
</main>
<script src="js/rankings.js"></script>
