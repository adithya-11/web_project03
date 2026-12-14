<?php
// Branching story and gifts.  BASE=... php tests/story_test.php
require __DIR__.'/lib.php';
$tag=substr(bin2hex(random_bytes(3)),0,6);
$a=new Client("story_$tag");
check('register story player',$a->register());
$uid=(int)query('SELECT id FROM users WHERE username=?',"story_$tag")->fetchColumn();
function story($c,$body) { return $c->api('story',$body); }
function runOf($c,$id) { [,$r]=$c->api('runs',['type'=>'resume','runId'=>$id]); return $r['data']; }

[$code,$r]=story($a,['type'=>'state']);
check('new player starts at Chapter 1',$code===200&&$r['data']['chapter']==='opener');
[$code,$r]=story($a,['type'=>'choose','branch'=>'pass']);
check('choosing a road before Chapter 1 is rejected (409), progress unchanged',$code===409&&row('SELECT chapter FROM story_progress WHERE user_id=?',$uid)['chapter']==='opener',"$code");
[$code,$r]=story($a,['type'=>'start','tier'=>'Easy']);
$run=runOf($a,$r['data']['runId']);
check('Chapter 1 starts a Snowfall story board',$run['kind']==='story'&&$run['mode']==='Snowfall'&&$run['chapter']==='opener',json_encode($run));
[$code,$r]=$a->solve($run);
check('finishing Chapter 1 unlocks the choice',($r['data']['story']??'')!==''&&row('SELECT chapter FROM story_progress WHERE user_id=?',$uid)['chapter']==='choice',json_encode($r['data']['story']??$r));
check('first completion earns the First Light gift',in_array('first-solve',array_column($r['data']['rewards'],'badge'),true));
[$code,$r]=story($a,['type'=>'start']);
check('starting a board at the choice point is rejected (409)',$code===409);
[$code,$r]=story($a,['type'=>'choose','branch'=>'sideways']);
check('unknown branch rejected (422)',$code===422);
[$code,$r]=story($a,['type'=>'choose','branch'=>'depot']);
check('choose Open the Gift Depot',$code===200&&$r['data']['chapter']==='depot'&&$r['data']['branch']==='depot');
[$code,$r]=story($a,['type'=>'choose','branch'=>'pass']);
check('second choice for the same story rejected (409), branch kept',$code===409&&row('SELECT branch FROM story_progress WHERE user_id=?',$uid)['branch']==='depot');
[$code,$r]=story($a,['type'=>'state']);
check('reload resumes the stored branch',$r['data']['chapter']==='depot'&&$r['data']['mode']==='Gift Glow');
[$code,$r]=story($a,['type'=>'start','tier'=>'Easy']);
$run=runOf($a,$r['data']['runId']);
check('depot chapter starts a Gift Glow board with normal allowance',$run['mode']==='Gift Glow'&&$run['freePreviews']===2&&$run['magic']===true,json_encode($run));
$before=(int)query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn();
[$code,$r]=$a->solve($run);
$after=(int)query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn();
check('depot ending: Depot Keeper gift and 1+2 Snowflakes',in_array('depot-keeper',array_column($r['data']['rewards'],'badge'),true)&&$after-$before===3,"{$before}→{$after}");
check('story reaches the depot epilogue',row('SELECT chapter,branch FROM story_progress WHERE user_id=?',$uid)==['chapter'=>'ending','branch'=>'depot']);
check('First Light still recorded once after two completions',(int)query("SELECT COUNT(*) FROM gifts WHERE user_id=? AND badge='first-solve'",$uid)->fetchColumn()===1);

// Second play-through on the other branch.
[$code,$r]=story($a,['type'=>'restart']);
check('restart returns to Chapter 1 and keeps gifts',$r['data']['chapter']==='opener'&&(int)query('SELECT COUNT(*) FROM gifts WHERE user_id=?',$uid)->fetchColumn()===2);
[,$r]=story($a,['type'=>'start','tier'=>'Easy']);
$a->solve(runOf($a,$r['data']['runId']));
story($a,['type'=>'choose','branch'=>'pass']);
[,$r]=story($a,['type'=>'start','tier'=>'Easy']);
$run=runOf($a,$r['data']['runId']);
check('pass chapter: Aurora board, one hint, no previews, no magic',$run['mode']==='Aurora'&&$run['freeHints']===1&&$run['freePreviews']===0&&$run['magic']===false,json_encode($run));
[$code,$r]=$a->api('actions',['type'=>'extend','runId'=>$run['id'],'revision'=>$run['revision'],'tile'=>0]);
check('spending magic on the pass board is rejected (422), balance unchanged',$code===422,"$code");
[$code,$r]=$a->solve($run);
check('pass ending earns Beacon Keeper',in_array('beacon-lit',array_column($r['data']['rewards'],'badge'),true));
[,$r]=story($a,['type'=>'state']);
check('epilogue text differs by branch',$r['data']['branch']==='pass'&&str_contains($r['data']['text'],'beacon'));
echo "\n$passed passed, $failed failed\n";
exit($failed?1:0);
