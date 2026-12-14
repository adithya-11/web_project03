<?php
// php tests/engine_test.php — no database needed.
require __DIR__.'/../includes/puzzle.php';
$fail=0;
function ok($label,$cond) { global $fail; if (!$cond) $fail++; echo ($cond?'PASS ':'FAIL ').$label."\n"; }
foreach (json_decode(file_get_contents(__DIR__.'/fixtures/moves.json'),true)['cases'] as $c) {
    ok('move fixture: '.$c['name'],validateAndApplyMove($c['board'],$c['size'],$c['tile'])===$c['expect']);
}
// Every generated board is solvable: replaying the stored solution path reaches the goal,
// each step is a legal single slide, and the board stays a permutation of 0..n²-1.
foreach ([3,4,6,8,10] as $n) foreach (['Easy','Normal','Hard'] as $tier) {
    $good=true;
    for ($seed=1;$seed<=40;$seed++) {
        [$board,$path]=generatePuzzle($n,$tier,$seed*104729);
        $b=json_decode($board,true);
        $sorted=$b; sort($sorted);
        $good=$good && $sorted===range(0,$n*$n-1) && $b!==array_merge(range(1,$n*$n-1),[0]);
        foreach (json_decode($path,true) as $t) { $b=validateAndApplyMove($b,$n,$t); if ($b===null) { $good=false; break; } }
        $good=$good && $b===array_merge(range(1,$n*$n-1),[0]);
    }
    ok("generator {$n}×{$n} {$tier}: 40 seeds unsolved at start, solution replays to goal",$good);
}
[$a]=generatePuzzle(4,'Normal',777); [$b]=generatePuzzle(4,'Normal',777);
ok('same seed gives the same board',$a===$b);
echo $fail?"\n$fail failed\n":"\nall passed\n";
exit($fail?1:0);
