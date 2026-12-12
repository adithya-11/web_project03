<?php
require '../includes/api.php';
serve(function($uid,$input) {
    $type=$input['type']??'';
    ensure(in_array($type,['resume','start','reset','abandon','check'],true));
    $id=$input['runId']??($_SESSION['run']??null);
    $old=$id?snapshot($uid,$id):null;
    if ($type==='check') {
        ensure($old!==null);
        $old['accepted']=(bool)row('SELECT revision FROM move_events WHERE run_id=? AND action_id=?',$id,$input['actionId']);
        return $old;
    }
    if ($type==='resume' && $old && $old['status']!=='abandoned') return $old;
    $existing=row('SELECT g.id FROM game_sessions g JOIN move_events e ON e.run_id=g.id WHERE g.user_id=? AND e.action_id=? AND e.revision=0',$uid,$input['actionId']);
    if ($existing) return snapshot($uid,(int)$existing['id']);
    if ($old && $type!=='resume') {
        currentRevision($old,$input);
        if ($old['status']==='active') {
            query("UPDATE game_sessions SET status='abandoned',ended_at=NOW(3) WHERE id=?",$id);
        }
    }
    if ($type==='abandon') {
        ensure($old!==null);
        return snapshot($uid,$id);
    }
    if ($type==='reset') {
        ensure($old!==null);
        $puzzle=$old['puzzleId'];
        $board=json_encode($old['initial']);
    } else {
        $n=$input['size']??0;
        $mode=$input['mode']??'';
        $tier=$input['tier']??'';
        ensure(in_array($n,[3,4,6,8,10],true)&&in_array($mode,['Snowfall','Aurora','Gift Glow'],true)&&in_array($tier,['Easy','Normal','Hard'],true));
        $seed=random_int(1,2147483646);
        [$board,$path,$distance]=generatePuzzle($n,$tier,$seed);
        query('INSERT INTO puzzles(size,mode,difficulty,seed,initial_board,solution,distance) VALUES(?,?,?,?,?,?,?)',$n,$mode,$tier,$seed,$board,$path,$distance);
        $puzzle=(int)db()->lastInsertId();
    }
    query('INSERT INTO game_sessions(user_id,puzzle_id,board) VALUES(?,?,?)',$uid,$puzzle,$board);
    $run=(int)db()->lastInsertId();
    query('INSERT INTO move_events(run_id,action_id,revision,action) VALUES(?,?,0,?)',$run,$input['actionId'],$type);
    return snapshot($uid,$run);
});
