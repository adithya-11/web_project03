<?php
require 'includes/session.php';
page('Team');
$team=[
    ['Aishwarya Nuni','Product Owner · Project Leader','Puzzle engine and solvable generation, adaptive difficulty and the Three-Run Effort Estimate, hints, predictive evaluation, repository and README.'],
    ['Adithya Godavarthi','Scrum Master','PHP/MySQL, authentication and sessions, transactions, rankings, friendships, gift sharing and collaborative boards.'],
    ['Nirupamarayudu Chitturi','Developer · QA Lead','Scene artwork, audio, branching story interface, themes and accessibility, 3D backdrop, regression testing.'],
];
?>
<link rel="stylesheet" href="css/pages.css">
<main class="page">
<header class="intro"><small>SESSION BREAKERS · CSC 6370 · SECTION 1</small><h1>The team</h1>
<p>Santa’s Workshop, graduate track. Each member owns the areas below and explains that source in the recorded presentation.</p></header>
<section class="grid2">
<?php foreach ($team as [$name,$role,$work]): ?>
<article class="card reveal in"><small><?= h($role) ?></small><h2><?= h($name) ?></h2><p><?= h($work) ?></p></article>
<?php endforeach; ?>
</section>
<section class="card">
<h2>Credits</h2>
<ul>
<li>Scene artwork (Snowfall, Aurora, Gift Glow) is drawn in code by the team in <code>js/theme.js</code>; the 3D backdrop is the team’s own scene in <code>js/winter3d.js</code>.</li>
<li><a href="https://threejs.org/">three.js</a> r187, MIT licence, bundled unmodified (tree-shaken) in <code>assets/vendor/three.min.js</code>.</li>
<li>Music and sound effects are synthesized live with the Web Audio API; no recorded audio is used.</li>
<li>AI assistance is disclosed in the README and the Development Journal.</li>
</ul>
</section>
</main>
