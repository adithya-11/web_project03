<?php
// Three-Run Effort Estimate (proposal §3.7).
//   E = 0.5 × seconds/time par + 0.5 × moves/move par + 0.25 × assists
//   estimate = (1·E_oldest + 2·E_middle + 3·E_newest) / 6 over the latest three eligible completions in one size
//   estimate < 0.80 → one tier harder; > 1.25 → one tier easier; otherwise keep. Clamp to Easy..Hard.
// Pars v1 are provisional: move par = 1.5 × mean recorded shuffle-path length (200 seeds per cell,
// tests/evaluate.php), time par = 1.2 s per par move. Recalibrate with pilot runs and bump the version.
const PAR_VERSION='v1';
const PARS=[
    3=>['Easy'=>[12,15],'Normal'=>[30,36],'Hard'=>[60,72]],
    4=>['Easy'=>[20,24],'Normal'=>[50,60],'Hard'=>[99,119]],
    6=>['Easy'=>[43,52],'Normal'=>[105,126],'Hard'=>[209,251]],
    8=>['Easy'=>[74,89],'Normal'=>[180,216],'Hard'=>[359,431]],
    10=>['Easy'=>[113,136],'Normal'=>[277,332],'Hard'=>[548,657]],
];
const TIER_ORDER=['Easy','Normal','Hard'];
const LOWER=0.80, UPPER=1.25;

function effort(float $seconds,int $moves,int $assists,int $size,string $tier): float {
    [$movePar,$timePar]=PARS[$size][$tier];
    return 0.5*$seconds/$timePar+0.5*$moves/$movePar+0.25*$assists;
}
// The only source of adaptation input. Eligibility lives in this WHERE clause:
// completed, individual (not collaborative), owned by the player, same board size.
// Abandoned and active sessions never appear, whatever happened on screen.
function recentEfforts(int $uid,int $size,int $limit=3): array {
    return query("SELECT h.run_id,h.difficulty,h.effort,h.created_at
        FROM skill_history h JOIN game_sessions g ON g.id=h.run_id
        WHERE h.user_id=? AND h.size=? AND g.status='completed' AND g.kind<>'collab'
        ORDER BY h.created_at DESC,h.run_id DESC LIMIT $limit",$uid,$size)->fetchAll();
}
function weighted(array $efforts): float {
    // $efforts newest first → weights 3,2,1
    return (3*$efforts[0]+2*$efforts[1]+1*$efforts[2])/6;
}
function decide(string $previous,float $estimate): array {
    $i=array_search($previous,TIER_ORDER,true);
    if ($estimate<LOWER) return [TIER_ORDER[min(2,$i+1)],$i===2?'already at Hard':'below '.LOWER.', one tier harder'];
    if ($estimate>UPPER) return [TIER_ORDER[max(0,$i-1)],$i===0?'already at Easy':'above '.UPPER.', one tier easier'];
    return [$previous,'within '.LOWER.'–'.UPPER.', same tier'];
}
function recommend(int $uid,int $size): array {
    $rows=recentEfforts($uid,$size);
    $inputs=array_map(fn($r)=>['run'=>(int)$r['run_id'],'tier'=>$r['difficulty'],'effort'=>round((float)$r['effort'],3)],$rows);
    if (count($rows)<3) {
        return ['tier'=>'Normal','estimate'=>null,'sample'=>count($rows),'inputs'=>$inputs,
            'reason'=>'Cold start: '.count($rows).' of 3 completed '.$size.'×'.$size.' runs recorded, so Normal.'];
    }
    $estimate=weighted(array_map(fn($r)=>(float)$r['effort'],$rows));
    [$tier,$why]=decide($rows[0]['difficulty'],$estimate);
    return ['tier'=>$tier,'estimate'=>round($estimate,3),'sample'=>3,'inputs'=>$inputs,
        'reason'=>sprintf('Efforts %s (oldest→newest, weights 1·2·3) give %.3f after the last %s run: %s.',
            implode(', ',array_map(fn($r)=>number_format((float)$r['effort'],2),array_reverse($rows))),$estimate,$rows[0]['difficulty'],$why)];
}
// Called once, inside the completion transaction, for eligible runs only.
function recordSkill(int $uid,array $s): array {
    $seconds=$s['ms']/1000;
    $assists=$s['hints']+$s['previews'];
    $e=effort($seconds,$s['moves'],$assists,$s['size'],$s['tier']);
    [$movePar,$timePar]=PARS[$s['size']][$s['tier']];
    $inputs=['seconds'=>round($seconds,3),'moves'=>$s['moves'],'assists'=>$assists,'movePar'=>$movePar,'timePar'=>$timePar];
    query('INSERT INTO skill_history(run_id,user_id,size,difficulty,seconds,moves,assists,effort,par_version,inputs,recommendation,reason)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',$s['id'],$uid,$s['size'],$s['tier'],$seconds,$s['moves'],$assists,$e,PAR_VERSION,
        json_encode($inputs),'Normal','pending');
    $next=recommend($uid,$s['size']);
    $inputs['window']=$next['inputs'];
    query('UPDATE skill_history SET estimate=?,recommendation=?,reason=?,inputs=? WHERE run_id=?',
        $next['estimate'],$next['tier'],mb_substr($next['reason'],0,255),json_encode($inputs),$s['id']);
    return ['effort'=>round($e,3),'tier'=>$next['tier'],'estimate'=>$next['estimate'],'sample'=>$next['sample'],'reason'=>$next['reason']];
}
