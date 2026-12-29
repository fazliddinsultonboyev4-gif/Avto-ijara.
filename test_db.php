
<?php

require_once "config/database.php";

$database = new Database();
$db = $database->connect();

if ($db) {
    echo "<h1>AVTO IJARA</h1>";
    echo "<h2>MySQL bilan aloqa muvaffaqiyatli!</h2>";
    echo "<p>PHP OOP backend ishlayapti.</p>";
}
?>
