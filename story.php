<?php
require 'includes/session.php';
require 'includes/story.php';
if (!$uid) go('index.php');
try {
    $state=storyState($uid);
} catch (PDOException $e) {
    http_response_code(503);
    page('Story');
    exit('<main class="card narrow"><h1>Story unavailable</h1><p>The workshop service did not respond. Your progress is unchanged.</p></main>');
}
page('Story');
$steps=['opener'=>'Village map','choice'=>'Choose a road','branch'=>$state['branch']?BRANCHES[$state['branch']]:'Chapter 3','ending'=>'Epilogue'];
$at=['opener'=>0,'choice'=>1,'pass'=>2,'depot'=>2,'ending'=>3][$state['chapter']];
?>
<link rel="stylesheet" href="css/pages.css">
<main class="page story" data-chapter="<?= h($state['chapter']) ?>">
<ol class="steps" aria-label="Story progress"><?php $i=0; foreach ($steps as $label): ?>
<li class="<?= $i<$at?'done':($i===$at?'now':'') ?>"<?= $i===$at?' aria-current="step"':'' ?>><?= h($label) ?></li><?php $i++; endforeach; ?></ol>
<section class="card chapter">
<small>SANTA’S WORKSHOP · STORY</small>
<h1 id="title"><?= h($state['title']) ?></h1>
<p id="text" class="lead"><?= h($state['text']) ?></p>
<div id="actions" class="inline">
<?php if ($state['playable']): ?>
<label>Difficulty<select id="tier"><option>Easy</option><option selected>Normal</option><option>Hard</option></select></label>
<button class="primary" data-act="start">Play the <?= h($state['mode']) ?> board</button>
<?php elseif ($state['chapter']==='choice'): foreach (BRANCHES as $key=>$label): ?>
<button class="primary choice" data-act="choose" data-branch="<?= $key ?>"><?= h($label) ?></button>
<?php endforeach; endif; ?>
<?php if ($state['chapter']!=='opener'): ?><button data-act="restart">Restart story</button><?php endif; ?>
</div>
<?php if ($state['chapter']==='choice'): ?>
<p class="note"><strong>Light the Pass</strong>: an Aurora board with one hint, no previews and no magic. Ending: the beacon, and the Beacon Keeper gift.<br>
<strong>Open the Gift Depot</strong>: a Gift Glow board with normal assistance. Ending: the packing station, the Depot Keeper gift and 2 bonus Snowflakes.</p>
<?php endif; ?>
<p id="status" role="status" aria-live="polite"></p>
</section>
</main>
<script src="js/story.js"></script>
