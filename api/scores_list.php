<?php
// Alias with the hub sample's route name: GET api/scores_list.php?mode=&size=&tier=&assisted=
// Same contract as GET api/scores.php.
if ($_SERVER['REQUEST_METHOD']!=='GET') {
    header('Content-Type: application/json');
    http_response_code(405);
    exit(json_encode(['error'=>['code'=>405,'message'=>'GET required.','snapshot'=>null]]));
}
require __DIR__.'/scores.php';
