<?php
session_start();

include("../config/db.php");

$message = "";
$message_type = "";

$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // 1. Check empty fields
    if (
        $name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {

        $message = "Please fill all fields.";
        $message_type = "error";

    }

    // 2. Validate name
    elseif (strlen($name) < 2 || strlen($name) > 100) {

        $message = "Name must be between 2 and 100 characters.";
        $message_type = "error";

    }

    // 3. Validate email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    }

    // 4. Check password and confirm password
    elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    }

    // 5. Check password length
    elseif (strlen($password) < 8 || strlen($password) > 72) {

        $message = "Password must be between 8 and 72 characters.";
        $message_type = "error";

    }

    // 6. Check uppercase letter
    elseif (!preg_match('/[A-Z]/', $password)) {

        $message = "Password must contain at least one uppercase letter.";
        $message_type = "error";

    }

    // 7. Check lowercase letter
    elseif (!preg_match('/[a-z]/', $password)) {

        $message = "Password must contain at least one lowercase letter.";
        $message_type = "error";

    }

    // 8. Check number
    elseif (!preg_match('/[0-9]/', $password)) {

        $message = "Password must contain at least one number.";
        $message_type = "error";

    }

    // 9. Check special character
    elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {

        $message = "Password must contain at least one special character.";
        $message_type = "error";

    }

    // 10. Password should not be same as name
    elseif (strcasecmp($password, $name) === 0) {

        $message = "Password cannot be the same as your name.";
        $message_type = "error";

    }

    else {

        // Check whether email already exists
        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE email = ?
        ");

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Email already registered.";
            $message_type = "error";

        } else {

            // Hash password before storing in database
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert user into database
            $stmt = $conn->prepare("
                INSERT INTO users (name, email, password)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param(
                "sss",
                $name,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {

                $message = "Registration successful! You can now login.";
                $message_type = "success";

                $name = "";
                $email = "";

            } else {

                $message = "Registration failed. Please try again.";
                $message_type = "error";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Registration</title>

    <link rel="stylesheet" href="register.css">

</head>

<body>

<div class="register-container">

    <div class="register-box">

        <div class="logo">
            📚
        </div>

        <h1>Create Account</h1>

        <p class="subtitle">
            Register to continue shopping
        </p>

        <?php if ($message !== "") { ?>

            <div class="message <?php echo htmlspecialchars($message_type); ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php } ?>

        <form method="POST">

            <div class="form-group">

                <label for="name">Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your name"
                    value="<?php echo htmlspecialchars($name); ?>"
                    maxlength="100"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    minlength="8"
                    maxlength="72"
                    required
                >

                <small>
                    Minimum 8 characters, uppercase, lowercase,
                    number and special character.
                </small>

            </div>

            <div class="form-group">

                <label for="confirm_password">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm your password"
                    required
                >

            </div>

            <button type="submit" class="register-btn">
                Register
            </button>

        </form>

        <p class="login-link">

            Already have an account?

            <a href="login.php">
                Login
            </a>

        </p>

    </div>

</div>

</body>

</html>