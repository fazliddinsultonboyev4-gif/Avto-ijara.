
<?php

require_once "config/database.php";
require_once "classes/Car.php";

$database = new Database();
$db = $database->connect();

$car = new Car($db);
$cars = $car->getAll();

echo "<h1>AVTO IJARA — Avtomobillar</h1>";

foreach ($cars as $item) {
    echo "<hr>";
    echo "<h2>" . htmlspecialchars($item['name']) . "</h2>";
    echo "<p>Marka: " . htmlspecialchars($item['brand']) . "</p>";
    echo "<p>Narxi: " . number_format($item['daily_price']) . " so'm</p>";
}
?>
