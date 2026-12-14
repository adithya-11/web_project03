<?php
// Measured comparisons for the Q12 D3 defense.  php tests/evaluate.php [--shuffle-only]
// 1. Shuffle strategy: row/column segment shuffle (shipped) vs fixed-count single slides, same seeds and budgets.
// 2. Predictor: Three-Run Effort Estimate vs constant Normal (E = 1.00) on stored completions, chronological,
//    each prediction uses only earlier completions of the same player and size.
require __DIR__.'/../includes/puzzle.php';
require __DIR__.'/../includes/adaptive.php';
function manhattan(array $b,int $n): int {
    $d=0;
    foreach ($b as $i=>$t) if ($t) $d+=abs($i%$n-($t-1)%$n)+abs(intdiv($i,$n)-intdiv($t-1,$n));
    return $d;
}
// Same LCG and budget as generatePuzzle(), but each step is one adjacent slide.
function singleSlides(int $n,string $tier,int $seed): array {
    $board=array_merge(range(1,$n*$n-1),[0]);
    $prev=-1;$swaps=0;
    $budget=$n*['Easy'=>2,'Normal'=>5,'Hard'=>10][$tier];
    while ($budget-->0 || manhattan($board,$n)===0) {
        $z=array_search(0,$board,true);
        $c=[];
        foreach ([$z-$n,$z+$n,$z%$n?$z-1:-1,$z%$n<$n-1?$z+1:-1] as $i) if ($i>=0&&$i<$n*$n&&$i!==$prev) $c[]=$i;
        $seed=($seed*48271)%2147483647;
        $i=$c[$seed%count($c)];
        $board=validateAndApplyMove($board,$n,$board[$i]);
        $prev=$z;$swaps++;
    }
    return [$board,$swaps];
}
printf("Shuffle comparison, 100 seeds per cell (seed k*7919), PHP %s\n",PHP_VERSION);
printf("%-10s %-7s | %-28s | %-28s\n",'board','tier','segment shuffle (shipped)','single slides (same budget)');
printf("%-10s %-7s | %8s %9s %9s | %8s %9s %9s\n",'','','swaps','manhattan','ms/board','swaps','manhattan','ms/board');
foreach ([3,4,6,8,10] as $n) foreach (['Easy','Normal','Hard'] as $tier) {
    $A=[0,0,0];$B=[0,0,0];
    for ($k=1;$k<=100;$k++) {
        $t=hrtime(true); [$b,$p]=generatePuzzle($n,$tier,$k*7919); $A[2]+=hrtime(true)-$t;
        $A[0]+=count(json_decode($p)); $A[1]+=json_decode($b,true)?manhattan(json_decode($b,true),$n):0;
        $t=hrtime(true); [$b2,$sw]=singleSlides($n,$tier,$k*7919); $B[2]+=hrtime(true)-$t;
        $B[0]+=$sw; $B[1]+=manhattan($b2,$n);
    }
    printf("%-10s %-7s | %8.1f %9.1f %9.3f | %8.1f %9.1f %9.3f\n","{$n}×{$n}",$tier,$A[0]/100,$A[1]/100,$A[2]/1e8,$B[0]/100,$B[1]/100,$B[2]/1e8);
}
if (in_array('--shuffle-only',$argv,true)) exit;
require __DIR__.'/../includes/db.php';
try {
    $rows=query('SELECT user_id,size,difficulty,effort FROM skill_history ORDER BY user_id,size,created_at,run_id')->fetchAll();
} catch (Throwable $e) { exit("\nPredictor comparison skipped: database unavailable.\n"); }
$series=[];
foreach ($rows as $r) $series[$r['user_id'].'-'.$r['size']][]=(float)$r['effort'];
$rule=[];$base=[];$sizes=[];
foreach ($series as $key=>$e) for ($i=3;$i<count($e);$i++) {
    $rule[]=abs(weighted([$e[$i-1],$e[$i-2],$e[$i-3]])-$e[$i]);
    $base[]=abs(1.0-$e[$i]);
    $sizes[explode('-',$key)[1]]=true;
}
$n=count($rule);
printf("\nPredictor comparison on %d stored completions (%d held-out predictions, sizes: %s)\n",count($rows),$n,$sizes?implode(',',array_keys($sizes)):'none');
if (!$n) exit("Not enough history yet: a prediction needs 3 earlier completions in the same size.\n");
printf("  Three-Run Effort Estimate  MAE %.3f\n  Constant Normal (1.00)     MAE %.3f\n",array_sum($rule)/$n,array_sum($base)/$n);
echo "  Caveat: pars v1 come from generator statistics, not pilot players; small or assisted samples limit accuracy.\n";
