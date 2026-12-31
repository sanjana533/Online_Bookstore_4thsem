<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

$user_id = $_SESSION["user_id"];

$success = "";
$error = "";


// ==========================================
// GET USER INFORMATION
// ==========================================

$stmt = $conn->prepare("
    SELECT user_id, name, email
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $result->fetch_assoc();


// ==========================================
// UPDATE PROFILE
// ==========================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);

    if (empty($name) || empty($email)) {

        $error = "Name and email are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        // Check whether email already belongs to another user
        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE email = ? AND user_id != ?
        ");

        $check->bind_param(
            "si",
            $email,
            $user_id
        );

        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {

            $error = "This email is already being used.";

        } else {

            // Update name and email
            $update = $conn->prepare("
                UPDATE users
                SET name = ?, email = ?
                WHERE user_id = ?
            ");

            $update->bind_param(
                "ssi",
                $name,
                $email,
                $user_id
            );

            if ($update->execute()) {

                // Update session values
                $_SESSION["user_name"] = $name;
                $_SESSION["user_email"] = $email;

                $user["name"] = $name;
                $user["email"] = $email;

                $success = "Profile updated successfully.";

            } else {

                $error = "Profile could not be updated.";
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
        My Profile - BookStore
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

        <a href="home.php">
            Home
        </a>

        <a href="books.php">
            Books
        </a>

        <?php render_cart_link(); ?>

        <a href="orders.php">
            My Orders
        </a>

        <a href="profile.php" class="active">
            Profile
        </a>

        <a href="logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</nav>


<!-- ==========================================
     PROFILE
========================================== -->

<div class="profile-container">

    <div class="profile-card">

        <div class="profile-icon">
            👤
        </div>

        <h1>
            My Profile
        </h1>

        <p class="subtitle">
            Manage your account information
        </p>


        <?php if (!empty($success)) { ?>

            <div class="success-message">
                <?php echo htmlspecialchars($success); ?>
            </div>

        <?php } ?>


        <?php if (!empty($error)) { ?>

            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php } ?>


        <form method="POST">


            <!-- NAME -->

            <div class="form-group">

                <label>
                    Full Name
                </label>

                <input
                    type="text"
                    name="name"
                    value="<?php
                    echo htmlspecialchars($user["name"]);
                    ?>"
                    required
                >

            </div>


            <!-- EMAIL -->

            <div class="form-group">

                <label>
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    value="<?php
                    echo htmlspecialchars($user["email"]);
                    ?>"
                    required
                >

            </div>


            <!-- PASSWORD -->

            <div class="form-group">

                <label>
                    Password
                </label>

                <input
                    type="password"
                    value="********"
                    readonly
                >

                <small>
                    Password change will be added separately.
                </small>

            </div>


            <button
                type="submit"
                class="update-btn"
            >
                Update Profile
            </button>

        </form>
<a href="change_password.php" class="back-home">🔑 Change Password</a>

<a href="home.php" class="back-home">← Back to Home</a>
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