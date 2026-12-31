<?php
session_start();

include("../config/db.php");

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

$categories = [
    "Payment Problem",
    "Order Problem",
    "Wrong Book Received",
    "Damaged Book Received",
    "Website Problem",
    "Other"
];

$subject = "";
$description = "";
$category = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST["category"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $description = trim($_POST["description"] ?? "");

    // Validate fields
    if ($category === "" || $subject === "" || $description === "") {

        $message = "Please fill all fields.";
        $message_type = "error";

    } elseif (!in_array($category, $categories, true)) {

        $message = "Please select a valid category.";
        $message_type = "error";

    } elseif (strlen($subject) > 255) {

        $message = "Subject must not exceed 255 characters.";
        $message_type = "error";

    } elseif (strlen($description) < 10) {

        $message = "Please describe your problem in at least 10 characters.";
        $message_type = "error";

    } else {

        $user_id = $_SESSION["user_id"];

        // Insert complaint into database
        $stmt = $conn->prepare("
            INSERT INTO complaints
            (user_id, category, subject, description)
            VALUES (?, ?, ?, ?)
        ");

        if ($stmt) {

            $stmt->bind_param(
                "isss",
                $user_id,
                $category,
                $subject,
                $description
            );

            if ($stmt->execute()) {

                $message = "Your complaint has been submitted successfully!";
                $message_type = "success";

                // Clear form after successful submission
                $category = "";
                $subject = "";
                $description = "";

            } else {

                $message = "Unable to submit your complaint. Please try again.";
                $message_type = "error";

            }

            $stmt->close();

        } else {

            $message = "Database error. Please try again later.";
            $message_type = "error";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Submit Complaint - BookStore</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f5fa;
            padding: 30px 15px;
        }

        .complaint-container {
            max-width: 650px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .complaint-container h1 {
            color: #292947;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            outline: none;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #6200ee;
        }

        textarea {
            min-height: 150px;
            resize: vertical;
        }

        .submit-btn {
            width: 100%;
            padding: 13px;
            background: #6200ee;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #4b00b5;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #6200ee;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

<div class="complaint-container">

    <h1>Submit a Complaint</h1>

    <p class="subtitle">
        Having a problem? Let us know. Our admin team will review your complaint.
    </p>

    <?php if ($message !== "") { ?>

        <div class="message <?php echo htmlspecialchars($message_type); ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php } ?>

    <form method="POST">

        <!-- Complaint Category -->
        <div class="form-group">

            <label for="category">Complaint Category</label>

            <select name="category" id="category" required>

                <option value="">Select Category</option>

                <?php foreach ($categories as $item) { ?>

                    <option
                        value="<?php echo htmlspecialchars($item); ?>"
                        <?php echo ($category === $item) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($item); ?>
                    </option>

                <?php } ?>

            </select>

        </div>

        <!-- Subject -->
        <div class="form-group">

            <label for="subject">Subject</label>

            <input
                type="text"
                name="subject"
                id="subject"
                placeholder="Enter complaint subject"
                maxlength="255"
                value="<?php echo htmlspecialchars($subject); ?>"
                required
            >

        </div>

        <!-- Description -->
        <div class="form-group">

            <label for="description">Describe Your Problem</label>

            <textarea
                name="description"
                id="description"
                placeholder="Explain your problem in detail..."
                required
            ><?php echo htmlspecialchars($description); ?></textarea>

        </div>

        <button type="submit" class="submit-btn">
            Submit Complaint
        </button>

    </form>

    <a href="home.php" class="back-link">
        ← Back to Home
    </a>

</div>

</body>
</html>