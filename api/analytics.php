<?php
require '../includes/api.php';
// POST /api/analytics.php {actionId,type:'hint',label,ms,size}
// Client-measured hint search outcomes. Validated and bounded; never affects scores or rewards.
serve(function($uid,$input) {
    ensure(($input['type']??'')==='hint','Unknown analytics event.');
    $label=$input['label']??'';
    $ms=$input['ms']??null;
    $size=$input['size']??null;
    ensure(in_array($label,['A* hint','Greedy suggestion'],true),'Unknown hint outcome.');
    ensure(is_int($ms)&&$ms>=0&&$ms<=10000,'Hint time out of range.');
    ensure(in_array($size,[3,4,6,8,10],true),'Unknown size.');
    event($uid,'hint',['label'=>$label,'ms'=>$ms,'size'=>$size]);
    return ['recorded'=>true];
});
