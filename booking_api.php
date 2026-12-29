```php
<?php

require_once "config/database.php";

$database = new Database();
$db = $database->connect();

$booking = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $bookingId = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);

    if (!$bookingId || $bookingId < 1) {
        $error = "Buyurtma raqami noto'g'ri!";
    } else {

        $sql = "
            SELECT
                b.id,
                b.start_date,
                b.end_date,
                b.days,
                b.daily_price,
                b.total_price,
                b.status,
                a.name AS car_name,
                a.brand
            FROM bookings b
            INNER JOIN automobiles a
                ON b.automobile_id = a.id
            WHERE b.id = :id
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute(["id" => $bookingId]);

        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            $error = "Bunday buyurtma topilmadi!";
        }
    }
}

$statuses = [
    "pending" => "Kutilmoqda",
    "confirmed" => "Tasdiqlangan",
    "rejected" => "Rad etilgan",
    "completed" => "Yakunlangan"
];

$status = $booking
    ? ($statuses[$booking["status"]] ?? "Noma'lum")
    : "";

?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buyurtmani tekshirish | AVTO IJARA</title>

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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 520px;
            background: #151f32;
            border: 1px solid #26344d;
            border-radius: 16px;
            padding: 30px;
        }

        h1 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #94a3b8;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        input {
            width: 100%;
            padding: 14px;
            background: #0b1120;
            border: 1px solid #334155;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            margin-bottom: 14px;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            background: #451a1a;
            color: #fca5a5;
            padding: 13px;
            border-radius: 8px;
            margin-top: 18px;
        }

        .result {
            margin-top: 25px;
            padding: 20px;
            background: #0b1120;
            border: 1px solid #334155;
            border-radius: 10px;
        }

        .result h2 {
            font-size: 20px;
            margin-bottom: 18px;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #26344d;
        }

        .item span:first-child {
            color: #94a3b8;
        }

        .item strong {
            text-align: right;
        }

        .status {
            margin-top: 18px;
            padding: 14px;
            border-radius: 8px;
            background: #1e3a5f;
            text-align: center;
            font-weight: bold;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #60a5fa;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>AVTO IJARA</h1>

    <p class="subtitle">
        Buyurtmangiz holatini bilish uchun buyurtma raqamini kiriting.
    </p>

    <form method="POST">

        <input
            type="number"
            name="booking_id"
            placeholder="Masalan: 1"
            min="1"
            required
        >

        <button type="submit">
            Buyurtmani tekshirish
        </button>

    </form>

    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($booking): ?>

        <div class="result">

            <h2>
                Buyurtma #<?= (int)$booking["id"] ?>
            </h2>

            <div class="item">
                <span>Avtomobil</span>
                <strong>
                    <?= htmlspecialchars($booking["brand"] . " " . $booking["car_name"]) ?>
                </strong>
            </div>

            <div class="item">
                <span>Boshlanish</span>
                <strong><?= htmlspecialchars($booking["start_date"]) ?></strong>
            </div>

            <div class="item">
                <span>Tugash</span>
                <strong><?= htmlspecialchars($booking["end_date"]) ?></strong>
            </div>

            <div class="item">
                <span>Kunlar</span>
                <strong><?= (int)$booking["days"] ?> kun</strong>
            </div>

            <div class="item">
                <span>Kunlik narx</span>
                <strong>
                    <?= number_format((float)$booking["daily_price"], 0, ".", " ") ?> so'm
                </strong>
            </div>

            <div class="item">
                <span>Jami to'lov</span>
                <strong>
                    <?= number_format((float)$booking["total_price"], 0, ".", " ") ?> so'm
                </strong>
            </div>

            <div class="status">
                Holati: <?= htmlspecialchars($status) ?>
            </div>

        </div>

    <?php endif; ?>

    <a class="back" href="index.php">
        ← Bosh sahifaga qaytish
    </a>

</div>

</body>
</html>
```