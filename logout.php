
<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";

$db = (new Database())->connect();

$auth = new Auth($db);
$auth->logout();

header("Location: login.php");
exit;
