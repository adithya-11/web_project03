<?php
require 'includes/session.php';
$register=isset($_GET['register']);
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkForm();
    if (($_POST['action']??'')==='logout') {
        $_SESSION=[];
        session_destroy();
        go('index.php');
    }
    $name=trim((string)($_POST['username']??''));
    $pass=(string)($_POST['password']??'');
    if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/D',$name) || strlen($pass)<8 || strlen($pass)>72 || str_contains($pass,"\0")) {
        $error='Use 3–32 letters, digits or underscores and an 8–72 byte password.';
    } else {
        try {
            if ($register) {
                $uid=transaction(function() use ($name,$pass) {
                    query('INSERT INTO users(username) VALUES(?)',$name);
                    $id=(int)db()->lastInsertId();
                    query('INSERT INTO auth_credentials VALUES(?,?)',$id,password_hash($pass,PASSWORD_DEFAULT));
                    query('INSERT INTO profiles(user_id,display_name) VALUES(?,?)',$id,$name);
                    query("INSERT INTO preferences VALUES(?,'{}')",$id);
                    return $id;
                });
            } else {
                $user=row('SELECT user_id,password_hash FROM auth_credentials JOIN users ON users.id=user_id WHERE username=?',$name);
                $uid=$user && password_verify($pass,$user['password_hash']) ? (int)$user['user_id'] : null;
            }
            if ($uid) {
                session_regenerate_id(true);
                $_SESSION=['uid'=>$uid,'activity'=>time()];
                go('workshop.php');
            }
            $error='Incorrect username or password.';
        } catch (PDOException $e) {
            $error=$e->getCode()==='23000'?'That username is taken.':'Sign-in service unavailable. Please retry.';
        }
    }
}
if (isset($_SESSION['uid'])) go('workshop.php');
$title=$register?'Create account':'Sign in';
page($title,'hero');
function letters($word,$offset,$class='') {
    $out='<span class="word'.($class?" $class":'').'">';
    foreach (mb_str_split($word) as $k=>$ch) $out.='<span class="ch" style="--i:'.($offset+$k).'">'.h($ch).'</span>';
    return $out.'</span>';
}
?>
<main class="hero">
<section aria-labelledby="hero-title">
<small class="eyebrow">SANTA’S WORKSHOP · CSC 6370 · PROJECT 3</small>
<h1 id="hero-title" aria-label="Winter Workshop"><span aria-hidden="true"><?= letters('Winter',0) ?> <?= letters('Workshop',7,'accent') ?></span></h1>
<p class="lede">Slide the tiles, restore three snowbound scenes and get the sleigh out on time. The workshop learns from every run you finish and picks your next challenge.</p>
<ul class="chips" aria-label="Highlights">
<li>3 illustrated scenes</li><li>3×3 to 10×10 boards</li><li>Adaptive difficulty</li><li>Branching story</li><li>Shared boards with friends</li>
</ul>
</section>
<section class="card" aria-labelledby="form-title">
<small><?= $register?'NEW HELPER':'WELCOME BACK' ?></small><h2 id="form-title"><?= $title ?></h2>
<form method="post">
<input type="hidden" name="csrf" value="<?= $csrf ?>">
<label>Username<input name="username" autocomplete="username" required maxlength="32" pattern="[A-Za-z0-9_]{3,32}" title="3–32 letters, digits or underscores"></label>
<label>Password<input type="password" name="password" autocomplete="<?= $register?'new':'current' ?>-password" minlength="8" maxlength="72" required></label>
<p role="alert"><?= h($error) ?></p>
<button class="primary" style="width:100%"><?= $title ?></button>
</form>
<p><a href="<?= $register?'index.php':'?register' ?>"><?= $register?'Already registered? Sign in':'New here? Create an account' ?></a></p>
</section>
<p class="scroll-hint" aria-hidden="true">SCROLL ↓</p>
</main>
<section class="showcase" aria-label="The three scenes">
<article class="card reveal"><div class="scene" style="background:linear-gradient(#101b48,#699dd2 60%,#ecdaef)"></div><h3>Snowfall</h3><p>Rebuild the village map so the delivery road reopens.</p></article>
<article class="card reveal"><div class="scene" style="background:linear-gradient(#0a1030,#1d6b70 45%,#38e2cd 62%,#b9d7f0)"></div><h3>Aurora</h3><p>Relight the mountain beacon under the northern lights.</p></article>
<article class="card reveal"><div class="scene" style="background:linear-gradient(#390e30,#aa393f 60%,#ffd27a)"></div><h3>Gift Glow</h3><p>Put the packing station back together for the final run.</p></article>
</section>
<script>
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.2})
document.querySelectorAll('.reveal').forEach(el=>io.observe(el))
</script>
