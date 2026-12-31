<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

$user_id = $_SESSION["user_id"];

$error = "";
$success = "";


// ==========================================
// CHANGE PASSWORD
// ==========================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];


    // Check empty fields
    if (
        empty($current_password) ||
        empty($new_password) ||
        empty($confirm_password)
    ) {

        $error = "Please fill in all fields.";

    }

    // Check new password length
    elseif (strlen($new_password) < 6) {

        $error = "New password must be at least 6 characters.";

    }

    // Check password match
    elseif ($new_password !== $confirm_password) {

        $error = "New passwords do not match.";

    }

    else {

        // Get current password
        $stmt = $conn->prepare("
            SELECT password
            FROM users
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "i",
            $user_id
        );

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 0) {

            $error = "User not found.";

        } else {

            $user = $result->fetch_assoc();

            /*
             * Current project uses plain-text passwords.
             * Therefore we compare directly.
             */

            if ($current_password !== $user["password"]) {

                $error = "Current password is incorrect.";

            } else {

                // Update password
                $update = $conn->prepare("
                    UPDATE users
                    SET password = ?
                    WHERE user_id = ?
                ");

                $update->bind_param(
                    "si",
                    $new_password,
                    $user_id
                );

                if ($update->execute()) {

                    $success = "Password changed successfully.";

                } else {

                    $error = "Password could not be changed.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Change Password - BookStore
    </title>

    <link rel="stylesheet" href="profile.css">

</head>

<body>


<!-- ==========================================
     NAVBAR
========================================== -->

<nav class="navbar">

    <div class="logo">
        📖 BookStore
    </div>

    <div class="nav-links">

        <a href="home.php">Home</a>

        <a href="books.php">Books</a>

        <?php render_cart_link(); ?>

        <a href="orders.php"> My Orders</a>

        <a href="profile.php" class="active">Profile</a>

        <a href="logout.php" class="logout-btn">Logout</a>

    </div>

</nav>


<!-- ==========================================
     CHANGE PASSWORD
========================================== -->

<div class="profile-container">

    <div class="profile-card">

        <div class="profile-icon">🔑</div>

        <h1>Change Password</h1>

        <p class="subtitle">Update your account password</p>

        <!-- SUCCESS -->

        <?php if (!empty($success)) { ?>

            <div class="success-message">

                <?php echo htmlspecialchars($success);?>
        </div>

        <?php } ?>


        <!-- ERROR -->

        <?php if (!empty($error)) { ?>

            <div class="error-message">

                <?php
                echo htmlspecialchars($error);
                ?>

            </div>

        <?php } ?>


        <form method="POST">


            <!-- CURRENT PASSWORD -->

            <div class="form-group">

                <label>
                    Current Password
                </label>

                <input
                    type="password"
                    name="current_password"
                    placeholder="Enter current password"
                    required
                >

            </div>


            <!-- NEW PASSWORD -->

            <div class="form-group">

                <label>
                    New Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    placeholder="Enter new password"
                    required
                >

                <small>
                    Password must be at least 6 characters.
                </small>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="form-group">

                <label>
                    Confirm New Password
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    required
                >

            </div>


            <!-- BUTTON -->

            <button
                type="submit"
                class="update-btn"
            >
                Change Password
            </button>

        </form>


        <a
            href="profile.php"
            class="back-home"
        >
            ← Back to Profile
        </a>

    </div>

</div>


<!-- FOOTER -->

<footer>

    <p>
        © 2026 BookStore. All rights reserved.
    </p>

</footer>


</body>

</html>