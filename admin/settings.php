<?php
session_start();
include("../config/db.php");

// Admin Login Check
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION["admin_id"];
$success = "";
$error = "";

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Fetch Admin Details
$stmt = $conn->prepare("SELECT id, email, password FROM admin WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Change Password
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $current_password = $_POST["current_password"] ?? "";
        $new_password = $_POST["new_password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if (
            empty($current_password) ||
            empty($new_password) ||
            empty($confirm_password)
        ) {
            $error = "Please fill in all password fields.";
        }

        elseif (!password_verify($current_password, $admin["password"])) {
            $error = "Current password is incorrect.";
        }

        elseif (strlen($new_password) < 8 || strlen($new_password) > 72) {
            $error = "Password must be between 8 and 72 characters.";
        }

        elseif (
            !preg_match('/[A-Z]/', $new_password) ||
            !preg_match('/[a-z]/', $new_password) ||
            !preg_match('/[0-9]/', $new_password) ||
            !preg_match('/[^a-zA-Z0-9]/', $new_password)
        ) {
            $error = "Password must contain uppercase, lowercase, number and special character.";
        }

        elseif ($new_password === $admin["email"]) {
            $error = "Password cannot be the same as your email.";
        }

        elseif ($new_password !== $confirm_password) {
            $error = "New password and confirm password do not match.";
        }

        elseif (password_verify($new_password, $admin["password"])) {
            $error = "New password must be different from current password.";
        }

        else {

            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            $update = $conn->prepare(
                "UPDATE admin SET password = ? WHERE id = ?"
            );

            $update->bind_param("si", $hashed_password, $admin_id);

            if ($update->execute()) {

                $success = "Password changed successfully!";

                // Refresh Admin Details
                $admin["password"] = $hashed_password;

                // Refresh CSRF Token
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            } else {
                $error = "Unable to change password. Please try again.";
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Settings - BookStore</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>

        .settings-content {
            margin-left: 230px;
            padding: 30px;
        }

        .settings-heading {
            margin-bottom: 25px;
        }

        .settings-heading h1 {
            font-size: 28px;
            color: #222;
            margin-bottom: 8px;
        }

        .settings-heading p {
            color: #777;
            font-size: 14px;
        }

        .settings-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 25px;
            max-width: 750px;
        }

        .settings-card h2 {
            font-size: 19px;
            margin-bottom: 20px;
            color: #222;
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .profile-avatar {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: #e9edff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .profile-details h3 {
            margin-bottom: 7px;
            color: #222;
        }

        .profile-details p {
            color: #777;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #444;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #3d3cc7;
        }

        .password-btn {
            background: #3d3cc7;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .password-btn:hover {
            background: #2928a0;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 13px;
            border-radius: 5px;
            margin-bottom: 18px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 13px;
            border-radius: 5px;
            margin-bottom: 18px;
        }

        .password-note {
            font-size: 12px;
            color: #777;
            margin-top: 7px;
            line-height: 1.6;
        }

        @media(max-width: 700px) {
            .settings-content {
                margin-left: 70px;
                padding: 15px;
            }
        }

    </style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="brand">
        <div class="book-icon">📚</div>

        <div>
            <h2>BookStore</h2>
            <span>Admin Panel</span>
        </div>
    </div>

    <ul class="menu">

        <li>
            <a href="dashboard.php">
                <span>🏠</span> Dashboard
            </a>
        </li>

        <li>
            <a href="books.php">
                <span>📚</span> Books
            </a>
        </li>

        <li>
            <a href="categories.php">
                <span>📂</span> Categories
            </a>
        </li>

        <li>
            <a href="orders.php">
                <span>🛒</span> Orders
            </a>
        </li>

        <li>
            <a href="users.php">
                <span>👥</span> User Management
            </a>
        </li>

        <li>
            <a href="complaints.php">
                <span>📩</span> Complaints
            </a>
        </li>

        <li>
            <a href="reports.php">
                <span>📊</span> Reports
            </a>
        </li>

        <li class="active">
            <a href="settings.php">
                <span>⚙️</span> Settings
            </a>
        </li>

    </ul>

    <div class="logout">
        <a href="logout.php">
            <span>🚪</span> Logout
        </a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="settings-content">

    <div class="settings-heading">
        <h1>Settings</h1>
        <p>Manage your admin account and security settings.</p>
    </div>


    <!-- ADMIN PROFILE -->

    <div class="settings-card">

        <h2>Admin Profile</h2>

        <div class="profile-info">

            <div class="profile-avatar">
                👤
            </div>

            <div class="profile-details">

                <h3>Administrator</h3>

                <p>
                    <?= htmlspecialchars($admin["email"]) ?>
                </p>

            </div>

        </div>

    </div>


    <!-- CHANGE PASSWORD -->

    <div class="settings-card">

        <h2>🔐 Change Password</h2>

        <?php if ($success): ?>
            <div class="success-message">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>


        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-group">

                <label>Current Password</label>

                <input
                    type="password"
                    name="current_password"
                    placeholder="Enter current password"
                    required
                >

            </div>


            <div class="form-group">

                <label>New Password</label>

                <input
                    type="password"
                    name="new_password"
                    placeholder="Enter new password"
                    minlength="8"
                    maxlength="72"
                    required
                >

                <p class="password-note">
                    Password must contain at least 8 characters,
                    uppercase, lowercase, number and special character.
                </p>

            </div>


            <div class="form-group">

                <label>Confirm New Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    minlength="8"
                    maxlength="72"
                    required
                >

            </div>


            <button type="submit" class="password-btn">
                Update Password
            </button>

        </form>

    </div>

</div>

</body>
</html>
