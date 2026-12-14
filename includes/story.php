<?php
// Branching Christmas story. story_progress is the single state owner; only the
// completion transaction advances a chapter, and only for a story run of the current chapter.
const STORY=[
    'opener'=>['mode'=>'Snowfall','title'=>'Chapter 1 · The Snowed-In Village',
        'text'=>'A storm has buried the village map. Until it is pieced together, no sleigh can find the road out of the workshop.'],
    'choice'=>['title'=>'Chapter 2 · Two Roads Out',
        'text'=>'The road is open, but the night is closing in. The mountain beacon has gone dark, and the gift depot is jammed shut. There is only time for one.'],
    'pass'=>['mode'=>'Aurora','title'=>'Chapter 3 · Light the Pass',
        'text'=>'You climb toward the dark beacon. Up here there is no time for peeking: one hint, no previews, no magic.'],
    'depot'=>['mode'=>'Gift Glow','title'=>'Chapter 3 · Open the Gift Depot',
        'text'=>'You force the depot doors. The packing station is in pieces, and every gift has to go out tonight.'],
    'ending'=>['title'=>'Epilogue'],
];
const ENDINGS=[
    'pass'=>'The beacon flares green and gold across the pass. The sleigh threads the mountains by aurora light, and the far villages wake to a sky they will talk about for years.',
    'depot'=>'Conveyor belts hum back to life and the last ribbon is tied. The sleigh leaves heavy, on time, with a thank-you note pinned to every box.',
];
const BRANCHES=['pass'=>'Light the Pass','depot'=>'Open the Gift Depot'];
function storyState(int $uid,bool $lock=false): array {
    query('INSERT IGNORE INTO story_progress(user_id) VALUES(?)',$uid);
    $r=row('SELECT chapter,branch,updated_at FROM story_progress WHERE user_id=?'.($lock?' FOR UPDATE':''),$uid);
    $c=STORY[$r['chapter']];
    return ['chapter'=>$r['chapter'],'branch'=>$r['branch'],'title'=>$c['title'],
        'text'=>$r['chapter']==='ending'?ENDINGS[$r['branch']]:$c['text'],
        'mode'=>$c['mode']??null,'playable'=>isset($c['mode']),'choices'=>$r['chapter']==='choice'?BRANCHES:[],'updatedAt'=>$r['updated_at']];
}
// Completion hook: returns the line shown in the results panel, or null if this run does not advance the story.
function advanceStory(int $uid,array $s): ?array {
    if ($s['kind']!=='story') return null;
    $state=storyState($uid,true);
    if ($s['chapter']!==$state['chapter']) return null;
    $gift=null;
    if ($state['chapter']==='opener') {
        query("UPDATE story_progress SET chapter='choice' WHERE user_id=?",$uid);
        $line='Chapter 2 unlocked: choose your road on the Story page.';
    } else {
        query("UPDATE story_progress SET chapter='ending' WHERE user_id=?",$uid);
        $gift=grantGift($uid,$state['chapter']==='pass'?'beacon-lit':'depot-keeper',$s['id']);
        if ($state['chapter']==='depot') {
            // Depot milestone: two bonus Snowflakes, keyed to the run so a replay cannot pay twice.
            query("INSERT INTO magic_ledger(run_id,action_id,user_id,amount) VALUES(?,'story-depot',?,2)",$s['id'],$uid);
        }
        $line='Story complete: '.STORY[$state['chapter']]['title'].'. Read the epilogue on the Story page.';
    }
    return ['line'=>$line,'gift'=>$gift,'bonus'=>$state['chapter']==='depot'];
}
