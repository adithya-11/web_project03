<?php
require 'includes/session.php';
require 'includes/gifts.php';
if (!$uid) go('index.php');
try {
    $friends=query("SELECT u.id,p.display_name name,u.username FROM friendships f
        JOIN users u ON u.id=IF(f.sender=?,f.recipient,f.sender) JOIN profiles p ON p.user_id=u.id
        WHERE f.status='accepted' AND (f.sender=? OR f.recipient=?) ORDER BY p.display_name",$uid,$uid,$uid)->fetchAll();
    $incoming=query("SELECT u.id,p.display_name name,u.username FROM friendships f JOIN users u ON u.id=f.sender JOIN profiles p ON p.user_id=u.id
        WHERE f.recipient=? AND f.status='pending' ORDER BY f.created_at",$uid)->fetchAll();
    $outgoing=query("SELECT u.username FROM friendships f JOIN users u ON u.id=f.recipient WHERE f.sender=? AND f.status='pending'",$uid)->fetchAll();
    $mine=inventory($uid);
    // Friend gifts are visible when shareable or shared with me; private ones only count as "hidden".
    $theirs=[];
    foreach (query("SELECT g.user_id,g.badge,g.private_gift,EXISTS(SELECT 1 FROM gift_shares s WHERE s.gift_id=g.id AND s.recipient=?) shared
        FROM gifts g WHERE g.user_id IN (SELECT IF(sender=?,recipient,sender) FROM friendships WHERE status='accepted' AND (sender=? OR recipient=?))",$uid,$uid,$uid,$uid) as $r)
        $theirs[$r['user_id']][$r['badge']]=$r['shared']?'shared with you':($r['private_gift']?'hidden':'earned');
    $sharedWithMe=query("SELECT g.badge,p.display_name name,s.shared_at FROM gift_shares s JOIN gifts g ON g.id=s.gift_id JOIN profiles p ON p.user_id=g.user_id
        WHERE s.recipient=? ORDER BY s.shared_at DESC",$uid)->fetchAll();
    $myRuns=query("SELECT g.id,p.mode,p.size,p.difficulty,g.moves FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id
        WHERE g.user_id=? AND g.status='completed' AND g.kind<>'collab' ORDER BY g.ended_at DESC LIMIT 10",$uid)->fetchAll();
    $challengesIn=query("SELECT c.id,c.status,c.run_id,pr.display_name name,p.mode,p.size,p.difficulty,s.moves src_moves,
            TIMESTAMPDIFF(MICROSECOND,s.started_at,s.ended_at) DIV 1000 src_ms,r.moves my_moves,r.status my_status,
            TIMESTAMPDIFF(MICROSECOND,r.started_at,r.ended_at) DIV 1000 my_ms
        FROM challenges c JOIN puzzles p ON p.id=c.puzzle_id JOIN profiles pr ON pr.user_id=c.sender
        JOIN game_sessions s ON s.id=c.source_run LEFT JOIN game_sessions r ON r.id=c.run_id
        WHERE c.recipient=? ORDER BY c.created_at DESC LIMIT 20",$uid)->fetchAll();
    $challengesOut=query("SELECT c.status,pr.display_name name,p.mode,p.size,p.difficulty,s.moves src_moves,r.moves their_moves,r.status their_status
        FROM challenges c JOIN puzzles p ON p.id=c.puzzle_id JOIN profiles pr ON pr.user_id=c.recipient
        JOIN game_sessions s ON s.id=c.source_run LEFT JOIN game_sessions r ON r.id=c.run_id
        WHERE c.sender=? ORDER BY c.created_at DESC LIMIT 20",$uid)->fetchAll();
    $shared=query("SELECT g.id,g.status,g.moves,g.revision,p.mode,p.size,
            (SELECT GROUP_CONCAT(pp.display_name ORDER BY pp.display_name SEPARATOR ', ') FROM collaboration_members mm JOIN profiles pp USING(user_id) WHERE mm.run_id=g.id AND mm.user_id<>?) partners
        FROM collaboration_members m JOIN game_sessions g ON g.id=m.run_id JOIN puzzles p ON p.id=g.puzzle_id
        WHERE m.user_id=? ORDER BY g.status='active' DESC,g.id DESC LIMIT 10",$uid,$uid)->fetchAll();
} catch (PDOException $e) {
    http_response_code(503);
    page('Friends');
    exit('<main class="card narrow"><h1>Friends unavailable</h1><p>The workshop database did not respond. Nothing changed.</p></main>');
}
$ms=fn($v)=>$v===null?'—':floor($v/60000).':'.str_pad((string)floor($v/1000)%60,2,'0',STR_PAD_LEFT);
page('Friends');
?>
<link rel="stylesheet" href="css/pages.css">
<main class="page" id="social">
<header class="intro"><small>FRIENDS & SHARED BOARDS</small><h1>Workshop crew</h1>
<p>Add friends, compare and share gifts, send a board you finished as a challenge, or solve one board together from two devices.</p>
<p id="status" role="status" aria-live="polite"></p></header>

<div class="grid2">
<section class="card" aria-labelledby="add-h">
<h2 id="add-h">Add a friend</h2>
<div class="inline"><label>Username<input id="friend-name" autocomplete="off" maxlength="32"></label>
<button class="primary" data-act="request">Send request</button></div>
<?php if ($incoming): ?><h3>Requests for you</h3><ul class="plain">
<?php foreach ($incoming as $r): ?><li><span><?= h($r['name']) ?> <span class="note">@<?= h($r['username']) ?></span></span>
<span><button class="primary" data-act="respond" data-user="<?= (int)$r['id'] ?>" data-accept="1">Accept</button> <button data-act="respond" data-user="<?= (int)$r['id'] ?>" data-accept="0">Decline</button></span></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($outgoing): ?><p class="note">Waiting on: <?php foreach ($outgoing as $o) echo '<span class="pill">@'.h($o['username']).'</span>'; ?></p><?php endif; ?>
</section>

<section class="card" aria-labelledby="shared-h">
<h2 id="shared-h">Shared boards</h2>
<?php if (!$shared): ?><p class="note">None yet. Start one from a friend’s card.</p><?php else: ?><ul class="plain">
<?php foreach ($shared as $r): ?><li><span><?= h($r['mode'].' '.$r['size'].'×'.$r['size']) ?> with <?= h($r['partners']??'') ?> · <?= h($r['status']) ?> · <?= (int)$r['moves'] ?> moves</span>
<?php if ($r['status']==='active'): ?><button class="primary" data-act="join" data-run="<?= (int)$r['id'] ?>">Open board</button><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
</div>

<section class="card" aria-labelledby="friends-h">
<h2 id="friends-h">Friends <span class="pill"><?= count($friends) ?></span></h2>
<?php if (!$friends) echo '<p class="note">No friends yet. Send a request by username above.</p>'; ?>
<?php foreach ($friends as $f): ?>
<article class="friend" aria-labelledby="fr-<?= (int)$f['id'] ?>">
<h3 id="fr-<?= (int)$f['id'] ?>"><?= h($f['name']) ?> <span class="note">@<?= h($f['username']) ?></span></h3>
<div class="grid2">
<div>
<h4>Gift comparison</h4>
<table><thead><tr><th scope="col">Gift</th><th scope="col">You</th><th scope="col"><?= h($f['name']) ?></th></tr></thead><tbody>
<?php $have=array_column($mine,null,'badge'); foreach (GIFTS as $badge=>[$icon,$name]): ?>
<tr><td><?= $icon.' '.h($name) ?></td><td><?= isset($have[$badge])?'✓':'–' ?></td><td><?= h($theirs[$f['id']][$badge]??'–') ?></td></tr>
<?php endforeach; ?></tbody></table>
</div>
<div>
<h4>Solve together</h4>
<div class="inline">
<label>Scene<select data-field="mode"><option>Snowfall</option><option>Aurora</option><option>Gift Glow</option></select></label>
<label>Board<select data-field="size"><?php foreach ([3,4,6,8,10] as $n) echo "<option value=\"$n\"".($n===4?' selected':'').">$n × $n</option>"; ?></select></label>
<label>Difficulty<select data-field="tier"><option>Easy</option><option selected>Normal</option><option>Hard</option></select></label>
</div>
<button class="primary" data-act="collab" data-friend="<?= (int)$f['id'] ?>">Start shared board</button>
<h4>Send a challenge</h4>
<?php if ($myRuns): ?><div class="inline"><label>Board you finished<select data-field="run"><?php foreach ($myRuns as $r) echo '<option value="'.(int)$r['id'].'">'.h($r['mode'].' '.$r['size'].'×'.$r['size'].' '.$r['difficulty'].' · '.$r['moves'].' moves · run '.$r['id']).'</option>'; ?></select></label>
<button data-act="challenge" data-friend="<?= (int)$f['id'] ?>">Challenge</button></div>
<?php else: ?><p class="note">Finish a board first, then challenge <?= h($f['name']) ?> to beat it.</p><?php endif; ?>
</div>
</div>
</article>
<?php endforeach; ?>
</section>

<div class="grid2">
<section class="card" aria-labelledby="ch-h">
<h2 id="ch-h">Challenges</h2>
<?php if (!$challengesIn && !$challengesOut) echo '<p class="note">No challenges yet.</p>'; ?>
<ul class="plain">
<?php foreach ($challengesIn as $c): ?><li><span>From <?= h($c['name']) ?>: <?= h($c['mode'].' '.$c['size'].'×'.$c['size'].' '.$c['difficulty']) ?> · their <?= (int)$c['src_moves'] ?> moves / <?= $ms($c['src_ms']) ?>
<?php if ($c['my_status']==='completed'): ?> · you <?= (int)$c['my_moves'] ?> / <?= $ms($c['my_ms']) ?> <strong><?= $c['my_moves']<$c['src_moves']?'You won':($c['my_moves']==$c['src_moves']?'Tied on moves':'They lead') ?></strong><?php elseif ($c['status']==='accepted'): ?> · <?= h($c['my_status']??'') ?><?php endif; ?></span>
<?php if ($c['status']==='pending'): ?><button class="primary" data-act="accept_challenge" data-challenge="<?= (int)$c['id'] ?>">Play it</button><?php endif; ?></li><?php endforeach; ?>
<?php foreach ($challengesOut as $c): ?><li><span>To <?= h($c['name']) ?>: <?= h($c['mode'].' '.$c['size'].'×'.$c['size'].' '.$c['difficulty']) ?> · you <?= (int)$c['src_moves'] ?> moves · <?= $c['their_status']==='completed'?'they '.(int)$c['their_moves'].' moves':h($c['status']) ?></span></li><?php endforeach; ?>
</ul>
</section>

<section class="card" aria-labelledby="gifts-h">
<h2 id="gifts-h">Your gifts</h2>
<?php if (!$mine) echo '<p class="note">Finish a board to earn your first gift.</p>'; ?>
<ul class="plain">
<?php foreach ($mine as $g): ?><li><span><?= $g['icon'].' '.h($g['name']) ?> <span class="pill"><?= $g['private']?'private':'shareable' ?></span></span>
<span><button data-act="visibility" data-gift="<?= $g['id'] ?>" data-private="<?= $g['private']?0:1 ?>"><?= $g['private']?'Make shareable':'Make private' ?></button>
<?php if ($friends && !$g['private']): ?><select data-field="to" aria-label="Friend to share <?= h($g['name']) ?> with"><?php foreach ($friends as $f) echo '<option value="'.(int)$f['id'].'">'.h($f['name']).'</option>'; ?></select>
<button class="primary" data-act="share" data-gift="<?= $g['id'] ?>">Share</button><?php endif; ?></span></li><?php endforeach; ?>
</ul>
<?php if ($sharedWithMe): ?><h3>Shared with you</h3><ul class="plain"><?php foreach ($sharedWithMe as $s) { [$icon,$name]=GIFTS[$s['badge']]; echo '<li>'.$icon.' '.h($name).' <span class="note">from '.h($s['name']).' · '.h(substr($s['shared_at'],0,10)).'</span></li>'; } ?></ul><?php endif; ?>
</section>
</div>
</main>
<script src="js/social.js"></script>
