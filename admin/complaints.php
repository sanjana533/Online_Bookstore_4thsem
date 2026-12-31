<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

// ================= CSRF TOKEN =================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";

// ================= UPDATE / DELETE COMPLAINT =================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // UPDATE COMPLAINT
        if ($action === "update") {

            $complaint_id = (int)($_POST["complaint_id"] ?? 0);
            $status = $_POST["status"] ?? "";
            $admin_reply = trim($_POST["admin_reply"] ?? "");

            $allowed_status = [
                "Pending",
                "In Progress",
                "Resolved",
                "Rejected"
            ];

            if (
                $complaint_id <= 0 ||
                !in_array($status, $allowed_status, true)
            ) {

                $message = "Invalid complaint information.";
                $message_type = "error";

            } else {

                $stmt = $conn->prepare("
                    UPDATE complaints
                    SET status = ?, admin_reply = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "ssi",
                    $status,
                    $admin_reply,
                    $complaint_id
                );

                if ($stmt->execute()) {
                    $message = "Complaint updated successfully!";
                    $message_type = "success";
                } else {
                    $message = "Unable to update complaint.";
                    $message_type = "error";
                }

                $stmt->close();
            }
        }

        // DELETE COMPLAINT
        elseif ($action === "delete") {

            $complaint_id = (int)($_POST["complaint_id"] ?? 0);

            if ($complaint_id <= 0) {

                $message = "Invalid complaint ID.";
                $message_type = "error";

            } else {

                $stmt = $conn->prepare("
                    DELETE FROM complaints WHERE id = ?
                ");

                $stmt->bind_param("i", $complaint_id);

                if ($stmt->execute() && $stmt->affected_rows === 1) {
                    $message = "Complaint deleted successfully!";
                    $message_type = "success";
                } else {
                    $message = "Complaint not found or could not be deleted.";
                    $message_type = "error";
                }

                $stmt->close();
            }
        }
    }
}

// ================= FETCH COMPLAINTS =================

$complaints = $conn->query("
    SELECT
        c.id,
        c.user_id,
        c.category,
        c.subject,
        c.description,
        c.status,
        c.admin_reply,
        c.created_at,
        u.name,
        u.email
    FROM complaints c
    INNER JOIN users u ON c.user_id = u.user_id
    ORDER BY c.created_at DESC
");

if (!$complaints) {
    die("Unable to load complaints.");
}

// ================= STATISTICS =================

$total_complaints = $conn->query("
    SELECT COUNT(*) AS total FROM complaints
")->fetch_assoc()["total"];

$pending_complaints = $conn->query("
    SELECT COUNT(*) AS total
    FROM complaints WHERE status = 'Pending'
")->fetch_assoc()["total"];

$progress_complaints = $conn->query("
    SELECT COUNT(*) AS total
    FROM complaints WHERE status = 'In Progress'
")->fetch_assoc()["total"];

$resolved_complaints = $conn->query("
    SELECT COUNT(*) AS total
    FROM complaints WHERE status = 'Resolved'
")->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Complaints Management - BookStore</title>

<link rel="stylesheet" href="dashboard.css">

<style>

/* ================= COMPLAINTS PAGE ================= */

.complaints-page {
    padding: 25px 30px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    color: #292947;
    margin-bottom: 7px;
}

.page-heading p {
    color: #777;
    font-size: 14px;
}

/* ================= STATISTICS ================= */

.stats-container {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border-left: 4px solid #6200ee;
}

.stat-card h3 {
    color: #777;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 12px;
}

.stat-card p {
    font-size: 27px;
    font-weight: bold;
    color: #292947;
}

.stat-card.pending-card {
    border-left-color: #f0ad4e;
}

.stat-card.progress-card {
    border-left-color: #17a2b8;
}

.stat-card.resolved-card {
    border-left-color: #28a745;
}

/* ================= COMPLAINT BOX ================= */

.complaint-list {
    display: grid;
    gap: 20px;
}

.complaint-box {
    background: white;
    padding: 23px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.complaint-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.complaint-top h2 {
    font-size: 18px;
    color: #292947;
}

.complaint-info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 13px;
    margin-bottom: 18px;
}

.info-item {
    color: #555;
    font-size: 14px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.info-item strong {
    color: #292947;
}

/* ================= DESCRIPTION ================= */

.description-box {
    background: #f7f7fb;
    padding: 16px;
    border-radius: 7px;
    margin-bottom: 18px;
    line-height: 1.6;
    color: #555;
    overflow-wrap: anywhere;
}

.description-box h4 {
    margin-bottom: 8px;
    color: #292947;
}

/* ================= STATUS ================= */

.status {
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-in-progress {
    background: #d1ecf1;
    color: #0c5460;
}

.status-resolved {
    background: #d4edda;
    color: #155724;
}

.status-rejected {
    background: #f8d7da;
    color: #721c24;
}

/* ================= FORMS ================= */

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-weight: 600;
    font-size: 14px;
    color: #292947;
}

.form-group select,
.form-group textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
    font-family: inherit;
}

.form-group select:focus,
.form-group textarea:focus {
    border-color: #6200ee;
}

.form-group textarea {
    min-height: 100px;
    resize: vertical;
}

/* ================= BUTTONS ================= */

.complaint-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.update-btn {
    background: #6200ee;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}

.update-btn:hover {
    background: #4b00b5;
}

.delete-btn {
    background: #dc3545;
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}

.delete-btn:hover {
    background: #b52a37;
}

/* ================= MESSAGES ================= */

.message {
    padding: 13px 16px;
    border-radius: 6px;
    margin-bottom: 20px;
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

.empty-message {
    background: white;
    padding: 45px 20px;
    text-align: center;
    border-radius: 10px;
    color: #777;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

/* ================= RESPONSIVE ================= */

@media(max-width: 1100px) {
    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {

    .complaints-page {
        padding: 18px;
    }

    .complaint-info {
        grid-template-columns: 1fr;
    }

    .stats-container {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .stat-card {
        padding: 16px;
    }

    .complaint-box {
        padding: 17px;
    }
}

@media(max-width: 420px) {
    .stats-container {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<!-- ================= SIDEBAR ================= -->

<div class="sidebar">

    <div class="brand">

        <div class="book-icon">📖</div>

        <div>
            <h2>BookStore</h2>
            <span>Admin Panel</span>
        </div>

    </div>

    <ul class="menu">

        <li>
            <a href="dashboard.php">
                <span>⌂</span>
                Dashboard
            </a>
        </li>

        <li>
            <a href="books.php">
                <span>📚</span>
                Books
            </a>
        </li>

        <li>
            <a href="categories.php">
                <span>▤</span>
                Categories
            </a>
        </li>

        <li>
            <a href="orders.php">
                <span>🛒</span>
                Orders
            </a>
        </li>

        <li>
            <a href="users.php">
                <span>♙</span>
                Users
            </a>
        </li>

        <li class="active">
            <a href="complaints.php">
                <span>📝</span>
                Complaints
            </a>
        </li>

        <li>
            <a href="reports.php">
                <span>▣</span>
                Reports
            </a>
        </li>

        <li>
            <a href="settings.php">
                <span>⚙</span>
                Settings
            </a>
        </li>

    </ul>

    <div class="logout">
        <a href="logout.php">
            <span>↪</span>
            Logout
        </a>
    </div>

</div>


<!-- ================= MAIN CONTENT ================= -->

<div class="main-content">

    <!-- TOPBAR -->

    <div class="topbar">

        <div class="menu-button">☰</div>

        <div class="top-right">

            <div class="notification">🔔</div>

            <div class="profile">
                <div class="profile-icon">👤</div>
                <span>Admin</span>
                <span>⌄</span>
            </div>

        </div>

    </div>


    <!-- COMPLAINTS CONTENT -->

    <div class="complaints-page">

        <div class="page-heading">

            <h1>Complaints Management</h1>

            <p>Manage and respond to user complaints.</p>

        </div>


        <!-- MESSAGE -->

        <?php if ($message !== "") { ?>

            <div class="message <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <!-- STATISTICS -->

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Complaints</h3>
                <p><?php echo (int)$total_complaints; ?></p>
            </div>

            <div class="stat-card pending-card">
                <h3>Pending</h3>
                <p><?php echo (int)$pending_complaints; ?></p>
            </div>

            <div class="stat-card progress-card">
                <h3>In Progress</h3>
                <p><?php echo (int)$progress_complaints; ?></p>
            </div>

            <div class="stat-card resolved-card">
                <h3>Resolved</h3>
                <p><?php echo (int)$resolved_complaints; ?></p>
            </div>

        </div>


        <!-- COMPLAINT LIST -->

        <div class="complaint-list">

            <?php if ($complaints->num_rows > 0) { ?>

                <?php while ($row = $complaints->fetch_assoc()) { ?>

                    <?php
                    $status_class = strtolower(
                        str_replace(" ", "-", $row["status"])
                    );
                    ?>

                    <div class="complaint-box">

                        <div class="complaint-top">

                            <h2>
                                Complaint #<?php echo (int)$row["id"]; ?>
                                - <?php echo htmlspecialchars($row["subject"]); ?>
                            </h2>

                            <span class="status status-<?php echo htmlspecialchars($status_class); ?>">
                                <?php echo htmlspecialchars($row["status"]); ?>
                            </span>

                        </div>


                        <!-- USER INFORMATION -->

                        <div class="complaint-info">

                            <div class="info-item">
                                <strong>User Name:</strong>
                                <?php echo htmlspecialchars($row["name"]); ?>
                            </div>

                            <div class="info-item">
                                <strong>Email:</strong>
                                <?php echo htmlspecialchars($row["email"]); ?>
                            </div>

                            <div class="info-item">
                                <strong>Category:</strong>
                                <?php echo htmlspecialchars($row["category"]); ?>
                            </div>

                            <div class="info-item">
                                <strong>Date:</strong>
                                <?php echo htmlspecialchars($row["created_at"]); ?>
                            </div>

                        </div>


                        <!-- DESCRIPTION -->

                        <div class="description-box">

                            <h4>Complaint Description</h4>

                            <?php
                            echo nl2br(htmlspecialchars($row["description"]));
                            ?>

                        </div>


                        <!-- UPDATE FORM -->

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                            >

                            <input type="hidden" name="action" value="update">

                            <input
                                type="hidden"
                                name="complaint_id"
                                value="<?php echo (int)$row["id"]; ?>"
                            >


                            <div class="form-group">

                                <label>Update Complaint Status</label>

                                <select name="status" required>

                                    <option value="Pending"
                                        <?php echo $row["status"] === "Pending" ? "selected" : ""; ?>>
                                        Pending
                                    </option>

                                    <option value="In Progress"
                                        <?php echo $row["status"] === "In Progress" ? "selected" : ""; ?>>
                                        In Progress
                                    </option>

                                    <option value="Resolved"
                                        <?php echo $row["status"] === "Resolved" ? "selected" : ""; ?>>
                                        Resolved
                                    </option>

                                    <option value="Rejected"
                                        <?php echo $row["status"] === "Rejected" ? "selected" : ""; ?>>
                                        Rejected
                                    </option>

                                </select>

                            </div>


                            <div class="form-group">

                                <label>Admin Reply</label>

                                <textarea
                                    name="admin_reply"
                                    placeholder="Write your reply to the user..."
                                ><?php echo htmlspecialchars($row["admin_reply"] ?? ""); ?></textarea>

                            </div>


                            <div class="complaint-actions">

                                <button type="submit" class="update-btn">
                                    Update Complaint
                                </button>

                            </div>

                        </form>


                        <!-- DELETE FORM -->

                        <form
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this complaint?');"
                            style="margin-top: 12px;"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                            >

                            <input type="hidden" name="action" value="delete">

                            <input
                                type="hidden"
                                name="complaint_id"
                                value="<?php echo (int)$row["id"]; ?>"
                            >

                            <button type="submit" class="delete-btn">
                                Delete Complaint
                            </button>

                        </form>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <div class="empty-message">
                    <h3>No Complaints Found</h3>
                    <p>There are currently no complaints submitted by users.</p>
                </div>

            <?php } ?>

        </div>

    </div>

</div>

</body>
</html>
