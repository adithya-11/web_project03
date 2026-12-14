<?php
// Friends, gift sharing, challenges and collaborative solving.  BASE=... php tests/social_test.php
require __DIR__.'/lib.php';
$tag=substr(bin2hex(random_bytes(3)),0,6);
[$a,$b,$c]=[new Client("sa_$tag"),new Client("sb_$tag"),new Client("sc_$tag")];
foreach ([$a,$b,$c] as $p) $p->register();
$id=fn($cl)=>(int)query('SELECT id FROM users WHERE username=?',$cl->name)->fetchColumn();
[$A,$B,$C]=[$id($a),$id($b),$id($c)];
$s=fn($cl,$body)=>$cl->api('social',$body);

// Friendships
[$code]=$s($a,['type'=>'request','username'=>$a->name]);           check('cannot friend yourself (422)',$code===422);
[$code]=$s($a,['type'=>'request','username'=>'nobody_'.$tag]);      check('unknown username (404)',$code===404);
[$code,$r]=$s($a,['type'=>'request','username'=>$b->name]);         check('A sends B a request',$code===200&&$r['data']['status']==='pending');
[$code]=$s($a,['type'=>'request','username'=>$b->name]);            check('duplicate request rejected (409)',$code===409);
[$code,$r]=$s($b,['type'=>'request','username'=>$a->name]);         check('B asking back accepts the waiting request',$code===200&&$r['data']['status']==='accepted');
check('one friendship row for the pair',(int)query('SELECT COUNT(*) FROM friendships WHERE pair_low=LEAST(?,?) AND pair_high=GREATEST(?,?)',$A,$B,$A,$B)->fetchColumn()===1);
$s($c,['type'=>'request','username'=>$a->name]);
[$code]=$s($a,['type'=>'respond','userId'=>$C,'accept'=>false]);    check('A declines C',$code===200&&!row('SELECT 1 FROM friendships WHERE sender=? AND recipient=?',$C,$A));

// Gifts: earn, share, compare
[,$r]=$a->api('runs',['type'=>'start','size'=>3,'mode'=>'Snowfall','tier'=>'Easy']);
[,$done]=$a->solve($r['data']);
$runA=$done['data'];
$gift=(int)query("SELECT id FROM gifts WHERE user_id=? AND badge='first-solve'",$A)->fetchColumn();
check('A earned First Light',$gift>0);
[$code]=$s($a,['type'=>'share','giftId'=>$gift,'friendId'=>$B]);   check('sharing a private gift rejected (409)',$code===409);
[$code]=$s($b,['type'=>'share','giftId'=>$gift,'friendId'=>$A]);   check("sharing someone else's gift rejected (403)",$code===403);
[$code]=$s($b,['type'=>'visibility','giftId'=>$gift,'private'=>false]); check("changing someone else's gift rejected (403)",$code===403);
$s($a,['type'=>'visibility','giftId'=>$gift,'private'=>false]);
[$code]=$s($a,['type'=>'share','giftId'=>$gift,'friendId'=>$C]);   check('sharing with a non-friend rejected (403)',$code===403);
[$code,$r]=$s($a,['type'=>'share','giftId'=>$gift,'friendId'=>$B]); check('A shares First Light with B',$code===200&&$r['data']['status']==='shared');
[$code,$r]=$s($a,['type'=>'share','giftId'=>$gift,'friendId'=>$B]); check('second share is a no-op, one share row',$r['data']['status']==='already shared'&&(int)query('SELECT COUNT(*) FROM gift_shares WHERE gift_id=?',$gift)->fetchColumn()===1);
[,$page]=$b->page('social.php');
check("B's Friends page compares and lists the shared gift",str_contains($page,'shared with you')&&str_contains($page,'from '.$a->name));

// Challenge
[$code]=$s($a,['type'=>'challenge','friendId'=>$B,'runId'=>$runA['id']]); check('A challenges B with a finished board',$code===200);
[$code]=$s($a,['type'=>'challenge','friendId'=>$B,'runId'=>$runA['id']]); check('same challenge twice rejected (409)',$code===409);
$cid=(int)query('SELECT id FROM challenges WHERE sender=? AND recipient=?',$A,$B)->fetchColumn();
[$code]=$s($c,['type'=>'accept_challenge','challengeId'=>$cid]);   check('outsider cannot take the challenge (403)',$code===403);
[$code,$r]=$s($b,['type'=>'accept_challenge','challengeId'=>$cid]);
[,$run]=$b->api('runs',['type'=>'resume','runId'=>$r['data']['runId']]);
check('B plays the identical starting board',$code===200&&$run['data']['initial']===$runA['initial']&&$run['data']['kind']==='challenge');
[$code]=$s($b,['type'=>'accept_challenge','challengeId'=>$cid]);   check('accepting twice rejected (409)',$code===409);

// Collaborative board
[$code,$r]=$s($a,['type'=>'collab','friendId'=>$C,'size'=>3,'mode'=>'Aurora','tier'=>'Easy']); check('shared board with a non-friend rejected (403)',$code===403);
[$code,$r]=$s($a,['type'=>'collab','friendId'=>$B,'size'=>3,'mode'=>'Aurora','tier'=>'Easy']);
$shared=$r['data']['runId'];
[$code]=$s($b,['type'=>'join','runId'=>$shared]);                  check('B joins the shared board',$code===200);
[$code]=$s($c,['type'=>'join','runId'=>$shared]);                  check('outsider cannot join (403)',$code===403);
[,$snap]=$a->api('runs',['type'=>'sync','runId'=>$shared]);
$snap=$snap['data'];
$z=array_search(0,$snap['board'],true);
$t1=$snap['board'][$z%3?$z-1:$z+1];
$t2=$snap['board'][$z>=3?$z-3:$z+3];
// Fire both moves at revision 0 at the same moment.
$mh=curl_multi_init();$hs=[];
foreach ([[$a,$t1],[$b,$t2]] as [$cl,$tile]) {
    $h=curl_init("$base/api/actions.php");
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cl->jar,CURLOPT_POST=>true,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.$cl->csrf],
        CURLOPT_POSTFIELDS=>json_encode(['actionId'=>bin2hex(random_bytes(16)),'type'=>'slide','runId'=>$shared,'revision'=>0,'tile'=>$tile])]);
    curl_multi_add_handle($mh,$h);$hs[]=$h;
}
do { curl_multi_exec($mh,$running); curl_multi_select($mh); } while ($running);
$codes=array_map(fn($h)=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),$hs); sort($codes);
check('two moves from revision 0: one accepted, one conflict',$codes===[200,409],json_encode($codes));
check('exactly one move event at revision 1',(int)query('SELECT COUNT(*) FROM move_events WHERE run_id=? AND revision=1',$shared)->fetchColumn()===1);
[,$ra]=$a->api('runs',['type'=>'sync','runId'=>$shared]);
[,$rb]=$b->api('runs',['type'=>'sync','runId'=>$shared]);
check('both clients converge on the same board and revision',$ra['data']['board']===$rb['data']['board']&&$ra['data']['revision']===1);
[$code]=$c->api('actions',['type'=>'slide','runId'=>$shared,'revision'=>1,'tile'=>1]); check("outsider's move rejected (403)",$code===403);
[$code]=$b->api('runs',['type'=>'abandon','runId'=>$shared,'revision'=>1]);           check('partner cannot end the shared board (403)',$code===403);
// Finish it together: undo the accepted move, then replay the solution, alternating players.
$cur=$ra['data'];
$moved=(int)query('SELECT tile FROM move_events WHERE run_id=? AND revision=1',$shared)->fetchColumn();
$path=array_merge([$moved],json_decode(query('SELECT p.solution FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id WHERE g.id=?',$shared)->fetchColumn(),true));
foreach ($path as $i=>$tile) { [$code,$r]=($i%2?$b:$a)->api('actions',['type'=>'slide','runId'=>$shared,'revision'=>$cur['revision'],'tile'=>$tile]); if ($code!==200) break; $cur=$r['data']; }
check('two players complete the shared board',$cur['status']==='completed',json_encode($cur));
check('shared completion pays no Snowflake and adds no skill input',
    !row("SELECT 1 FROM magic_ledger WHERE run_id=?",$shared)&&!row('SELECT 1 FROM skill_history WHERE run_id=?',$shared));
[$code]=$a->api('scores',['runId'=>$shared]);                      check('shared boards are not ranked (422)',$code===422);
check('moves attributed to both players',(int)query('SELECT COUNT(DISTINCT user_id) FROM move_events WHERE run_id=? AND revision>0',$shared)->fetchColumn()===2);
echo "\n$passed passed, $failed failed\n";
exit($failed?1:0);
