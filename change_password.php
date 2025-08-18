<?php
session_start();
include 'includes/db.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $current_password = md5($_POST['current_password']);
    $new_password = md5($_POST['new_password']);

    // Check if user exists and current password matches
    $sql = "SELECT * FROM users WHERE username='$username' AND password='$current_password'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        // Update password
        $update = "UPDATE users SET password='$new_password' WHERE username='$username'";
        if ($conn->query($update) === TRUE) {
            $message = "<div class='alert alert-success'>Password changed successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating password.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Invalid username or current password.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>The Brew Cafe | Change Password</title>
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
    }
    .change-card {
        background: rgba(0, 0, 0, 0.85);
        border-radius: 15px;
        padding: 2rem;
        width: 100%;
        max-width: 400px;
        color: #fff;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
    }
    h3 {
        text-align: center;
        margin-bottom: 1.5rem;
        font-weight: bold;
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
</style>
</head>
<body>
    <div class="change-card">
        <h3>Change Password</h3>

        <?= $message ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-coffee w-100 text-white fw-bold">Update Password</button>
        </form>

        <div class="text-center mt-3">
            <a href="login.php" class="btn btn-outline-light w-100 fw-bold">Back to Login</a>
        </div>
    </div>
</body>
</html>
