<?php
function validateAndApplyMove(array $board,int $size,int $tile): ?array {
    $blank=array_search(0,$board,true);
    $i=array_search($tile,$board,true);
    if (!$tile || $i===false || abs($blank%$size-$i%$size)+abs(intdiv($blank,$size)-intdiv($i,$size))!==1) return null;
    $board[$blank]=$tile;
    $board[$i]=0;
    return $board;
}
function generatePuzzle(int $n,string $tier,int $seed): array {
    $board=array_merge(range(1,$n*$n-1),[0]);
    $goal=$board;
    $path=[];
    $previous=-1;
    $budget=$n*['Easy'=>2,'Normal'=>5,'Hard'=>10][$tier];
    while ($budget-->0 || $board===$goal) {
        $z=array_search(0,$board,true);
        $choices=[];
        foreach ($board as $i=>$tile) {
            if ($i===$z || ($i%$n!==$z%$n && intdiv($i,$n)!==intdiv($z,$n))) continue;
            if ($previous>=0 && ($i<=>$z)===($previous<=>$z) && ($i%$n===$z%$n)===($previous%$n===$z%$n)) continue;
            $choices[]=$i;
        }
        $seed=($seed*48271)%2147483647;
        $dest=$choices[$seed%count($choices)];
        $step=($dest<=>$z)*($dest%$n===$z%$n?$n:1);
        for ($i=$z;$i!==$dest;$i+=$step) {
            $previous=$i;
            $tile=$board[$i+$step];
            $path[]=$tile;
            $board=validateAndApplyMove($board,$n,$tile);
        }
    }
    $distance=0;
    foreach ($board as $i=>$t) if ($t) $distance+=abs($i%$n-($t-1)%$n)+abs(intdiv($i,$n)-intdiv($t-1,$n));
    return [json_encode($board),json_encode(array_reverse($path)),$distance];
}
