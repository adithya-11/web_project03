<?php
require '../includes/api.php';
require_once '../includes/story.php';
// POST /api/story.php
//   {type:'state'}                      → current chapter, narrative, choices
//   {type:'choose', branch:'pass'|'depot'} → only valid at the choice point
//   {type:'start', tier}                 → starts the required 4×4 board for the current chapter
//   {type:'restart'}                     → back to Chapter 1 (gifts and magic are kept)
serve(function($uid,$input) {
    $type=$input['type']??'';
    ensure(in_array($type,['state','choose','start','restart'],true),'Unknown story action.');
    $state=storyState($uid,true);
    if ($type==='state') return $state;
    if ($type==='restart') {
        query("UPDATE story_progress SET chapter='opener',branch=NULL WHERE user_id=?",$uid);
        event($uid,'story',['action'=>'restart','from'=>$state['chapter']]);
        return storyState($uid);
    }
    if ($type==='choose') {
        $branch=$input['branch']??'';
        ensure(isset(BRANCHES[$branch]),'Unknown branch.');
        if ($state['chapter']!=='choice') reject(409,$state['chapter']==='opener'
            ?'Finish Chapter 1 before choosing a road.':'That choice is already made for this story.',$state);
        query('UPDATE story_progress SET chapter=?,branch=? WHERE user_id=?',$branch,$branch,$uid);
        event($uid,'story',['action'=>'choose','branch'=>$branch]);
        return storyState($uid);
    }
    // start
    if (!$state['playable']) reject(409,$state['chapter']==='choice'?'Choose a road first.':'This story is finished. Restart to play again.',$state);
    $tier=$input['tier']??'Normal';
    ensure(in_array($tier,['Easy','Normal','Hard'],true),'Unknown difficulty.');
    $current=$_SESSION['run']??null;
    if ($current) query("UPDATE game_sessions SET status='abandoned',ended_at=NOW(3) WHERE id=? AND user_id=? AND status='active' AND kind<>'collab'",$current,$uid);
    $seed=random_int(1,2147483646);
    [$board,$path,$distance]=generatePuzzle(4,$tier,$seed);
    query('INSERT INTO puzzles(size,mode,difficulty,seed,initial_board,solution,distance) VALUES(4,?,?,?,?,?,?)',$state['mode'],$tier,$seed,$board,$path,$distance);
    $puzzle=(int)db()->lastInsertId();
    query("INSERT INTO game_sessions(user_id,puzzle_id,board,kind,chapter) VALUES(?,?,?,'story',?)",$uid,$puzzle,$board,$state['chapter']);
    $run=(int)db()->lastInsertId();
    query('INSERT INTO move_events(run_id,action_id,revision,action,user_id) VALUES(?,?,0,?,?)',$run,$input['actionId'],'story',$uid);
    event($uid,'run_start',['run'=>$run,'type'=>'story','chapter'=>$state['chapter'],'mode'=>$state['mode'],'size'=>4,'tier'=>$tier]);
    $_SESSION['run']=$run;
    return ['runId'=>$run]+$state;
});
