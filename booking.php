```php
<?php

require_once "config/database.php";
require_once "classes/Car.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = (new Database())->connect();

$carModel = new Car($db);
$cars = $carModel->getAll();

if (empty($_SESSION['booking_csrf'])) {
    $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
}

$today = (new DateTime(
    'today',
    new DateTimeZone('Asia/Tashkent')
))->format('Y-m-d');

?>

<!DOCTYPE html>
<html lang="uz">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AVTO IJARA — Buyurtma berish</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    background: #101827;
    color: white;
    font-family: Arial, sans-serif;
}

.container {
    max-width: 650px;
    margin: 30px auto;
}

h1 {
    color: #60a5fa;
    text-align: center;
}

.subtitle {
    text-align: center;
    color: #94a3b8;
    margin-bottom: 30px;
}

.form-box {
    background: #1e293b;
    padding: 25px;
    border-radius: 14px;
}

label {
    display: block;
    margin-top: 17px;
    margin-bottom: 8px;
    color: #cbd5e1;
}

input, select {
    width: 100%;
    padding: 14px;
    background: #0f172a;
    border: 1px solid #334155;
    border-radius: 8px;
    color: white;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 15px;
    margin-top: 25px;
    background: #2563eb;
    border: none;
    border-radius: 8px;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.message {
    display: none;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
    line-height: 1.6;
}

.message.success {
    display: block;
    background: #14532d;
    border: 1px solid #22c55e;
}

.message.error {
    display: block;
    background: #7f1d1d;
    border: 1px solid #ef4444;
}

.price-box {
    background: #0f172a;
    padding: 15px;
    margin-top: 20px;
    border-radius: 8px;
    color: #60a5fa;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #93c5fd;
    text-decoration: none;
}
</style>

</head>

<body>

<div class="container">

    <h1>AVTO IJARA</h1>

    <p class="subtitle">
        Avtomobil ijarasi uchun buyurtma
    </p>

    <div class="form-box">

        <div
            id="messageBox"
            class="message"
            role="status"
            aria-live="polite"
        ></div>

        <form id="bookingForm" method="POST" action="booking_api.php">

            <input
                type="hidden"
                name="csrf_token"
                id="csrf_token"
                value="<?= htmlspecialchars($_SESSION['booking_csrf'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label>Ism va familiya</label>

            <input
                type="text"
                name="full_name"
                maxlength="150"
                placeholder="Ism va familiyangiz"
                required
            >

            <label>Telefon raqami</label>

            <input
                type="tel"
                name="phone"
                placeholder="+998 90 123 45 67"
                required
            >

            <label>Avtomobil tanlang</label>

            <select name="automobile_id" id="car" required>

                <option value="">Avtomobilni tanlang</option>

                <?php foreach ($cars as $item): ?>

                    <?php if ($item['status'] === 'available'): ?>

                        <option
                            value="<?= (int)$item['id'] ?>"
                            data-price="<?= htmlspecialchars((string)$item['daily_price']) ?>"
                        >
                            <?= htmlspecialchars($item['brand']) ?>
                            <?= htmlspecialchars($item['name']) ?>
                            —
                            <?= number_format($item['daily_price']) ?> so'm/kun
                        </option>

                    <?php endif; ?>

                <?php endforeach; ?>

            </select>

            <label>Ijara boshlanish sanasi</label>

            <input
                type="date"
                name="start_date"
                id="start_date"
                min="<?= htmlspecialchars($today) ?>"
                required
            >

            <label>Ijara tugash sanasi</label>

            <input
                type="date"
                name="end_date"
                id="end_date"
                min="<?= htmlspecialchars($today) ?>"
                required
            >

            <div class="price-box">

                <strong>Taxminiy jami narx:</strong>

                <h2 id="total_price">0 so'm</h2>

                <small>
                    Yakuniy narx server tomonidan hisoblanadi.
                </small>

            </div>

            <button type="submit" id="submitButton">
                Buyurtma yuborish
            </button>

        </form>

        <a href="index.html" class="back">
            Bosh sahifaga qaytish
        </a>

    </div>

</div>

<script>
const form = document.getElementById("bookingForm");
const car = document.getElementById("car");
const startDate = document.getElementById("start_date");
const endDate = document.getElementById("end_date");
const totalPrice = document.getElementById("total_price");
const messageBox = document.getElementById("messageBox");
const submitButton = document.getElementById("submitButton");
const csrfInput = document.getElementById("csrf_token");

const today = "<?= htmlspecialchars($today) ?>";

function calculatePrice() {

    const option = car.options[car.selectedIndex];
    const price = Number(option.dataset.price || 0);

    if (!startDate.value || !endDate.value || !price) {
        totalPrice.textContent = "0 so'm";
        return;
    }

    const start = new Date(startDate.value + "T00:00:00");
    const end = new Date(endDate.value + "T00:00:00");

    const difference = Math.round(
        (end - start) / (1000 * 60 * 60 * 24)
    );

    if (difference < 0) {
        totalPrice.textContent = "Sanalarni tekshiring";
        return;
    }

    const days = difference + 1;

    totalPrice.textContent =
        (price * days).toLocaleString("uz-UZ") + " so'm";
}

function showMessage(message, success, bookingId = null) {

    messageBox.className = success
        ? "message success"
        : "message error";

    messageBox.textContent = message;

    if (success && bookingId) {
        messageBox.appendChild(document.createElement("br"));

        const number = document.createElement("strong");
        number.textContent = "Buyurtma raqami: #" + bookingId;

        messageBox.appendChild(number);
    }
}

car.addEventListener("change", calculatePrice);

startDate.addEventListener("change", function () {

    endDate.min = startDate.value || today;

    if (endDate.value && endDate.value < startDate.value) {
        endDate.value = "";
    }

    calculatePrice();
});

endDate.addEventListener("change", calculatePrice);

form.addEventListener("submit", async function (event) {

    event.preventDefault();

    if (!form.reportValidity()) {
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = "Yuborilmoqda...";

    messageBox.className = "message";

    try {

        const response = await fetch("booking_api.php", {
            method: "POST",
            body: new FormData(form)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            showMessage(
                result.message || "Buyurtma yuborilmadi!",
                false
            );

            return;
        }

        showMessage(
            result.message,
            true,
            result.booking_id
        );

        if (result.csrf_token) {
            form.reset();

            csrfInput.value = result.csrf_token;

            endDate.min = today;
            calculatePrice();
        }

    } catch (error) {

        showMessage(
            "Server bilan aloqa uzildi. Qayta urinib ko'ring!",
            false
        );

    } finally {

        submitButton.disabled = false;
        submitButton.textContent = "Buyurtma yuborish";

    }

});
</script>

</body>
</html>
```