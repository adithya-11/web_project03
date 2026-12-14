<?php
require '../includes/api.php';
const MODES=['Snowfall','Aurora','Gift Glow'];
const TIERS=['Easy','Normal','Hard'];
if ($_SERVER['REQUEST_METHOD']==='GET') {
    // GET /api/scores.php?mode=Snowfall&size=4&tier=Normal&assisted=0
    serveGet(function($uid,$q) {
        $mode=$q['mode']??'Snowfall';
        $size=filter_var($q['size']??4,FILTER_VALIDATE_INT);
        $tier=$q['tier']??'Normal';
        $assisted=$q['assisted']??'0';
        ensure(in_array($mode,MODES,true),'Unknown mode.');
        ensure(in_array($size,[3,4,6,8,10],true),'Unknown size.');
        ensure(in_array($tier,TIERS,true),'Unknown difficulty.');
        ensure(in_array($assisted,['0','1'],true),'Assisted must be 0 or 1.');
        $rows=query("SELECT l.run_id,l.moves,l.elapsed_ms,l.completed_at,l.user_id,
                IF(p.private_profile AND l.user_id<>?,'Private helper',p.display_name) AS player
            FROM leaderboard_results l JOIN profiles p ON p.user_id=l.user_id
            WHERE l.mode=? AND l.size=? AND l.difficulty=? AND l.assisted=?
            ORDER BY l.moves,l.elapsed_ms,l.completed_at,l.run_id LIMIT 25",
            $uid,$mode,$size,$tier,(int)$assisted)->fetchAll();
        $rank=0;
        return ['filters'=>compact('mode','size','tier','assisted'),'entries'=>array_map(function($r) use (&$rank,$uid) {
            return ['rank'=>++$rank,'runId'=>(int)$r['run_id'],'player'=>$r['player'],'mine'=>(int)$r['user_id']===$uid,
                'moves'=>(int)$r['moves'],'ms'=>(int)$r['elapsed_ms'],'date'=>$r['completed_at']];
        },$rows)];
    });
    exit;
}
// POST /api/scores.php {actionId, runId}: the client names a run; every ranked field comes from the server.
serve(function($uid,$input) {
    $id=$input['runId']??null;
    $s=snapshot($uid,$id);
    $saved=row('SELECT * FROM leaderboard_results WHERE run_id=?',$id);
    if (!$saved) {
        if ($s['status']!=='completed') reject(409,'Only completed runs can be ranked.',$s);
        ensure(eligible($s),'Collaborative runs are not ranked.');
        ensure($s['owner']===$uid,'Only the run owner can save this result.');
        query('INSERT INTO leaderboard_results(run_id,user_id,mode,size,difficulty,assisted,moves,elapsed_ms,completed_at)
            SELECT g.id,g.user_id,p.mode,p.size,p.difficulty,(g.hints+g.previews+g.spent)>0,g.moves,
                TIMESTAMPDIFF(MICROSECOND,g.started_at,g.ended_at) DIV 1000,g.ended_at
            FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id WHERE g.id=?',$id);
        $saved=row('SELECT * FROM leaderboard_results WHERE run_id=?',$id);
    }
    $position=row('SELECT COUNT(*)+1 AS n FROM leaderboard_results WHERE mode=? AND size=? AND difficulty=? AND assisted=?
        AND (moves<? OR (moves=? AND (elapsed_ms<? OR (elapsed_ms=? AND (completed_at<? OR (completed_at=? AND run_id<?))))))',
        $saved['mode'],$saved['size'],$saved['difficulty'],$saved['assisted'],
        $saved['moves'],$saved['moves'],$saved['elapsed_ms'],$saved['elapsed_ms'],$saved['completed_at'],$saved['completed_at'],$saved['run_id']);
    return ['runId'=>(int)$saved['run_id'],'mode'=>$saved['mode'],'size'=>(int)$saved['size'],'tier'=>$saved['difficulty'],
        'assisted'=>(bool)$saved['assisted'],'moves'=>(int)$saved['moves'],'ms'=>(int)$saved['elapsed_ms'],
        'completedAt'=>$saved['completed_at'],'rank'=>(int)$position['n']];
});
