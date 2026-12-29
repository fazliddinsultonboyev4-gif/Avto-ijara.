
<?php

require_once "../config/database.php";
require_once "../classes/Car.php";
require_once "../classes/Auth.php";

$db = (new Database())->connect();

$auth = new Auth($db);
$auth->requireLogin();

$car = new Car($db);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Avtomobil ID noto'g'ri!");
}

$item = $car->getById($id);

if (!$item) {
    die("Avtomobil topilmadi!");
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        die("Xavfsizlik tekshiruvidan o'tilmadi!");
    }

    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'brand' => trim($_POST['brand'] ?? ''),
        'daily_price' => $_POST['daily_price'] ?? 0,
        'image' => trim($_POST['image'] ?? ''),
        'description' => trim($_POST['description'] ?? '')
    ];

    if (
        $data['name'] === '' ||
        $data['brand'] === '' ||
        !is_numeric($data['daily_price']) ||
        (float)$data['daily_price'] <= 0
    ) {
        $message = "Ma'lumotlarni to'g'ri kiriting!";
    } else {
        $car->update($id, $data);

        header("Location: cars.php?updated=1");
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Avtomobilni tahrirlash</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #101827;
    color: white;
    font-family: Arial, sans-serif;
}

.container {
    max-width: 650px;
    margin: auto;
    background: #1e293b;
    padding: 30px;
    border-radius: 14px;
}

input, textarea {
    width: 100%;
    padding: 13px;
    margin: 10px 0;
    border: 1px solid #475569;
    border-radius: 7px;
    background: #0f172a;
    color: white;
}

button, .back {
    display: inline-block;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    background: #16a34a;
    color: white;
    text-decoration: none;
    cursor: pointer;
}

.back {
    background: #475569;
    margin-left: 8px;
}

.message {
    color: #fca5a5;
}
</style>
</head>

<body>

<div class="container">

    <h1>Avtomobilni tahrirlash</h1>

    <?php if ($message): ?>
        <p class="message">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label>Avtomobil nomi</label>
        <input
            type="text"
            name="name"
            value="<?= htmlspecialchars($item['name']) ?>"
            required
        >

        <label>Marka</label>
        <input
            type="text"
            name="brand"
            value="<?= htmlspecialchars($item['brand']) ?>"
            required
        >

        <label>Kunlik narxi</label>
        <input
            type="number"
            name="daily_price"
            min="1"
            step="0.01"
            value="<?= htmlspecialchars($item['daily_price']) ?>"
            required
        >

        <label>Rasm manzili</label>
        <input
            type="text"
            name="image"
            value="<?= htmlspecialchars($item['image'] ?? '') ?>"
        >

        <label>Tavsif</label>
        <textarea name="description"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>

        <button type="submit">Saqlash</button>

        <a href="cars.php" class="back">Orqaga</a>

    </form>

</div>

</body>
</html>
