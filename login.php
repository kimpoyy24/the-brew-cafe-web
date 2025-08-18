<?php
session_start();
include 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']); // simple hash for now

    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>The Brew Cafe | Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background: url('assets/images/coffee-bg.jpg') no-repeat center center/cover;
        font-family: 'Poppins', sans-serif;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }
    .logo {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
        margin-bottom: -60px; /* overlaps the card */
        z-index: 1;
        position: relative;
        background: #fff;
        object-fit: cover;
    }
    .login-card {
        background: rgba(0, 0, 0, 0.85);
        border-radius: 15px;
        padding: 2rem;
        width: 100%;
        max-width: 400px;
        color: #fff;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
        padding-top: 4rem; /* space for logo */
    }
    h3 {
        text-align: center;
        margin-bottom: 1.5rem;
        font-weight: bold;
        letter-spacing: 1px;
    }
    .form-control {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: #fff;
    }
    .form-control:focus {
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        box-shadow: none;
    }
    .btn-coffee {
        background-color: #b97a57;
        border: none;
    }
    .btn-coffee:hover {
        background-color: #a36a4a;
    }
    .alert {
        font-size: 0.9rem;
    }
</style>
</head>
<body>
    <img src="assets/images/brew-logo.png" alt="The Brew Cafe Logo" class="logo">
    <div class="login-card">
        <h3>Welcome to The Brew Cafe</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-coffee w-100 text-white fw-bold">Login</button>
        </form>
        <div class="text-center mt-3">
            <a href="change_password.php" class="btn btn-outline-warning w-100 fw-bold">Change Password</a>
        </div>


    </div>
</body>
</html>
