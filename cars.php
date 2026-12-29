
<?php

require_once "../config/database.php";
require_once "../classes/Car.php";
require_once "../classes/Auth.php";

$database = new Database();
$db = $database->connect();

$auth = new Auth($db);
$auth->requireLogin();

$car = new Car($db);

// CSRF token yaratish
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// POST so'rovlarini qayta ishlash
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        die("Xavfsizlik tekshiruvidan o'tilmadi!");
    }

    // Avtomobil qo'shish
    if (isset($_POST['add_car'])) {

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

            $car->create($data);

            header("Location: cars.php?added=1");
            exit;
        }
    }

    // Avtomobilni o'chirish
    if (isset($_POST['delete_car'])) {

        $id = filter_var(
            $_POST['car_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($id && $id > 0) {

            try {

                $car->delete($id);

                header("Location: cars.php?deleted=1");
                exit;

            } catch (PDOException $e) {

                $message = "Avtomobilni o'chirib bo'lmadi!";
            }

        } else {

            $message = "Avtomobil ID noto'g'ri!";
        }
    }
}

// Xabarlar
if (isset($_GET['added'])) {
    $message = "Avtomobil muvaffaqiyatli qo'shildi!";
}

if (isset($_GET['deleted'])) {
    $message = "Avtomobil o'chirildi!";
}

if (isset($_GET['updated'])) {
    $message = "Avtomobil ma'lumotlari yangilandi!";
}

// Avtomobillarni olish
$cars = $car->getAll();

?>

<!DOCTYPE html>
<html lang="uz">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AVTO IJARA — Admin</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #101827;
    color: white;
    padding: 30px;
    margin: 0;
}

.container {
    max-width: 900px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.logout {
    background: #dc2626;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 7px;
}

.bookings-link {
    display: inline-block;
    background: #2563eb;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 7px;
}

input, textarea {
    display: block;
    width: 100%;
    padding: 13px;
    margin: 12px 0;
    border: 1px solid #334155;
    border-radius: 7px;
    background: #1e293b;
    color: white;
}

button {
    padding: 12px 20px;
    background: #16a34a;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

button:hover,
.bookings-link:hover,
.logout:hover,
.edit:hover {
    opacity: 0.85;
}

.car {
    background: #1e293b;
    padding: 20px;
    margin: 15px 0;
    border-radius: 10px;
}

.delete {
    background: #dc2626;
    color: white;
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.edit {
    display: inline-block;
    background: #2563eb;
    color: white;
    padding: 9px 13px;
    border-radius: 6px;
    text-decoration: none;
    margin-bottom: 12px;
}

.message {
    background: #14532d;
    padding: 12px;
    border-radius: 7px;
    margin: 15px 0;
}

hr {
    border: 1px solid #334155;
    margin: 30px 0;
}

.empty {
    background: #1e293b;
    padding: 20px;
    border-radius: 10px;
    color: #cbd5e1;
}

</style>

</head>

<body>

<div class="container">

    <!-- ADMIN HEADER -->

    <div class="header">

        <div>

            <h1>AVTO IJARA — Admin</h1>

            <p>
                Xush kelibsiz,
                <?= htmlspecialchars($_SESSION['admin_username']) ?>!
            </p>

        </div>

        <div class="header-actions">

            <a href="bookings.php" class="bookings-link">
                Buyurtmalar
            </a>

            <a href="logout.php" class="logout">
                Chiqish
            </a>

        </div>

    </div>


    <!-- XABARLAR -->

    <?php if ($message !== ''): ?>

        <div class="message">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <!-- AVTOMOBIL QO'SHISH -->

    <h2>Avtomobil qo'shish</h2>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <input type="hidden" name="add_car" value="1">

        <input
            name="name"
            placeholder="Avtomobil nomi"
            maxlength="100"
            required
        >

        <input
            name="brand"
            placeholder="Marka"
            maxlength="100"
            required
        >

        <input
            name="daily_price"
            type="number"
            min="1"
            step="0.01"
            placeholder="Kunlik narx"
            required
        >

        <input
            name="image"
            placeholder="Rasm manzili"
            maxlength="255"
        >

        <textarea
            name="description"
            placeholder="Avtomobil haqida ma'lumot"
        ></textarea>

        <button type="submit">
            Avtomobil qo'shish
        </button>

    </form>


    <hr>


    <!-- AVTOMOBILLAR RO'YXATI -->

    <h2>Avtomobillar ro'yxati</h2>

    <?php if (count($cars) === 0): ?>

        <div class="empty">
            Hozircha avtomobillar mavjud emas.
        </div>

    <?php else: ?>

        <?php foreach ($cars as $item): ?>

            <div class="car">

                <h3>
                    <?= htmlspecialchars($item['name']) ?>
                </h3>

                <p>
                    Marka:
                    <?= htmlspecialchars($item['brand']) ?>
                </p>

                <p>
                    Narxi:
                    <?= number_format($item['daily_price']) ?> so'm
                </p>

                <!-- TAHRIRLASH -->

                <a
                    href="edit_car.php?id=<?= (int)$item['id'] ?>"
                    class="edit"
                >
                    Tahrirlash
                </a>


                <!-- O'CHIRISH -->

                <form
                    method="POST"
                    onsubmit="return confirm('O‘chirishni tasdiqlaysizmi?')"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="delete_car"
                        value="1"
                    >

                    <input
                        type="hidden"
                        name="car_id"
                        value="<?= (int)$item['id'] ?>"
                    >

                    <button type="submit" class="delete">
                        O'chirish
                    </button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>

</html>
