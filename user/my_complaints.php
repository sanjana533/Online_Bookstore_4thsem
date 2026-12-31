<?php
session_start();

include("../config/db.php");

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch complaints of logged-in user
$stmt = $conn->prepare("
    SELECT id, category, subject, description,
           status, admin_reply, created_at
    FROM complaints
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Complaints - BookStore</title>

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

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #292947;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .complaint-card {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .complaint-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .complaint-header h3 {
            color: #292947;
        }

        .status {
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .Pending {
            background: #fff3cd;
            color: #856404;
        }

        .In-Progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .Resolved {
            background: #d4edda;
            color: #155724;
        }

        .Rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .details {
            margin-bottom: 12px;
            color: #444;
            line-height: 1.6;
        }

        .details strong {
            color: #292947;
        }

        .admin-reply {
            background: #f1edff;
            border-left: 4px solid #6200ee;
            padding: 15px;
            margin-top: 18px;
            border-radius: 5px;
        }

        .admin-reply h4 {
            color: #6200ee;
            margin-bottom: 8px;
        }

        .no-complaints {
            background: white;
            padding: 40px 20px;
            text-align: center;
            border-radius: 10px;
            color: #777;
        }

        .submit-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 11px 18px;
            background: #6200ee;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .submit-btn:hover {
            background: #4b00b5;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #6200ee;
            text-decoration: none;
            font-weight: bold;
        }

        @media(max-width: 600px) {

            .complaint-card {
                padding: 16px;
            }

            .complaint-header {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <h1>My Complaints</h1>

    <p class="subtitle">
        View your submitted complaints and check their status.
    </p>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <?php
                $status_class = str_replace(
                    " ",
                    "-",
                    $row["status"]
                );
            ?>

            <div class="complaint-card">

                <div class="complaint-header">

                    <h3>
                        <?php echo htmlspecialchars($row["subject"]); ?>
                    </h3>

                    <span class="status <?php echo htmlspecialchars($status_class); ?>">
                        <?php echo htmlspecialchars($row["status"]); ?>
                    </span>

                </div>

                <div class="details">

                    <p>
                        <strong>Complaint ID:</strong>
                        #<?php echo (int)$row["id"]; ?>
                    </p>

                    <p>
                        <strong>Category:</strong>
                        <?php echo htmlspecialchars($row["category"]); ?>
                    </p>

                    <p>
                        <strong>Description:</strong>
                        <?php echo nl2br(htmlspecialchars($row["description"])); ?>
                    </p>

                    <p>
                        <strong>Submitted Date:</strong>
                        <?php echo htmlspecialchars($row["created_at"]); ?>
                    </p>

                </div>

                <?php if (!empty($row["admin_reply"])) { ?>

                    <div class="admin-reply">

                        <h4>Admin Reply</h4>

                        <p>
                            <?php echo nl2br(htmlspecialchars($row["admin_reply"])); ?>
                        </p>

                    </div>

                <?php } else { ?>

                    <div class="admin-reply">

                        <h4>Admin Reply</h4>

                        <p>
                            Your complaint is waiting for an admin response.

                        </p>

                    </div>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="no-complaints">

            <h3>No Complaints Found</h3>

            <p>You have not submitted any complaints yet.</p>

            <a href="submit_complaint.php" class="submit-btn">
                Submit a Complaint
            </a>

        </div>

    <?php } ?>

    <a href="home.php" class="back-link">
        ← Back to Home
    </a>

</div>

</body>

</html>

<?php
$stmt->close();
?>