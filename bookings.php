```php
<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";

$db = (new Database())->connect();

$auth = new Auth($db);
$auth->requireLogin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $db->prepare(
    "SELECT
        bookings.*,
        customers.full_name,
        customers.phone,
        automobiles.name AS car_name,
        automobiles.brand
     FROM bookings
     INNER JOIN customers ON bookings.customer_id = customers.id
     INNER JOIN automobiles ON bookings.automobile_id = automobiles.id
     ORDER BY bookings.id DESC"
);

$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = count($bookings);
$pendingCount = 0;
$confirmedCount = 0;
$rejectedCount = 0;
$completedCount = 0;

foreach ($bookings as $item) {
    if ($item['status'] === 'pending') $pendingCount++;
    if ($item['status'] === 'confirmed') $confirmedCount++;
    if ($item['status'] === 'rejected') $rejectedCount++;
    if ($item['status'] === 'completed') $completedCount++;
}

$statusNames = [
    'pending' => 'Kutilmoqda',
    'confirmed' => 'Tasdiqlangan',
    'rejected' => 'Rad etilgan',
    'completed' => 'Yakunlangan'
];

?>

<!DOCTYPE html>
<html lang="uz">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AVTO IJARA — Buyurtmalar</title>

<style>
* {
    box-sizing: border-box;
}

body {
    background: #101827;
    color: white;
    font-family: Arial, sans-serif;
    padding: 25px;
    margin: 0;
}

.container {
    max-width: 1100px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

h1 {
    color: #60a5fa;
}

.back {
    display: inline-block;
    padding: 11px 17px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 15px;
    margin: 25px 0;
}

.stat {
    background: #1e293b;
    padding: 20px;
    border-radius: 10px;
}

.stat h2 {
    margin: 0;
    font-size: 28px;
}

.stat p {
    color: #94a3b8;
}

.booking {
    background: #1e293b;
    padding: 22px;
    margin: 18px 0;
    border-radius: 12px;
    border: 1px solid #334155;
}

.booking h2 {
    color: #60a5fa;
}

.booking p {
    color: #cbd5e1;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 6px;
    font-weight: bold;
}

.pending {
    background: #713f12;
    color: #fde68a;
}

.confirmed {
    background: #14532d;
    color: #86efac;
}

.rejected {
    background: #7f1d1d;
    color: #fecaca;
}

.completed {
    background: #1e3a8a;
    color: #bfdbfe;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

button {
    padding: 11px 16px;
    border: none;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.confirm-btn {
    background: #16a34a;
}

.reject-btn {
    background: #dc2626;
}

.complete-btn {
    background: #2563eb;
}

button:hover {
    opacity: 0.85;
}

.message {
    display: none;
    padding: 14px;
    border-radius: 8px;
    margin: 20px 0;
}

.message.success {
    display: block;
    background: #14532d;
}

.message.error {
    display: block;
    background: #7f1d1d;
}

.empty {
    background: #1e293b;
    padding: 25px;
    border-radius: 10px;
    color: #cbd5e1;
}

hr {
    border: 1px solid #334155;
    margin: 20px 0;
}

@media (max-width: 600px) {
    body {
        padding: 15px;
    }

    .booking {
        padding: 16px;
    }

    .actions button {
        width: 100%;
    }
}
</style>

</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>AVTO IJARA — Buyurtmalar</h1>
            <p>Admin boshqaruv paneli</p>
        </div>

        <a href="cars.php" class="back">Orqaga</a>
    </div>

    <div id="messageBox" class="message" role="status" aria-live="polite"></div>

    <h2>Buyurtmalar statistikasi</h2>

    <div class="stats">
        <div class="stat">
            <h2 id="totalCount"><?= $totalBookings ?></h2>
            <p>Jami buyurtmalar</p>
        </div>

        <div class="stat">
            <h2 id="pendingCount"><?= $pendingCount ?></h2>
            <p>Kutilmoqda</p>
        </div>

        <div class="stat">
            <h2 id="confirmedCount"><?= $confirmedCount ?></h2>
            <p>Tasdiqlangan</p>
        </div>

        <div class="stat">
            <h2 id="rejectedCount"><?= $rejectedCount ?></h2>
            <p>Rad etilgan</p>
        </div>

        <div class="stat">
            <h2 id="completedCount"><?= $completedCount ?></h2>
            <p>Yakunlangan</p>
        </div>
    </div>

    <hr>

    <h2>Buyurtmalar ro'yxati</h2>

    <div id="bookingsList">

        <?php if (empty($bookings)): ?>

            <div class="empty">
                Hozircha buyurtmalar mavjud emas.
            </div>

        <?php else: ?>

            <?php foreach ($bookings as $booking): ?>

                <div class="booking" id="booking-<?= (int)$booking['id'] ?>">

                    <h2>Buyurtma #<?= (int)$booking['id'] ?></h2>

                    <p>
                        <strong>Mijoz:</strong>
                        <?= htmlspecialchars($booking['full_name']) ?>
                    </p>

                    <p>
                        <strong>Telefon:</strong>
                        <?= htmlspecialchars($booking['phone']) ?>
                    </p>

                    <p>
                        <strong>Avtomobil:</strong>
                        <?= htmlspecialchars($booking['brand']) ?>
                        <?= htmlspecialchars($booking['car_name']) ?>
                    </p>

                    <p>
                        <strong>Boshlanish:</strong>
                        <?= htmlspecialchars($booking['start_date']) ?>
                    </p>

                    <p>
                        <strong>Tugash:</strong>
                        <?= htmlspecialchars($booking['end_date']) ?>
                    </p>

                    <p>
                        <strong>Kunlar:</strong>
                        <?= (int)$booking['days'] ?> kun
                    </p>

                    <p>
                        <strong>Kunlik narx:</strong>
                        <?= number_format($booking['daily_price']) ?> so'm
                    </p>

                    <p>
                        <strong>Jami:</strong>
                        <?= number_format($booking['total_price']) ?> so'm
                    </p>

                    <p>
                        <strong>Holati:</strong>

                        <span class="status <?= htmlspecialchars($booking['status']) ?>">
                            <?= htmlspecialchars($statusNames[$booking['status']] ?? $booking['status']) ?>
                        </span>
                    </p>

                    <hr>

                    <div class="actions">

                        <?php if ($booking['status'] === 'pending'): ?>

                            <button
                                type="button"
                                class="confirm-btn"
                                data-id="<?= (int)$booking['id'] ?>"
                                data-status="confirmed">
                                Tasdiqlash
                            </button>

                            <button
                                type="button"
                                class="reject-btn"
                                data-id="<?= (int)$booking['id'] ?>"
                                data-status="rejected">
                                Rad etish
                            </button>

                        <?php elseif ($booking['status'] === 'confirmed'): ?>

                            <button
                                type="button"
                                class="complete-btn"
                                data-id="<?= (int)$booking['id'] ?>"
                                data-status="completed">
                                Yakunlash
                            </button>

                        <?php else: ?>

                            <p>Bu buyurtma bo'yicha boshqaruv yakunlangan.</p>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

<script>
const csrfToken = <?= json_encode($_SESSION['csrf_token']) ?>;

const messageBox = document.getElementById("messageBox");

function showMessage(message, success) {
    messageBox.className = success
        ? "message success"
        : "message error";

    messageBox.textContent = message;
}

function updateStatistics() {

    const bookings = document.querySelectorAll(".booking");

    let pending = 0;
    let confirmed = 0;
    let rejected = 0;
    let completed = 0;

    bookings.forEach(booking => {

        const status = booking.querySelector(".status");

        if (!status) return;

        if (status.classList.contains("pending")) pending++;
        if (status.classList.contains("confirmed")) confirmed++;
        if (status.classList.contains("rejected")) rejected++;
        if (status.classList.contains("completed")) completed++;
    });

    document.getElementById("totalCount").textContent = bookings.length;
    document.getElementById("pendingCount").textContent = pending;
    document.getElementById("confirmedCount").textContent = confirmed;
    document.getElementById("rejectedCount").textContent = rejected;
    document.getElementById("completedCount").textContent = completed;
}

document.getElementById("bookingsList").addEventListener("click", async function(event) {

    const button = event.target.closest("button[data-id]");

    if (!button) return;

    const bookingId = button.dataset.id;
    const newStatus = button.dataset.status;

    if (
        newStatus === "rejected" &&
        !confirm("Buyurtmani rad etasizmi?")
    ) {
        return;
    }

    if (
        newStatus === "completed" &&
        !confirm("Buyurtmani yakunlaysizmi?")
    ) {
        return;
    }

    button.disabled = true;

    const originalText = button.textContent;
    button.textContent = "Yuklanmoqda...";

    const formData = new FormData();

    formData.append("csrf_token", csrfToken);
    formData.append("booking_id", bookingId);
    formData.append("status", newStatus);

    try {

        const response = await fetch("booking_api.php", {
            method: "POST",
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            showMessage(result.message || "Xatolik yuz berdi!", false);
            return;
        }

        const bookingCard = document.getElementById("booking-" + bookingId);

        const statusElement = bookingCard.querySelector(".status");

        statusElement.className = "status " + result.status;
        statusElement.textContent = result.status_name;

        const actions = bookingCard.querySelector(".actions");

        actions.replaceChildren();

        if (result.status === "confirmed") {

            const completeButton = document.createElement("button");

            completeButton.type = "button";
            completeButton.className = "complete-btn";
            completeButton.dataset.id = bookingId;
            completeButton.dataset.status = "completed";
            completeButton.textContent = "Yakunlash";

            actions.appendChild(completeButton);

        } else {

            const info = document.createElement("p");
            info.textContent = "Bu buyurtma bo'yicha boshqaruv yakunlangan.";

            actions.appendChild(info);
        }

        updateStatistics();

        showMessage(result.message, true);

    } catch (error) {

        showMessage(
            "Server bilan aloqa uzildi. Qayta urinib ko'ring!",
            false
        );

    } finally {

        if (button.isConnected) {
            button.disabled = false;
            button.textContent = originalText;
        }
    }

});
</script>

</body>
</html>
```