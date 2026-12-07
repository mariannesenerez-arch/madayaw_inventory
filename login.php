<?php
require_once 'db.php';

// Redirect if already signed in
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, username, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign In - Madayaw Laundry Shop</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
  <div class="login">
    <div class="login-icon">🧺</div>
    <h2>Madayaw Laundry Shop</h2>
    <p>Inventory Management Portal</p>
    <?php if ($error): ?>
      <p class="red"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post">
      <input name="username" placeholder="Username" required autofocus>
      <input name="password" type="password" placeholder="Password" required>
      <button>Sign In</button>
    </form>
  </div>
</body>
</html>
