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
page($title);
?>
<main class="card narrow">
<small>SANTA’S WORKSHOP</small><h1><?= $title ?></h1>
<form method="post">
<input type="hidden" name="csrf" value="<?= $csrf ?>">
<label>Username<input name="username" autocomplete="username" required maxlength="32"></label>
<label>Password<input type="password" name="password" autocomplete="<?= $register?'new':'current' ?>-password" minlength="8" maxlength="72" required></label>
<p role="alert"><?= h($error) ?></p>
<button class="primary"><?= $title ?></button>
</form>
<p><a href="<?= $register?'index.php':'?register' ?>"><?= $register?'Already registered? Sign in':'Create an account' ?></a></p>
</main>
