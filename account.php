<?php
require 'includes/session.php';
if (!$uid) go('index.php');
$message='';
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        checkForm();
        $name=trim((string)($_POST['name']??''));
        if (preg_match('/^.{1,50}$/uD',$name)) {
            query('UPDATE profiles SET display_name=?,private_profile=? WHERE user_id=?',$name,(int)isset($_POST['private']),$uid);
            $message='Profile saved.';
        } else $message='Enter a name of up to 50 characters.';
    }
    $profile=row('SELECT * FROM profiles WHERE user_id=?',$uid);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Account service unavailable.');
}
page('Profile');
?>
<main class="card narrow"><h1>Profile</h1>
<form method="post">
<input type="hidden" name="csrf" value="<?= $csrf ?>">
<label>Display name<input name="name" maxlength="50" required value="<?= h($profile['display_name']) ?>"></label>
<label><input type="checkbox" name="private" <?= $profile['private_profile']?'checked':'' ?>> Private profile</label>
<button class="primary">Save profile</button><p role="status"><?= h($message) ?></p>
</form></main>
