<?php
function limits($s,$uid) {
    $balance=query('SELECT COALESCE(SUM(amount),0) FROM magic_ledger WHERE user_id=?',$uid)->fetchColumn();
    return [
        'balance'=>(int)$balance,
        'freeHints'=>max(0,($s['tier']==='Easy'?2:1)-$s['hints']),
        'freePreviews'=>max(0,['Easy'=>2,'Normal'=>1,'Hard'=>0][$s['tier']]-$s['previews'])
    ];
}
// One Snowflake per eligible individual completion. The ledger's (run_id,action_id)
// primary key makes a replayed completion fail instead of paying twice.
function award($uid,$id) {
    query("INSERT INTO magic_ledger(run_id,action_id,user_id,amount) VALUES(?,'completion',?,1)",$id,$uid);
}
function spendAssist($uid,$s,$action,$key) {
    ensure(in_array($action,['hint','preview','extra','extend'],true));
    $cost=['hint'=>0,'preview'=>0,'extra'=>2,'extend'=>1][$action];
    $hint=in_array($action,['hint','extra'],true);
    if (!$cost) ensure(($hint?$s['freeHints']:$s['freePreviews'])>0,'Free allowance used.');
    if ($action==='extra') ensure(!$s['freeHints'],'Use your free hints first.');
    ensure($s['balance']>=$cost,'Not enough Snowflakes.');
    if ($cost) query('INSERT INTO magic_ledger(run_id,action_id,user_id,amount) VALUES(?,?,?,?)',$s['id'],$key,$uid,-$cost);
    query('UPDATE game_sessions SET hints=hints+?,previews=previews+?,spent=spent+?,revision=revision+1 WHERE id=?',
        (int)$hint,(int)!$hint,$cost,$s['id']);
}
