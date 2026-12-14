<?php
require '../includes/api.php';
require_once '../includes/gifts.php';
// POST /api/social.php — every action runs in one transaction with the caller's user row locked.
//   request {username}            send a friend request (or accept theirs if one is waiting)
//   respond {userId, accept}       accept or decline a request sent to you
//   visibility {giftId, private}   mark one of your gifts private or shareable
//   share {giftId, friendId}       share a shareable gift with an accepted friend
//   challenge {friendId, runId}    challenge a friend to the board of one of your completed runs
//   accept_challenge {challengeId} start your run on the challenged board
//   collab {friendId,size,mode,tier} start a shared board with a friend
//   join {runId}                   open a shared board you belong to
function friendId(int $uid,$id): int {
    ensure(is_int($id)&&$id>0,'Choose a friend.');
    $ok=row("SELECT 1 FROM friendships WHERE status='accepted' AND pair_low=LEAST(?,?) AND pair_high=GREATEST(?,?)",$uid,$id,$uid,$id);
    if (!$ok) reject(403,'You can only do that with an accepted friend.');
    return $id;
}
serve(function($uid,$input) {
    $type=$input['type']??'';
    switch ($type) {
    case 'request':
        $name=$input['username']??'';
        ensure(is_string($name)&&preg_match('/^[a-zA-Z0-9_]{3,32}$/D',$name),'Enter a valid username.');
        $target=(int)(row('SELECT id FROM users WHERE username=?',$name)['id']??0);
        if (!$target) reject(404,'No player with that username.');
        if ($target===$uid) reject(422,'You cannot friend yourself.');
        $pair=row('SELECT sender,recipient,status FROM friendships WHERE pair_low=LEAST(?,?) AND pair_high=GREATEST(?,?) FOR UPDATE',$uid,$target,$uid,$target);
        if ($pair && $pair['status']==='pending' && (int)$pair['sender']===$target) {
            query("UPDATE friendships SET status='accepted',responded_at=NOW() WHERE sender=? AND recipient=?",$target,$uid);
            return ['status'=>'accepted','message'=>"$name had already asked. You are now friends."];
        }
        if ($pair) reject(409,$pair['status']==='accepted'?'You are already friends.':'A request is already waiting.');
        query('INSERT INTO friendships(sender,recipient) VALUES(?,?)',$uid,$target);
        return ['status'=>'pending','message'=>"Request sent to $name."];
    case 'respond':
        $from=$input['userId']??0;
        ensure(is_int($from)&&is_bool($input['accept']??null));
        $pending=row("SELECT 1 FROM friendships WHERE sender=? AND recipient=? AND status='pending' FOR UPDATE",$from,$uid);
        if (!$pending) reject(409,'That request is no longer waiting.');
        if ($input['accept']) query("UPDATE friendships SET status='accepted',responded_at=NOW() WHERE sender=? AND recipient=?",$from,$uid);
        else query('DELETE FROM friendships WHERE sender=? AND recipient=?',$from,$uid);
        return ['status'=>$input['accept']?'accepted':'declined'];
    case 'visibility':
        $gift=$input['giftId']??0;
        ensure(is_int($gift)&&is_bool($input['private']??null));
        $n=query('UPDATE gifts SET private_gift=? WHERE id=? AND user_id=?',(int)$input['private'],$gift,$uid)->rowCount();
        if (!$n && !row('SELECT 1 FROM gifts WHERE id=? AND user_id=?',$gift,$uid)) reject(403,'That gift is not yours.');
        return ['giftId'=>$gift,'private'=>$input['private']];
    case 'share':
        $gift=$input['giftId']??0;
        ensure(is_int($gift));
        $friend=friendId($uid,$input['friendId']??0);
        $g=row('SELECT user_id,badge,private_gift FROM gifts WHERE id=? FOR UPDATE',$gift);
        if (!$g || (int)$g['user_id']!==$uid) reject(403,'You can only share gifts you own.');
        if ($g['private_gift']) reject(409,'Make this gift shareable before sharing it.');
        $added=query('INSERT IGNORE INTO gift_shares(gift_id,recipient) VALUES(?,?)',$gift,$friend)->rowCount();
        return ['giftId'=>$gift,'friendId'=>$friend,'status'=>$added?'shared':'already shared'];
    case 'challenge':
        $friend=friendId($uid,$input['friendId']??0);
        $run=$input['runId']??0;
        ensure(is_int($run));
        $src=row("SELECT puzzle_id,status,kind FROM game_sessions WHERE id=? AND user_id=?",$run,$uid);
        if (!$src) reject(403,'You can only challenge with your own run.');
        if ($src['status']!=='completed'||$src['kind']==='collab') reject(409,'Challenge with a board you finished yourself.');
        if (row('SELECT 1 FROM challenges WHERE sender=? AND recipient=? AND puzzle_id=?',$uid,$friend,$src['puzzle_id'])) reject(409,'You already sent this board to that friend.');
        query('INSERT INTO challenges(sender,recipient,puzzle_id,source_run) VALUES(?,?,?,?)',$uid,$friend,$src['puzzle_id'],$run);
        return ['challengeId'=>(int)db()->lastInsertId()];
    case 'accept_challenge':
        ensure(is_int($input['challengeId']??null));
        $c=row('SELECT * FROM challenges WHERE id=? AND recipient=? FOR UPDATE',$input['challengeId'],$uid);
        if (!$c) reject(403,'That challenge is not for you.');
        if ($c['status']!=='pending') reject(409,'You already answered this challenge.');
        $board=query('SELECT initial_board FROM puzzles WHERE id=?',$c['puzzle_id'])->fetchColumn();
        $run=startShared($uid,(int)$c['puzzle_id'],$board,'challenge',$input['actionId']);
        query("UPDATE challenges SET status='accepted',run_id=? WHERE id=?",$run,$c['id']);
        return ['runId'=>$run];
    case 'collab':
        $friend=friendId($uid,$input['friendId']??0);
        [$n,$mode,$tier]=[$input['size']??4,$input['mode']??'',$input['tier']??''];
        ensure(in_array($n,[3,4,6,8,10],true)&&in_array($mode,['Snowfall','Aurora','Gift Glow'],true)&&in_array($tier,['Easy','Normal','Hard'],true));
        $seed=random_int(1,2147483646);
        [$board,$path,$distance]=generatePuzzle($n,$tier,$seed);
        query('INSERT INTO puzzles(size,mode,difficulty,seed,initial_board,solution,distance) VALUES(?,?,?,?,?,?,?)',$n,$mode,$tier,$seed,$board,$path,$distance);
        $run=startShared($uid,(int)db()->lastInsertId(),$board,'collab',$input['actionId']);
        query('INSERT INTO collaboration_members(run_id,user_id) VALUES(?,?),(?,?)',$run,$uid,$run,$friend);
        return ['runId'=>$run];
    case 'join':
        $run=$input['runId']??0;
        ensure(is_int($run));
        if (!row('SELECT 1 FROM collaboration_members WHERE run_id=? AND user_id=?',$run,$uid)) reject(403,'You are not on that shared board.');
        $_SESSION['run']=$run;
        return ['runId'=>$run];
    }
    reject(422,'Unknown social action.');
});
function startShared(int $uid,int $puzzle,string $board,string $kind,string $key): int {
    $current=$_SESSION['run']??null;
    if ($current) query("UPDATE game_sessions SET status='abandoned',ended_at=NOW(3) WHERE id=? AND user_id=? AND status='active' AND kind<>'collab'",$current,$uid);
    query('INSERT INTO game_sessions(user_id,puzzle_id,board,kind) VALUES(?,?,?,?)',$uid,$puzzle,$board,$kind);
    $run=(int)db()->lastInsertId();
    query('INSERT INTO move_events(run_id,action_id,revision,action,user_id) VALUES(?,?,0,?,?)',$run,$key,$kind,$uid);
    event($uid,'run_start',['run'=>$run,'type'=>$kind]);
    $_SESSION['run']=$run;
    return $run;
}
