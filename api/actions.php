<?php
require '../includes/api.php';
serve(function($uid,$input) {
    $id=$input['runId']??null;
    $s=snapshot($uid,$id);
    $key=$input['actionId'];
    $action=$input['type']??'';
    $tile=$input['tile']??0;
    ensure(is_int($tile)&&is_string($action));
    $event=row('SELECT action,tile FROM move_events WHERE run_id=? AND action_id=?',$id,$key);
    if ($event) {
        ensure($action===$event['action']&&$tile===(int)$event['tile']);
        return $s;
    }
    currentRevision($s,$input);
    if ($s['status']!=='active') reject(409,'Run has ended.',$s);
    $done=false;
    if ($action==='slide') {
        $board=validateAndApplyMove($s['board'],$s['size'],$tile);
        ensure($board!==null,'Illegal slide.');
        $done=$board===array_merge(range(1,count($board)-1),[0]);
        query("UPDATE game_sessions SET board=?,moves=moves+1,revision=revision+1,
            started_at=COALESCE(started_at,NOW(3)),ended_at=IF(?,NOW(3),NULL),status=? WHERE id=?",
            json_encode($board),(int)$done,$done?'completed':'active',$id);
    } else {
        ensure(function_exists('spendAssist')&&$tile===0);
        spendAssist($uid,$s,$action,$key);
    }
    query('INSERT INTO move_events(run_id,action_id,revision,action,tile,user_id) VALUES(?,?,?,?,?,?)',$id,$key,$s['revision']+1,$action,$tile,$uid);
    $next=snapshot($uid,$id);
    if ($done) $next+=onComplete($uid,$next);
    return $next;
});
