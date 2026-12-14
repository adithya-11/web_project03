<?php
require 'includes/session.php';
require 'includes/adaptive.php';
require 'includes/gifts.php';
if (!$uid) go('index.php');
$modes=['Snowfall','Aurora','Gift Glow'];
$f=[
    'mode'=>in_array($_GET['mode']??'',$modes,true)?$_GET['mode']:'all',
    'size'=>in_array((int)($_GET['size']??0),[3,4,6,8,10],true)?(int)$_GET['size']:'all',
    'tier'=>in_array($_GET['tier']??'',TIER_ORDER,true)?$_GET['tier']:'all',
    'assisted'=>in_array($_GET['assisted']??'',['0','1'],true)?$_GET['assisted']:'all',
];
// Every figure below is computed from stored rows for this player, with the filters applied in SQL.
$where='g.user_id=? AND g.kind<>\'collab\'';
$args=[$uid];
foreach (['mode'=>'p.mode','size'=>'p.size','tier'=>'p.difficulty'] as $k=>$col) if ($f[$k]!=='all') { $where.=" AND $col=?"; $args[]=$f[$k]; }
$assistSql=$f['assisted']==='all'?'':' AND (g.hints+g.previews+g.spent>0)='.(int)$f['assisted'];
try {
    $status=['completed'=>0,'abandoned'=>0,'active'=>0];
    foreach (query("SELECT g.status,COUNT(*) n FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id WHERE $where".($f['assisted']==='all'?'':" AND (g.status<>'completed' OR 1$assistSql)")." GROUP BY g.status",...$args) as $r) $status[$r['status']]=(int)$r['n'];
    $avg=row("SELECT COUNT(*) n,AVG(g.moves) moves,AVG(TIMESTAMPDIFF(MICROSECOND,g.started_at,g.ended_at))/1e6 secs,
        SUM(g.hints+g.previews+g.spent>0) assisted,SUM(g.hints) hints,SUM(g.previews) previews,SUM(g.spent) spent
        FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id WHERE $where AND g.status='completed'$assistSql",...$args);
    $skill=query("SELECT h.*,p.mode FROM skill_history h JOIN game_sessions g ON g.id=h.run_id JOIN puzzles p ON p.id=g.puzzle_id
        WHERE $where$assistSql ORDER BY h.created_at,h.run_id",...$args)->fetchAll();
    $changes=count(array_filter($skill,fn($r)=>$r['recommendation']!==$r['difficulty']));
    // Prediction check on this player's own chronology: predict each completion from the three before it (same size).
    $bySize=[];$errRule=[];$errBase=[];
    foreach ($skill as $r) $bySize[$r['size']][]=(float)$r['effort'];
    foreach ($bySize as $list) for ($i=3;$i<count($list);$i++) {
        $errRule[]=abs(weighted([$list[$i-1],$list[$i-2],$list[$i-3]])-$list[$i]);
        $errBase[]=abs(1.0-$list[$i]);
    }
    $gifts=inventory($uid);
    $balance=(int)query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn();
    $nextSize=$f['size']==='all'?4:$f['size'];
    $next=recommend($uid,$nextSize);
    $popularity=query("SELECT p.mode,COUNT(*) started,SUM(g.status='completed') completed FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id
        WHERE g.created_at>=NOW()-INTERVAL 30 DAY GROUP BY p.mode ORDER BY started DESC")->fetchAll();
    $api=[];
    foreach (query("SELECT payload FROM analytics_events WHERE event_type='api' AND created_at>=NOW()-INTERVAL 7 DAY ORDER BY id DESC LIMIT 5000") as $r) {
        $p=json_decode($r['payload'],true);
        $api[$p['route']][]=(float)$p['ms'];
    }
    $hints=[];
    foreach (query("SELECT payload FROM analytics_events WHERE event_type='hint' AND created_at>=NOW()-INTERVAL 30 DAY ORDER BY id DESC LIMIT 5000") as $r) {
        $p=json_decode($r['payload'],true);
        $hints[$p['label']][]=$p;
    }
} catch (PDOException $e) {
    http_response_code(503);
    page('Progress');
    exit('<main class="card narrow"><h1>Progress unavailable</h1><p>The workshop database did not respond. Nothing was changed. Try again shortly.</p></main>');
}
function pct(array $v,float $q) { sort($v); return $v[(int)floor(($q)*(count($v)-1))]; }
function fmt($secs) { return $secs===null?'—':floor($secs/60).':'.str_pad((string)floor(fmod($secs,60)),2,'0',STR_PAD_LEFT); }
function mae(array $e) { return $e?number_format(array_sum($e)/count($e),3):'—'; }
$scope=($f['mode']==='all'?'all scenes':$f['mode']).' · '.($f['size']==='all'?'all sizes':$f['size'].'×'.$f['size']).' · '.($f['tier']==='all'?'all difficulties':$f['tier']).' · '.(['all'=>'clean and assisted','0'=>'clean only','1'=>'assisted only'][$f['assisted']]);
page('Progress');
?>
<link rel="stylesheet" href="css/pages.css">
<main class="page">
<header class="intro"><small>PLAYER ANALYTICS</small><h1>Workshop progress</h1>
<p>Computed from your stored runs. Collaborative boards are excluded. Current filter: <strong class="pill"><?= h($scope) ?></strong></p></header>
<form class="card filters" method="get" aria-label="Progress filters">
<label>Scene<select name="mode"><option value="all">All scenes</option><?php foreach ($modes as $m) echo '<option'.($f['mode']===$m?' selected':'').'>'.h($m).'</option>'; ?></select></label>
<label>Board<select name="size"><option value="all">All sizes</option><?php foreach ([3,4,6,8,10] as $n) echo "<option value=\"$n\"".($f['size']===$n?' selected':'').">$n × $n</option>"; ?></select></label>
<label>Difficulty<select name="tier"><option value="all">All</option><?php foreach (TIER_ORDER as $t) echo '<option'.($f['tier']===$t?' selected':'').">$t</option>"; ?></select></label>
<label>Assistance<select name="assisted"><?php foreach (['all'=>'Clean and assisted','0'=>'Clean only','1'=>'Assisted only'] as $v=>$l) echo "<option value=\"$v\"".((string)$f['assisted']===(string)$v?' selected':'').">$l</option>"; ?></select></label>
<button class="primary">Apply</button>
</form>

<section class="metrics" aria-label="Session summary">
<div class="card metric"><span>Completed sessions</span><b><?= $status['completed'] ?></b><span>runs</span></div>
<div class="card metric"><span>Abandoned sessions</span><b><?= $status['abandoned'] ?></b><span>runs · no skill input</span></div>
<div class="card metric"><span>Average moves</span><b><?= $avg['n']?number_format($avg['moves'],1):'—' ?></b><span>moves per completion · n=<?= (int)$avg['n'] ?></span></div>
<div class="card metric"><span>Average solve time</span><b><?= $avg['n']?fmt((float)$avg['secs']):'—' ?></b><span>min:sec · n=<?= (int)$avg['n'] ?></span></div>
<div class="card metric"><span>Assisted completions</span><b><?= (int)$avg['assisted'] ?></b><span><?= (int)$avg['hints'] ?> hints · <?= (int)$avg['previews'] ?> previews · <?= (int)$avg['spent'] ?> ❄ spent</span></div>
<div class="card metric"><span>Difficulty changes</span><b><?= $changes ?></b><span>of <?= count($skill) ?> recommendations</span></div>
</section>

<section class="card" aria-labelledby="next-h">
<h2 id="next-h">Next Adaptive pick · <?= $nextSize ?>×<?= $nextSize ?></h2>
<p><strong><?= h($next['tier']) ?></strong><?= $next['estimate']!==null?' · estimate '.number_format($next['estimate'],3):'' ?> · sample <?= $next['sample'] ?> of 3</p>
<p class="note"><?= h($next['reason']) ?> Rule: Three-Run Effort Estimate, pars <?= PAR_VERSION ?>. E = 0.5×time/par + 0.5×moves/par + 0.25×assists.</p>
</section>

<section class="card" aria-labelledby="gift-h">
<h2 id="gift-h">Gift inventory <span class="pill"><?= count($gifts) ?> of <?= count(GIFTS) ?></span> <span class="pill">❄ <?= $balance ?> Snowflakes</span></h2>
<div class="gifts">
<?php $owned=array_column($gifts,null,'badge'); foreach (GIFTS as $badge=>[$icon,$name,$text]): $g=$owned[$badge]??null; ?>
<div class="gift<?= $g?'':' locked' ?>"><span class="icon" aria-hidden="true"><?= $icon ?></span><h3><?= h($name) ?></h3><p class="note"><?= h($text) ?></p>
<p class="note"><?= $g?'Earned '.h(substr($g['earnedAt'],0,10)).($g['run']?' · run '.$g['run']:'').' · '.($g['private']?'private':'shareable'):'Not earned yet' ?></p></div>
<?php endforeach; ?>
</div>
</section>

<section class="card" aria-labelledby="trend-h">
<h2 id="trend-h">Skill trend</h2>
<?php if (count($skill)<2): ?>
<p>Finish at least two runs<?= $f==['mode'=>'all','size'=>'all','tier'=>'all','assisted'=>'all']?'':' in this filter' ?> to see a trend. Recorded completions: <?= count($skill) ?>.</p>
<?php else:
    $pts=array_slice($skill,-20);
    $max=max(1.6,max(array_map(fn($r)=>(float)$r['effort'],$pts)));
    $w=640;$hgt=170;$step=$w/max(1,count($pts)-1);
    $y=fn($v)=>round($hgt-($v/$max)*$hgt+6,1);
    $line=implode(' ',array_map(fn($i,$r)=>round($i*$step,1).','.$y((float)$r['effort']),array_keys($pts),$pts));
?>
<svg viewBox="-8 0 <?= $w+16 ?> <?= $hgt+14 ?>" role="img" aria-label="Effort for your last <?= count($pts) ?> completions, lower is stronger" style="width:100%;max-height:220px">
<rect x="0" y="<?= $y(UPPER) ?>" width="<?= $w ?>" height="<?= $y(LOWER)-$y(UPPER) ?>" fill="currentColor" opacity=".07"/>
<line x1="0" x2="<?= $w ?>" y1="<?= $y(1) ?>" y2="<?= $y(1) ?>" stroke="currentColor" stroke-dasharray="4 5" opacity=".45"/>
<polyline points="<?= $line ?>" fill="none" stroke="var(--accent)" stroke-width="3" stroke-linejoin="round"/>
<?php foreach ($pts as $i=>$r): ?><circle cx="<?= round($i*$step,1) ?>" cy="<?= $y((float)$r['effort']) ?>" r="4.5" fill="var(--accent)"><title><?= h($r['created_at'].' · '.$r['size'].'×'.$r['size'].' '.$r['difficulty'].' · effort '.number_format($r['effort'],2)) ?></title></circle><?php endforeach; ?>
</svg>
<p class="note">Effort per completion, oldest to newest (n=<?= count($pts) ?>). Dashed line = par (1.00); shaded band = keep-tier range <?= LOWER ?>–<?= UPPER ?>. Lower is stronger.</p>
<?php endif; ?>
<div class="scroll" tabindex="0" role="region" aria-label="Recorded completions table"><table><caption class="sr">Recorded completions and the recommendation each produced</caption>
<thead><tr><th scope="col">When</th><th scope="col">Run</th><th scope="col">Played</th><th scope="col">Effort</th><th scope="col">Estimate</th><th scope="col">Next</th><th scope="col">Reason</th></tr></thead><tbody>
<?php foreach (array_reverse(array_slice($skill,-12)) as $r): ?>
<tr><td><?= h(substr($r['created_at'],0,16)) ?></td><td><?= (int)$r['run_id'] ?></td><td><?= h($r['mode'].' '.$r['size'].'×'.$r['size'].' '.$r['difficulty']) ?></td><td><?= number_format($r['effort'],3) ?></td><td><?= $r['estimate']===null?'—':number_format($r['estimate'],3) ?></td><td><?= h($r['recommendation']) ?></td><td class="note"><?= h($r['reason']) ?></td></tr>
<?php endforeach; if (!$skill) echo '<tr><td colspan="7">No completed runs recorded yet.</td></tr>'; ?>
</tbody></table></div>
</section>

<div class="grid2">
<section class="card" aria-labelledby="pred-h" tabindex="0">
<h2 id="pred-h">Prediction check</h2>
<p>Each of your completions after the third in a size is predicted from the three before it, then compared with what happened.</p>
<table><thead><tr><th scope="col">Predictor</th><th scope="col">Mean abs. error</th></tr></thead><tbody>
<tr><td>Three-Run Effort Estimate</td><td><?= mae($errRule) ?></td></tr>
<tr><td>Constant Normal (E = 1.00)</td><td><?= mae($errBase) ?></td></tr></tbody></table>
<p class="note">Held-out predictions: n=<?= count($errRule) ?>. Small samples and assisted runs limit what this shows.</p>
</section>
<section class="card" aria-labelledby="pop-h" tabindex="0">
<h2 id="pop-h">Scene popularity</h2>
<table><thead><tr><th scope="col">Scene</th><th scope="col">Started</th><th scope="col">Completed</th></tr></thead><tbody>
<?php foreach ($popularity as $p): ?><tr><td><?= h($p['mode']) ?></td><td><?= (int)$p['started'] ?></td><td><?= (int)$p['completed'] ?></td></tr><?php endforeach; if (!$popularity) echo '<tr><td colspan="3">No runs in the last 30 days.</td></tr>'; ?>
</tbody></table>
<p class="note">All players, runs started in the last 30 days (includes collaborative boards).</p>
</section>
<section class="card" aria-labelledby="sys-h" tabindex="0">
<h2 id="sys-h">System performance</h2>
<table><thead><tr><th scope="col">Endpoint</th><th scope="col">Requests</th><th scope="col">Median ms</th><th scope="col">p95 ms</th></tr></thead><tbody>
<?php ksort($api); foreach ($api as $route=>$v): ?><tr><td><?= h($route) ?></td><td><?= count($v) ?></td><td><?= number_format(pct($v,.5),1) ?></td><td><?= number_format(pct($v,.95),1) ?></td></tr><?php endforeach; if (!$api) echo '<tr><td colspan="4">No requests recorded yet.</td></tr>'; ?>
</tbody></table>
<p class="note">Server time inside PHP, last 7 days, all players (latest 5,000 requests).</p>
</section>
<section class="card" aria-labelledby="hint-h" tabindex="0">
<h2 id="hint-h">Hint search outcomes</h2>
<table><thead><tr><th scope="col">Outcome</th><th scope="col">Count</th><th scope="col">Median ms</th></tr></thead><tbody>
<?php foreach ($hints as $label=>$v): ?><tr><td><?= h($label) ?></td><td><?= count($v) ?></td><td><?= number_format(pct(array_column($v,'ms'),.5),0) ?></td></tr><?php endforeach; if (!$hints) echo '<tr><td colspan="3">No hints requested yet.</td></tr>'; ?>
</tbody></table>
<p class="note">Bounded A* in a Web Worker; on its limit the game labels a greedy Manhattan suggestion. All players, last 30 days.</p>
</section>
</div>
</main>
