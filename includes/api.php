<?php
require_once __DIR__.'/session.php';
require_once __DIR__.'/puzzle.php';
if (is_file(__DIR__.'/magic.php')) require_once __DIR__.'/magic.php';
require_once __DIR__.'/complete.php';
header('Content-Type: application/json');
$GLOBALS['started']=hrtime(true);
function reject($status,$message,$snapshot=null) {
    if (isset($GLOBALS['locked']) && db()->inTransaction()) db()->rollBack();
    http_response_code($status);
    echo json_encode(['error'=>['code'=>$status,'message'=>$message,'snapshot'=>$snapshot]]);
    timing($status);
    exit;
}
function ensure($condition,$message='Invalid request.') {
    if (!$condition) reject(422,$message);
}
// System analytics: one row per API request with route, status and server time.
// Written after the transaction so a failed request never rolls back its own measurement.
function timing($status) {
    global $uid;
    try {
        $ms=round((hrtime(true)-$GLOBALS['started'])/1e6,2);
        $route=basename($_SERVER['SCRIPT_NAME']??'cli','.php');
        query("INSERT INTO analytics_events(user_id,event_type,payload) VALUES(?,'api',?)",
            $uid,json_encode(['route'=>$route,'status'=>$status,'ms'=>$ms]));
    } catch (Throwable $e) {
    }
}
function serve(callable $handler) {
    global $uid,$csrf;
    if (!$uid) reject(401,'Please sign in again.');
    if ($_SERVER['REQUEST_METHOD']!=='POST') reject(405,'POST required.');
    if (!hash_equals($csrf,$_SERVER['HTTP_X_CSRF_TOKEN']??'')) reject(403,'Refresh and try again.');
    try {
        $input=json_decode(file_get_contents('php://input'),true,16,JSON_THROW_ON_ERROR);
        ensure(is_array($input));
        $id=$input['actionId']??null;
        ensure(is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id));
        $result=transaction(function() use ($uid,$handler,$input) {
            $GLOBALS['locked']=true;
            query('SELECT id FROM users WHERE id=? FOR UPDATE',$uid);
            return $handler($uid,$input);
        });
        unset($GLOBALS['locked']);
        if (isset($result['id'],$result['puzzleId'])) $_SESSION['run']=$result['id'];
        echo json_encode(['data'=>$result]);
        timing(200);
    } catch (JsonException $e) {
        reject(400,'Invalid JSON.');
    } catch (PDOException $e) {
        // 23000 = a unique or foreign-key constraint refused the write (for example two racing duplicates).
        if ($e->getCode()==='23000') reject(409,'That was already recorded.');
        reject(503,'Database unavailable.');
    } catch (Throwable $e) {
        reject(500,'Unable to process request.');
    }
}
// Read-only endpoints: GET, signed-in session, no CSRF token needed because nothing changes.
function serveGet(callable $handler) {
    global $uid;
    if (!$uid) reject(401,'Please sign in again.');
    try {
        echo json_encode(['data'=>$handler($uid,$_GET)]);
        timing(200);
    } catch (PDOException $e) {
        reject(503,'Database unavailable.');
    } catch (Throwable $e) {
        reject(500,'Unable to process request.');
    }
}
function snapshot($uid,$id) {
    ensure(is_int($id)&&$id>0);
    $s=row("SELECT g.id,g.puzzle_id AS puzzleId,g.user_id AS owner,g.kind,g.chapter,g.adaptive,g.reason,g.board,g.revision,g.moves,g.status,g.hints,g.previews,g.spent,
        p.size,p.mode,p.difficulty AS tier,p.initial_board AS initial,
        COALESCE(TIMESTAMPDIFF(MICROSECOND,g.started_at,COALESCE(g.ended_at,NOW(3))) DIV 1000,0) AS ms
        FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id
        WHERE g.id=? AND (g.user_id=? OR EXISTS(SELECT 1 FROM collaboration_members m WHERE m.run_id=g.id AND m.user_id=?)) FOR UPDATE",$id,$uid,$uid);
    if (!$s) reject(403,'Run unavailable.');
    foreach (['board','initial'] as $k) $s[$k]=json_decode($s[$k],true);
    foreach (['id','puzzleId','owner','size','revision','moves','hints','previews','spent','ms'] as $k) $s[$k]=(int)$s[$k];
    $s['adaptive']=(bool)$s['adaptive'];
    if ($s['kind']==='collab') {
        $s['members']=array_column(query('SELECT p.display_name FROM collaboration_members m JOIN profiles p USING(user_id)
            WHERE m.run_id=? ORDER BY m.user_id=? DESC,m.joined_at',$id,$uid)->fetchAll(),'display_name');
    }
    if (function_exists('limits')) $s+=limits($s,$uid);
    return $s;
}
function currentRevision($s,$input) {
    if ($s['revision']!==($input['revision']??null)) reject(409,'Board changed. Latest state loaded.',$s);
}
