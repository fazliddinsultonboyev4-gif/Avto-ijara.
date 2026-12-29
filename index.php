```php
<?php
require_once "config/database.php";

$database = new Database();
$db = $database->connect();

$stmt = $db->query("
    SELECT id, name, brand, daily_price, image, description
    FROM automobiles
    WHERE status = 'available'
    ORDER BY id DESC
");

$cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AVTO IJARA — Avtomobil ijarasi</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #0b1120;
    color: #fff;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: auto;
}

header {
    border-bottom: 1px solid #26344d;
    padding: 22px 0;
}

.nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #60a5fa;
}

nav {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
}

nav a {
    color: #cbd5e1;
    text-decoration: none;
}

nav a:hover {
    color: #60a5fa;
}

.hero {
    padding: 90px 0;
    text-align: center;
}

.hero h1 {
    font-size: clamp(32px, 6vw, 55px);
    margin-bottom: 20px;
}

.hero h1 span {
    color: #60a5fa;
}

.hero p {
    color: #94a3b8;
    font-size: 18px;
    line-height: 1.7;
    max-width: 650px;
    margin: auto;
}

.actions {
    display: flex;
    justify-content: center;
    gap: 14px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 15px 24px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: bold;
}

.primary {
    background: #2563eb;
    color: white;
}

.secondary {
    background: #1e293b;
    color: white;
    border: 1px solid #334155;
}

.section {
    padding: 45px 0 75px;
}

.section-title {
    font-size: 30px;
    margin-bottom: 12px;
}

.section-description {
    color: #94a3b8;
    margin-bottom: 30px;
}

.cars {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 22px;
}

.car {
    background: #151f32;
    border: 1px solid #26344d;
    border-radius: 14px;
    overflow: hidden;
}

.car img {
    width: 100%;
    height: 190px;
    object-fit: cover;
    background: #1e293b;
}

.car-content {
    padding: 20px;
}

.car h3 {
    font-size: 21px;
    margin-bottom: 8px;
}

.brand {
    color: #94a3b8;
    margin-bottom: 15px;
}

.price {
    color: #60a5fa;
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 18px;
}

.car a {
    display: block;
    text-align: center;
    padding: 12px;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    text-decoration: none;
}

.empty {
    color: #94a3b8;
    padding: 25px;
    background: #151f32;
    border-radius: 10px;
}

footer {
    border-top: 1px solid #26344d;
    padding: 25px 0;
    text-align: center;
    color: #94a3b8;
}
</style>
</head>

<body>

<header>
    <div class="container nav">
        <div class="logo">AVTO IJARA</div>

        <nav>
            <a href="index.php">Bosh sahifa</a>
            <a href="#cars">Avtomobillar</a>
            <a href="booking.php">Buyurtma berish</a>
            <a href="check_booking.php">Buyurtmani tekshirish</a>
            <a href="admin/login.php">Admin</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="container">
        <h1>Safaringizni <span>biz bilan</span> boshlang</h1>

        <p>
            O'zingizga mos avtomobilni tanlang.
            Qulay narxlar va oddiy buyurtma berish tizimi
            orqali safaringizni rejalashtiring.
        </p>

        <div class="actions">
            <a href="#cars" class="btn primary">
                Avtomobillarni ko'rish
            </a>

            <a href="check_booking.php" class="btn secondary">
                Buyurtmani tekshirish
            </a>
        </div>
    </div>
</section>

<section class="section" id="cars">
    <div class="container">

        <h2 class="section-title">Bizning avtomobillar</h2>

        <p class="section-description">
            Mavjud avtomobillardan birini tanlang.
        </p>

        <div class="cars">

            <?php if (count($cars) > 0): ?>

                <?php foreach ($cars as $car): ?>

                    <div class="car">

                        <?php if (!empty($car["image"])): ?>
                            <img
                                src="<?= htmlspecialchars($car["image"]) ?>"
                                alt="<?= htmlspecialchars($car["name"]) ?>"
                            >
                        <?php else: ?>
                            <img
                                src="https://placehold.co/600x400/151f32/ffffff?text=AVTO+IJARA"
                                alt="Avtomobil rasmi"
                            >
                        <?php endif; ?>

                        <div class="car-content">

                            <h3>
                                <?= htmlspecialchars($car["name"]) ?>
                            </h3>

                            <p class="brand">
                                <?= htmlspecialchars($car["brand"]) ?>
                            </p>

                            <div class="price">
                                <?= number_format((float)$car["daily_price"], 0, ".", " ") ?>
                                so'm / kun
                            </div>

                            <a href="booking.php">
                                Buyurtma berish
                            </a>

                        </div>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    Hozircha mavjud avtomobillar yo'q.
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<footer>
    <div class="container">
        © <?= date("Y") ?> AVTO IJARA. Barcha huquqlar himoyalangan.
    </div>
</footer>

</body>
</html>
```