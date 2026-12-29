
<?php
require_once "../config/database.php";
require_once "../classes/Auth.php";

$db = (new Database())->connect();
$auth = new Auth($db);

if ($auth->isLoggedIn()) {
    header("Location: cars.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($auth->login($username, $password)) {
        header("Location: cars.php");
        exit;
    } else {
        $error = "Login yoki parol noto'g'ri!";
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin kirish — AVTO IJARA</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #101827;
            color: white;
            font-family: Arial, sans-serif;
        }
        .login-box {
            width: min(90%, 400px);
            padding: 35px;
            background: #1e293b;
            border-radius: 16px;
        }
        h1 { margin-top: 0; }
        input {
            width: 100%;
            padding: 14px;
            margin: 10px 0;
            border: 1px solid #475569;
            border-radius: 8px;
            background: #0f172a;
            color: white;
        }
        button {
            width: 100%;
            padding: 14px;
            margin-top: 12px;
            border: 0;
            border-radius: 8px;
            background: #16a34a;
            color: white;
            cursor: pointer;
        }
        .error { color: #f87171; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>AVTO IJARA</h1>
        <p>Admin paneliga kirish</p>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input
                type="text"
                name="username"
                placeholder="Login"
                required
            >
            <input
                type="password"
                name="password"
                placeholder="Parol"
                required
            >
            <button type="submit">Kirish</button>
        </form>
    </div>
</body>
</html>
