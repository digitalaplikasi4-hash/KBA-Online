<?php
// htdocs/kba_mobile/logout.php
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit;
?>