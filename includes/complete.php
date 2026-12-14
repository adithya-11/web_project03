<?php
require_once __DIR__.'/adaptive.php';
require_once __DIR__.'/gifts.php';
require_once __DIR__.'/story.php';
// Completion boundary. Runs inside the same transaction as the final accepted slide,
// so every side effect below happens exactly once or not at all.
function eligible(array $s): bool {
    return $s['status']==='completed' && $s['kind']!=='collab' && $s['moves']>0;
}
function assisted(array $s): bool {
    return ($s['hints']+$s['previews']+$s['spent'])>0;
}
function onComplete(int $uid,array $s): array {
    $rewards=[];
    if (eligible($s) && function_exists('award')) {
        award($s['owner'],$s['id']);
        $rewards[]=['type'=>'magic','label'=>'+1 Snowflake'];
    }
    $next=eligible($s)?recordSkill($s['owner'],$s):null;
    if (eligible($s)) $rewards=array_merge($rewards,checkGifts($s['owner'],$s));
    $story=advanceStory($s['owner'],$s);
    if ($story) {
        if ($story['gift']) $rewards[]=$story['gift'];
        if ($story['bonus']) $rewards[]=['type'=>'magic','label'=>'+2 Snowflakes · depot milestone'];
    }
    event($s['owner'],'run_complete',['run'=>$s['id'],'mode'=>$s['mode'],'size'=>$s['size'],'tier'=>$s['tier'],
        'kind'=>$s['kind'],'moves'=>$s['moves'],'ms'=>$s['ms'],'assisted'=>assisted($s)]);
    return ['rewards'=>$rewards,'next'=>$next,'story'=>$story['line']??null];
}
function event(?int $uid,string $type,array $payload): void {
    query('INSERT INTO analytics_events(user_id,event_type,payload) VALUES(?,?,?)',$uid,$type,json_encode($payload));
}
