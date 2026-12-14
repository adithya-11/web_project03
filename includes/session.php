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
// Shared page shell. Saved preferences are applied on the server so every page opens in the
// player's palette, contrast and motion setting without a flash; the 3D backdrop is decoration only.
function page($title,$variant='ambient') {
    global $csrf;
    $prefs=[];
    if (isset($_SESSION['uid'])) {
        try { $prefs=json_decode((string)query('SELECT settings FROM preferences WHERE user_id=?',$_SESSION['uid'])->fetchColumn(),true)?:[]; }
        catch (Throwable $e) { $prefs=[]; }
    }
    $palette=in_array($prefs['palette']??'',['Day','Night','Aurora'],true)?$prefs['palette']:'';
    $high=!empty($prefs['contrast']);
    $motion=($prefs['motion']??true)?'on':'off';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<meta name="csrf" content="'.$csrf.'"><meta name="color-scheme" content="dark light"><title>'.h($title).' · Winter Workshop</title>'
        .'<link rel="stylesheet" href="css/base.css"><link rel="stylesheet" href="css/winter.css">'
        .'<body data-player="'.(int)($_SESSION['uid']??0).'" data-motion="'.$motion.'" data-scene="Snowfall"'.($palette?' data-palette="'.$palette.'"':'').($high?' class="high"':'').'>'
        .'<script>(()=>{const b=document.body;if(!b.dataset.palette){const h=new Date().getHours();b.dataset.palette=h>=7&&h<18?"Day":"Night"}'
        .'const i=['.json_encode(array_search($prefs['accent']??'Gold',['Gold','Mint','Rose'],true)?:0).'][0];'
        .'b.style.setProperty("--accent",(b.dataset.palette==="Day"?["#805000","#006054","#98265a"]:["#ffdc91","#84f7d4","#ffb2cd"])[i])})()</script>'
        .'<a class="skip" href="#content">Skip to content</a>'
        .'<canvas id="winter3d" data-variant="'.h($variant).'" aria-hidden="true"></canvas><script type="module" src="js/winter3d.js"></script>'
        .'<header class="site"><a class="brand" href="'.(isset($_SESSION['uid'])?'workshop.php':'index.php').'"><span aria-hidden="true">❄</span> Winter Workshop</a>';
    if (isset($_SESSION['uid'])) {
        $links=['workshop.php'=>'Play','story.php'=>'Story','progress.php'=>'Progress','leaderboard.php'=>'Rankings','social.php'=>'Friends','team.php'=>'Team','account.php'=>'Account'];
        $here=basename($_SERVER['SCRIPT_NAME']);
        echo '<nav aria-label="Main">';
        foreach ($links as $href=>$label) echo '<a href="'.$href.'"'.($href===$here?' aria-current="page"':'').'>'.$label.'</a>';
        echo '<form method="post" action="index.php"><input type="hidden" name="csrf" value="'.$csrf.'"><button name="action" value="logout">Sign out</button></form></nav>';
    }
    echo '</header><div id="content" tabindex="-1"></div>';
}
