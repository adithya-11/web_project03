<?php
require_once __DIR__.'/db.php';
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_name('WinterWorkshop');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
if (time()-($_SESSION['activity']??time())>1800) {
    $_SESSION=[];
    session_regenerate_id(true);
}
$_SESSION['activity']=time();
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
$uid=$_SESSION['uid']??null;
function h($s) {
    return htmlspecialchars($s,ENT_QUOTES,'UTF-8');
}
function go($url) {
    header("Location: $url",true,303);
    exit;
}
function checkForm() {
    if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) {
        http_response_code(403);
        exit('Refresh the page and try again.');
    }
}
function page($title) {
    global $csrf;
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf" content="'.$csrf.'"><title>'.$title.' · Winter Workshop</title><link rel="stylesheet" href="css/base.css"><body data-player="'.(int)($_SESSION['uid']??0).'"><header><strong>❄ Winter Workshop</strong>';
    if (isset($_SESSION['uid'])) {
        $links=['workshop.php'=>'Play','story.php'=>'Story','progress.php'=>'Progress','leaderboard.php'=>'Rankings','social.php'=>'Friends','account.php'=>'Account'];
        $here=basename($_SERVER['SCRIPT_NAME']);
        echo '<nav aria-label="Main">';
        foreach ($links as $href=>$label) echo '<a href="'.$href.'"'.($href===$here?' aria-current="page"':'').'>'.$label.'</a>';
        echo '<form method="post" action="index.php"><input type="hidden" name="csrf" value="'.$csrf.'"><button name="action" value="logout">Sign out</button></form></nav>';
    }
    echo '</header>';
}
