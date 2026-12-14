<?php
// End-to-end API regression tests against a running deployment.
// Usage (Codd or local):  BASE=https://codd.cs.gsu.edu/~anuni1/Project03_WinterWorkshop php tests/api_test.php
// Needs the same PUZZLE_DB_* variables as the app: the harness reads stored solution paths
// so it can finish runs, and reads rows back to prove what changed and what did not.
require __DIR__.'/lib.php';
$tag=substr(bin2hex(random_bytes(3)),0,6);
$a=new Client("elf_a_$tag");
$b=new Client("elf_b_$tag");
check('register A and reach workshop',$a->register());
check('register B and reach workshop',$b->register());

// --- Run lifecycle and validation (D2/D3) ---
[$code,$r]=$a->api('runs',['type'=>'start','size'=>3,'mode'=>'Snowfall','tier'=>'Easy']);
check('start 3x3 Easy run',$code===200&&count($r['data']['board'])===9,json_encode($r));
$run=$r['data'];
$blank=array_search(0,$run['board'],true);
$far=null;
foreach ($run['board'] as $i=>$t) if ($t && abs($i%3-$blank%3)+abs(intdiv($i,3)-intdiv($blank,3))>1) { $far=$t; break; }
[$code,$r]=$a->api('actions',['type'=>'slide','runId'=>$run['id'],'revision'=>0,'tile'=>$far]);
$after=json_decode(query('SELECT board FROM game_sessions WHERE id=?',$run['id'])->fetchColumn(),true);
check('non-adjacent slide rejected with 422, board unchanged',$code===422&&$after===$run['board'],"$code");
[$code,$r]=$a->api('actions',['type'=>'slide','runId'=>$run['id'],'revision'=>5,'tile'=>$far]);
check('stale revision rejected with 409 and snapshot',$code===409&&$r['error']['snapshot']['revision']===0,"$code");
[$code,$r]=$a->api('actions','{"broken":',true);
check('malformed JSON rejected with 400',$code===400,"$code");
[$code,$r]=$a->api('actions',['type'=>'slide','runId'=>$run['id'],'revision'=>0,'tile'=>1],false);
check('missing CSRF token rejected with 403',$code===403,"$code");
[$code,$r]=$b->api('actions',['type'=>'slide','runId'=>$run['id'],'revision'=>0,'tile'=>1]);
check("another player's run rejected with 403",$code===403,"$code");
[$code,$r]=$a->api('scores',['runId'=>$run['id']]);
check('saving an unfinished run rejected with 409',$code===409,"$code");

// --- Completion, ranking, idempotent save (E2) ---
[$code,$r]=$a->solve($run);
$done=$r['data'];
check('stored solution path completes the run',$code===200&&$done['status']==='completed',json_encode($r));
check('completion pays exactly one Snowflake',(int)query("SELECT COUNT(*) FROM magic_ledger WHERE run_id=? AND action_id='completion'",$run['id'])->fetchColumn()===1);
[$code,$r]=$a->api('actions',['type'=>'slide','runId'=>$run['id'],'revision'=>$done['revision'],'tile'=>8]);
check('move after completion rejected with 409',$code===409,"$code");
[$code,$first]=$a->api('scores',['runId'=>$run['id']]);
check('save completed run',$code===200&&$first['data']['moves']===$done['moves'],json_encode($first));
[$code,$again]=$a->api('scores',['runId'=>$run['id']]);
check('repeated save returns the same stored result',$code===200&&$again['data']===$first['data']);
check('exactly one leaderboard row for the run',(int)query('SELECT COUNT(*) FROM leaderboard_results WHERE run_id=?',$run['id'])->fetchColumn()===1);
[$code,$list]=$b->get('scores',['mode'=>'Snowfall','size'=>3,'tier'=>'Easy','assisted'=>0]);
$ids=array_column($list['data']['entries']??[],'runId');
check('GET rankings from a second account lists the run',$code===200&&in_array($run['id'],$ids,true),json_encode($list));
[$code,$r]=$b->get('scores',['mode'=>'Blizzard','size'=>3,'tier'=>'Easy','assisted'=>0]);
check('unknown ranking filter rejected with 422',$code===422,"$code");

// --- Reset restores the same starting board ---
// Starting from an existing run names it and its revision, as the game client does.
[$code,$r]=$a->api('runs',['type'=>'start','runId'=>$done['id'],'revision'=>$done['revision'],'size'=>4,'mode'=>'Aurora','tier'=>'Normal']);
$four=$r['data'];
$blank=array_search(0,$four['board'],true);
$tile=$four['board'][$blank%4?$blank-1:$blank+1];
[,$moved]=$a->api('actions',['type'=>'slide','runId'=>$four['id'],'revision'=>0,'tile'=>$tile]);
[$code,$r]=$a->api('runs',['type'=>'reset','runId'=>$four['id'],'revision'=>$moved['data']['revision']]);
$status=query('SELECT status FROM game_sessions WHERE id=?',$four['id'])->fetchColumn();
check('reset abandons the attempt and restores the starting board with zero moves',
    $code===200&&$r['data']['board']===$four['initial']&&$r['data']['moves']===0&&$status==='abandoned',json_encode($r));

// Hub-style route names behave like api/scores.php
[$code,$r]=$b->get('scores_list',['mode'=>'Snowfall','size'=>3,'tier'=>'Easy','assisted'=>0]);
check('GET api/scores_list.php alias lists the same run',$code===200&&in_array($run['id'],array_column($r['data']['entries'],'runId'),true));
[$code,$r]=$a->api('scores_save',['runId'=>$run['id']]);
check('POST api/scores_save.php alias returns the stored result',$code===200&&$r['data']===$first['data']);
[$code]=$a->raw('GET','api/scores_save.php');
check('GET on the save alias is rejected (405)',$code===405,"$code");
if (is_file(__DIR__.'/api_more.php')) require __DIR__.'/api_more.php';
echo "\n$passed passed, $failed failed\n";
exit($failed?1:0);
