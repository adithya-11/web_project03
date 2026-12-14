<link rel="stylesheet" href="css/game.css">
<main id="game">
<section>
<small id="kind">WINTER WORKSHOP &nbsp; / &nbsp; PRACTICE</small>
<h1 id="title">Snowfall</h1>
<div class="strip"><span id="clock">0:00</span><span id="moves">0 moves</span><span id="progress"></span></div>
<div id="board" role="group" aria-label="Puzzle. Select an adjacent tile or use arrows to slide toward the blank."></div>
<p id="message" role="status"></p>
</section>
<aside class="card">
<small>PUZZLE SETTINGS</small>
<label>Scene<select id="mode"><option>Snowfall</option><option>Aurora</option><option>Gift Glow</option></select></label>
<div class="row"><label>Board<select id="size"><?php foreach ([3,4,6,8,10] as $n) echo '<option value="'.$n.'" '.($n===4?'selected':'').'>'.$n.' × '.$n.'</option>'; ?></select></label>
<label>Difficulty<select id="tier"><option>Easy</option><option selected>Normal</option><option>Hard</option><option value="Adaptive">Adaptive (from your history)</option></select></label></div>
<div class="row"><button class="primary" id="shuffle">Shuffle</button><button id="reset">Reset</button></div>
<?php foreach (['assist','theme'] as $part) if (is_file(__DIR__."/$part.php")) require __DIR__."/$part.php"; ?>
<p id="reason" class="reason" aria-live="polite"></p>
<p id="connection" role="status"></p><div id="results" class="results" aria-live="polite"></div>
</aside></main>
<?php foreach (['engine','theme','service','assist','game'] as $script) if (is_file("js/$script.js")) echo "<script src=\"js/$script.js\"></script>"; ?>
