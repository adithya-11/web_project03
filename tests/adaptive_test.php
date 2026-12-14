<?php
// Architecture anchor + injected failure (proposal §3.7).
//   php tests/adaptive_test.php               → corrected eligibility query, expected to PASS
//   php tests/adaptive_test.php --inject-bug  → same assertions against an "all sessions" query, expected to FAIL
// Needs a running deployment (BASE) and the PUZZLE_DB_* variables. The replay check also needs PUZZLE_ALLOW_FIXTURES=1 on the server.
require __DIR__.'/lib.php';
require __DIR__.'/../includes/adaptive.php';
$bug=in_array('--inject-bug',$argv,true);

// The regression we guard against: reading adaptation input from every session for the size.
function buggyRecentEfforts(int $uid,int $size): array {
    $rows=query("SELECT g.id run_id,p.difficulty,g.moves,g.hints+g.previews assists,
            COALESCE(TIMESTAMPDIFF(MICROSECOND,g.started_at,g.ended_at),0)/1e6 secs
        FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id
        WHERE g.user_id=? AND p.size=? ORDER BY g.created_at DESC,g.id DESC LIMIT 3",$uid,$size)->fetchAll();
    return array_map(fn($r)=>['run_id'=>$r['run_id'],'difficulty'=>$r['difficulty'],
        'effort'=>effort((float)$r['secs'],(int)$r['moves'],(int)$r['assists'],$size,$r['difficulty'])],$rows);
}
function estimateFor(int $uid,bool $bug): array {
    $rows=$bug?buggyRecentEfforts($uid,4):recentEfforts($uid,4);
    if (count($rows)<3) return ['Normal',null];
    $e=weighted(array_map(fn($r)=>(float)$r['effort'],$rows));
    return [decide($rows[0]['difficulty'],$e)[0],round($e,3)];
}

$tag=substr(bin2hex(random_bytes(3)),0,6);
$a=new Client("anchor_$tag");
check('register fixture player',$a->register());
$uid=(int)query('SELECT id FROM users WHERE username=?',"anchor_$tag")->fetchColumn();

// 1. Three completed 4×4 Normal runs with effort 0.70, 0.60, 0.50 (pars v1: 50 moves, 60 s, no assists).
foreach ([[42,35],[36,30],[30,25]] as [$secs,$moves]) {
    query("INSERT INTO puzzles(size,mode,difficulty,seed,initial_board,solution,distance) VALUES(4,'Snowfall','Normal',0,'[]','[]',0)");
    $pid=(int)db()->lastInsertId();
    query("INSERT INTO game_sessions(user_id,puzzle_id,board,revision,moves,status,started_at,ended_at)
        VALUES(?,?,'[]',?,?,'completed',NOW(3)-INTERVAL ? SECOND,NOW(3))",$uid,$pid,$moves,$moves,$secs);
    $rid=(int)db()->lastInsertId();
    recordSkill($uid,['id'=>$rid,'size'=>4,'tier'=>'Normal','moves'=>$moves,'ms'=>$secs*1000,'hints'=>0,'previews'=>0]);
}
$efforts=array_map(fn($r)=>round((float)$r['effort'],2),array_reverse(recentEfforts($uid,4)));
check('stored efforts are 0.70, 0.60, 0.50 oldest→newest',$efforts===[0.7,0.6,0.5],json_encode($efforts));

// 2. Predict before acting: 0.567 → Hard.
[$tier,$estimate]=estimateFor($uid,$bug);
check('prediction before the fourth run: estimate 0.567, next tier Hard',$tier==='Hard'&&$estimate===0.567,"$tier $estimate");

// 3. Start an Adaptive run through the API; the server must pick Hard and explain it.
[$code,$r]=$a->api('runs',['type'=>'start','size'=>4,'mode'=>'Aurora','tier'=>'Adaptive']);
$run=$r['data']??[];
check('Adaptive request starts a Hard run with a traceable reason',$code===200&&$run['tier']==='Hard'&&$run['adaptive']&&str_contains($run['reason'],'0.567'),json_encode($r));

// 4. Several moves and an assist, then abandon (starting another run abandons the active one).
$s=$run;
for ($i=0;$i<3;$i++) {
    $z=array_search(0,$s['board'],true);
    $tile=$s['board'][$z%4?$z-1:$z+1];
    [,$r]=$a->api('actions',['type'=>'slide','runId'=>$s['id'],'revision'=>$s['revision'],'tile'=>$tile]);
    $s=$r['data'];
}
[$code,$r]=$a->api('actions',['type'=>'hint','runId'=>$s['id'],'revision'=>$s['revision'],'tile'=>0]);
$s=$r['data'];
check('three moves and one hint recorded on the fourth run',$s['moves']===3&&$s['hints']===1,json_encode($s));
[$code,$r]=$a->api('runs',['type'=>'abandon','runId'=>$s['id'],'revision'=>$s['revision']]);
$row=row('SELECT status,moves,hints FROM game_sessions WHERE id=?',$s['id']);
check('fourth run stored as abandoned with its moves and assist',$row['status']==='abandoned'&&(int)$row['moves']===3&&(int)$row['hints']===1,json_encode($row));
check('abandoned run wrote no skill_history row',!row('SELECT 1 FROM skill_history WHERE run_id=?',$s['id']));

// 5. History and next tier must still match the prediction.
[$tier,$estimate]=estimateFor($uid,$bug);
check('after abandoning: estimate still 0.567 and next tier still Hard',$tier==='Hard'&&$estimate===0.567,"$tier $estimate");
[$code,$r]=$a->api('runs',['type'=>'start','runId'=>$s['id'],'revision'=>$s['revision'],'size'=>4,'mode'=>'Snowfall','tier'=>'Adaptive']);
check('next Adaptive request is still Hard',$code===200&&($r['data']['tier']??'')==='Hard',json_encode($r));

// 6. Replay a completion request: no extra weight, no duplicate award.
if (getenv('PUZZLE_ALLOW_FIXTURES')==='1') {
    $cur=$r['data'];
    [$code,$r]=$a->api('runs',['type'=>'start','runId'=>$cur['id'],'revision'=>$cur['revision'],'size'=>4,'mode'=>'Snowfall','tier'=>'Normal','fixture'=>'anchor']);
    $f=$r['data'];
    check('anchor fixture board loaded at revision 0',$code===200&&$f['board']===[1,2,3,4,5,6,7,8,9,10,11,12,13,14,0,15]&&$f['revision']===0,json_encode($r));
    [$code,$r]=$a->api('actions',['type'=>'slide','runId'=>$f['id'],'revision'=>0,'tile'=>12]);
    check('anchor: diagonal tile 12 rejected, revision and moves stay 0',$code===422&&row('SELECT revision,moves FROM game_sessions WHERE id=?',$f['id'])==['revision'=>0,'moves'=>0]);
    $key=bin2hex(random_bytes(16));
    [$code,$r]=$a->api('actions',['actionId'=>$key,'type'=>'slide','runId'=>$f['id'],'revision'=>0,'tile'=>15]);
    check('anchor: tile 15 completes at revision 1',$code===200&&$r['data']['status']==='completed'&&$r['data']['revision']===1,json_encode($r));
    $skill=(int)query('SELECT COUNT(*) FROM skill_history WHERE user_id=?',$uid)->fetchColumn();
    $magic=(int)query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn();
    [$code,$r]=$a->api('actions',['actionId'=>$key,'type'=>'slide','runId'=>$f['id'],'revision'=>0,'tile'=>15]);
    check('replayed completion returns the stored snapshot',$code===200&&$r['data']['revision']===1);
    check('replay added no skill weight and no second Snowflake',
        (int)query('SELECT COUNT(*) FROM skill_history WHERE user_id=?',$uid)->fetchColumn()===$skill
        &&(int)query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn()===$magic);
    [$code,$r]=$a->api('scores',['runId'=>$f['id']]);
    check('one-move anchor result saved under its run ID',$code===200&&$r['data']['moves']===1&&$r['data']['runId']===$f['id']);
} else {
    echo "SKIP replay checks (set PUZZLE_ALLOW_FIXTURES=1 on the server and here)\n";
}
echo "\n$passed passed, $failed failed".($bug?' (injected bug: failures expected)':'')."\n";
exit($failed?1:0);
