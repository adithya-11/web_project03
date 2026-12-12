<?php
require 'includes/session.php';
if (!$uid) go('index.php');
page('Workshop');
echo "<script>document.body.dataset.player='$uid'</script>";
if (is_file('includes/board.php')) require 'includes/board.php';
else echo '<main class="card narrow"><h1>Welcome to the Workshop</h1><a href="account.php">Edit profile</a></main>';
