<?php
require '../includes/api.php';
require_once '../includes/adaptive.php';
// Advanced themes: a clean finish on the player's previous eligible run unlocks the Aurora palette
// for the next one. Derived from stored runs, so it survives reloads and other devices.
function auroraUnlocked(int $uid,int $run): bool {
    $last=row("SELECT g.hints+g.previews+g.spent AS assists FROM game_sessions g
        WHERE g.user_id=? AND g.id<? AND g.status='completed' AND g.kind<>'collab' ORDER BY g.ended_at DESC,g.id DESC LIMIT 1",$uid,$run);
    return $last && (int)$last['assists']===0;
}
serve(function($uid,$input) {
    $type=$input['type']??'';
    ensure(in_array($type,['resume','start','reset','abandon','check','sync'],true));
    $id=$input['runId']??($_SESSION['run']??null);
    $old=$id?snapshot($uid,$id):null;
    if ($type==='check') {
        ensure($old!==null);
        $old['accepted']=(bool)row('SELECT revision FROM move_events WHERE run_id=? AND action_id=?',$id,$input['actionId']);
        return $old;
    }
    // Shared boards: every member polls the authoritative snapshot.
    if ($type==='sync') {
        ensure($old!==null);
        return $old;
    }
    if ($type==='resume' && $old && $old['status']!=='abandoned') return $old+['aurora'=>auroraUnlocked($uid,$old['id'])];
    $existing=row('SELECT g.id FROM game_sessions g JOIN move_events e ON e.run_id=g.id WHERE g.user_id=? AND e.action_id=? AND e.revision=0',$uid,$input['actionId']);
    if ($existing) return snapshot($uid,(int)$existing['id']);
    if ($old && $type!=='resume') {
        currentRevision($old,$input);
        if ($old['kind']==='collab') {
            // Leaving a shared board never ends it for the other player; only its owner may abandon it.
            ensure($type!=='reset','Shared boards cannot be reset.');
            if ($type==='abandon' && $old['owner']!==$uid) reject(403,'Only the board owner can end a shared board.');
        }
        if ($old['status']==='active' && ($old['kind']!=='collab' || $type==='abandon')) {
            query("UPDATE game_sessions SET status='abandoned',ended_at=NOW(3) WHERE id=?",$id);
            event($uid,'run_abandon',['run'=>$id,'moves'=>$old['moves'],'assists'=>$old['hints']+$old['previews']]);
        }
    }
    if ($type==='abandon') {
        ensure($old!==null);
        return snapshot($uid,$id);
    }
    $adaptive=false;
    $reason=null;
    if ($type==='reset') {
        ensure($old!==null);
        $puzzle=$old['puzzleId'];
        $board=json_encode($old['initial']);
        [$adaptive,$reason]=[$old['adaptive'],$old['reason']];
    } else {
        $n=$input['size']??0;
        $mode=$input['mode']??'';
        $tier=$input['tier']??'';
        ensure(in_array($n,[3,4,6,8,10],true)&&in_array($mode,['Snowfall','Aurora','Gift Glow'],true)&&in_array($tier,['Easy','Normal','Hard','Adaptive'],true));
        if ($tier==='Adaptive') {
            // Predictive analytics: the server picks the tier from stored completions and records why.
            $rec=recommend($uid,$n);
            [$tier,$adaptive,$reason]=[$rec['tier'],true,mb_substr('Adaptive chose '.$rec['tier'].'. '.$rec['reason'],0,255)];
            event($uid,'recommendation',['size'=>$n]+$rec);
        }
        $seed=random_int(1,2147483646);
        [$board,$path,$distance]=generatePuzzle($n,$tier,$seed);
        // Defense fixture (proposal §3.7): exact 4×4 anchor board, only when the deployment opts in.
        if (($input['fixture']??null)==='anchor' && getenv('PUZZLE_ALLOW_FIXTURES')==='1') {
            ensure($n===4,'The anchor fixture is 4×4.');
            [$board,$path,$distance,$seed]=['[1,2,3,4,5,6,7,8,9,10,11,12,13,14,0,15]','[15]',1,0];
        }
        query('INSERT INTO puzzles(size,mode,difficulty,seed,initial_board,solution,distance) VALUES(?,?,?,?,?,?,?)',$n,$mode,$tier,$seed,$board,$path,$distance);
        $puzzle=(int)db()->lastInsertId();
    }
    query('INSERT INTO game_sessions(user_id,puzzle_id,board,adaptive,reason) VALUES(?,?,?,?,?)',$uid,$puzzle,$board,(int)$adaptive,$reason);
    $run=(int)db()->lastInsertId();
    query('INSERT INTO move_events(run_id,action_id,revision,action,user_id) VALUES(?,?,0,?,?)',$run,$input['actionId'],$type,$uid);
    $s=snapshot($uid,$run);
    event($uid,'run_start',['run'=>$run,'type'=>$type,'mode'=>$s['mode'],'size'=>$s['size'],'tier'=>$s['tier']]);
    return $s+['aurora'=>auroraUnlocked($uid,$run)];
});
