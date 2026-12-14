<?php
// Gift catalog. Each badge can be earned once per player: achievements(user_id,badge) is the
// primary key and gifts has UNIQUE(user_id,badge), so a replayed completion cannot duplicate one.
const GIFTS=[
    'first-solve'=>['❄','First Light','Restore any scene for the first time.'],
    'clean-hard'=>['⭐','Steady Hands','Finish a Hard board with no hints, previews or magic.'],
    'three-modes'=>['🎨','Scene Collector','Finish Snowfall, Aurora and Gift Glow boards.'],
    'beacon-lit'=>['🔦','Beacon Keeper','Light the Pass and finish the story by the aurora.'],
    'depot-keeper'=>['🎁','Depot Keeper','Open the Gift Depot and finish the story at the packing station.'],
];
function grantGift(int $uid,string $badge,?int $run): ?array {
    if (!isset(GIFTS[$badge])) throw new InvalidArgumentException($badge);
    $added=query('INSERT IGNORE INTO achievements(user_id,badge,run_id) VALUES(?,?,?)',$uid,$badge,$run)->rowCount();
    if (!$added) return null;
    query('INSERT INTO gifts(user_id,badge) VALUES(?,?)',$uid,$badge);
    [$icon,$name]=GIFTS[$badge];
    return ['type'=>'gift','badge'=>$badge,'label'=>"$icon Gift earned: $name"];
}
// Evaluated inside the completion transaction for eligible individual runs.
function checkGifts(int $uid,array $s): array {
    $won=[];
    $won[]=grantGift($uid,'first-solve',$s['id']);
    if ($s['tier']==='Hard' && !assisted($s)) $won[]=grantGift($uid,'clean-hard',$s['id']);
    $modes=(int)query("SELECT COUNT(DISTINCT p.mode) FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id
        WHERE g.user_id=? AND g.status='completed' AND g.kind<>'collab'",$uid)->fetchColumn();
    if ($modes===3) $won[]=grantGift($uid,'three-modes',$s['id']);
    return array_values(array_filter($won));
}
function inventory(int $uid): array {
    return array_map(function($r) {
        [$icon,$name,$text]=GIFTS[$r['badge']];
        return ['id'=>(int)$r['id'],'badge'=>$r['badge'],'icon'=>$icon,'name'=>$name,'text'=>$text,
            'private'=>(bool)$r['private_gift'],'earnedAt'=>$r['earned_at'],'run'=>$r['run_id']===null?null:(int)$r['run_id']];
    },query('SELECT g.id,g.badge,g.private_gift,a.earned_at,a.run_id FROM gifts g JOIN achievements a USING(user_id,badge)
        WHERE g.user_id=? ORDER BY a.earned_at,g.id',$uid)->fetchAll());
}
