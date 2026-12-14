<?php
// Alias with the hub sample's route name: POST api/scores_save.php {actionId, runId}
// Same contract as POST api/scores.php (server derives every ranked field from the run).
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    header('Content-Type: application/json');
    http_response_code(405);
    exit(json_encode(['error'=>['code'=>405,'message'=>'POST required.','snapshot'=>null]]));
}
require __DIR__.'/scores.php';
