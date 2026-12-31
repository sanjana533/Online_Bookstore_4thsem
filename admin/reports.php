<?php
session_start();
include "../config/db.php";

// Admin Login Check
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Date Filter
$start_date = $_GET["start_date"] ?? "";
$end_date = $_GET["end_date"] ?? "";

$from_date = !empty($start_date) ? $start_date : "2000-01-01";
$to_date = !empty($end_date) ? $end_date : date("Y-m-d");

// Validate dates
$valid_start = DateTime::createFromFormat("!Y-m-d", $from_date);
$valid_end = DateTime::createFromFormat("!Y-m-d", $to_date);

if (
    !$valid_start ||
    !$valid_end ||
    $valid_start->format("Y-m-d") !== $from_date ||
    $valid_end->format("Y-m-d") !== $to_date ||
    $from_date > $to_date
) {
    die("Invalid date range.");
}

// ================= TOTAL ORDERS =================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$total_orders = $stmt->get_result()->fetch_assoc()["total"];

// ================= PENDING ORDERS =================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE status = 'Pending'
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$pending_orders = $stmt->get_result()->fetch_assoc()["total"];

// ================= APPROVED ORDERS =================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE status = 'Approved'
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$approved_orders = $stmt->get_result()->fetch_assoc()["total"];

// ================= CANCELLED ORDERS =================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE status = 'Cancelled'
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$cancelled_orders = $stmt->get_result()->fetch_assoc()["total"];

// ================= TOTAL SALES =================

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_amount), 0) AS revenue
    FROM orders
    WHERE status = 'Approved'
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$total_sales = $stmt->get_result()->fetch_assoc()["revenue"];

// ================= BOOK INFORMATION =================

$total_books = $conn->query("
    SELECT COUNT(*) AS total FROM books
")->fetch_assoc()["total"];

$total_stock = $conn->query("
    SELECT COALESCE(SUM(stock), 0) AS total FROM books
")->fetch_assoc()["total"];

$low_stock = $conn->query("
    SELECT COUNT(*) AS total
    FROM books
    WHERE stock <= 5
")->fetch_assoc()["total"];

// ================= TOTAL USERS =================

$total_users = $conn->query("
    SELECT COUNT(*) AS total FROM users
")->fetch_assoc()["total"];

// ================= MONTHLY SALES =================

$stmt = $conn->prepare("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month,
        COUNT(*) AS total_orders,
        SUM(total_amount) AS total_sales
    FROM orders
    WHERE status = 'Approved'
    AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$monthly_result = $stmt->get_result();

// ================= RECENT ORDERS =================

$stmt = $conn->prepare("
    SELECT id, customer_name, total_amount, status, created_at
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
    ORDER BY created_at DESC
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$orders_result = $stmt->get_result();

// ================= BOOK STOCK REPORT =================

$books_result = $conn->query("
    SELECT id, title, author, category, price, stock
    FROM books
    ORDER BY title ASC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports - BookStore Admin</title>

<link rel="stylesheet" href="dashboard.css">

<style>

/* ================= REPORT PAGE ================= */

.report-page {
    padding: 25px 30px;
}

/* ================= HEADER ================= */

.report-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.report-header h1 {
    color: #292947;
    margin-bottom: 7px;
}

.report-header p {
    color: #777;
    font-size: 14px;
}

.print-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.print-btn:hover {
    background: #1d4ed8;
}

/* ================= DATE FILTER ================= */

.filter-box {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 14px;
    color: #292947;
}

.filter-group input {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
    outline: none;
}

.filter-group input:focus {
    border-color: #6200ee;
}

.filter-btn {
    background: #16a34a;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 6px;
    cursor: pointer;
}

.filter-btn:hover {
    background: #15803d;
}

.reset-btn {
    padding: 11px 18px;
    background: #eee;
    color: #333;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
}

/* ================= SUMMARY CARDS ================= */

.summary-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border-left: 4px solid #6200ee;
}

.summary-card h3 {
    color: #777;
    font-size: 14px;
    font-weight: 500;
    margin: 0 0 12px;
}

.summary-card h2 {
    margin: 0;
    font-size: 25px;
    color: #292947;
    overflow-wrap: anywhere;
}

.sales-card {
    border-left-color: #28a745;
}

.pending-card {
    border-left-color: #f0ad4e;
}

.approved-card {
    border-left-color: #17a2b8;
}

.cancelled-card {
    border-left-color: #dc3545;
}

.stock-card {
    border-left-color: #3498db;
}

/* ================= REPORT SECTIONS ================= */

.section-box {
    background: white;
    padding: 23px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    overflow-x: auto;
}

.section-box h2 {
    margin-top: 0;
    margin-bottom: 20px;
    color: #292947;
    font-size: 19px;
}

/* ================= TABLE ================= */

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th,
td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

th {
    background: #f7f7fb;
    color: #292947;
    font-weight: 600;
}

td {
    color: #555;
}

tr:hover td {
    background: #fafafa;
}

/* ================= STATUS ================= */

.status {
    padding: 6px 11px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: bold;
    display: inline-block;
}

.Pending {
    background: #fff3cd;
    color: #856404;
}

.Approved {
    background: #d4edda;
    color: #155724;
}

.Cancelled {
    background: #f8d7da;
    color: #721c24;
}

.other-status {
    background: #e2e3e5;
    color: #383d41;
}

/* ================= NOTES ================= */

.report-note {
    color: #777;
    font-size: 13px;
    margin-top: 15px;
}

.empty-data {
    text-align: center;
    color: #888;
    padding: 25px;
}

/* ================= RESPONSIVE ================= */

@media(max-width: 1100px) {

    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 700px) {

    .report-page {
        padding: 18px;
    }

    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .summary-card {
        padding: 16px;
    }

    .summary-card h2 {
        font-size: 21px;
    }

    .filter-box {
        align-items: stretch;
    }

    .filter-group input {
        width: 100%;
    }

    .filter-group {
        width: 100%;
    }

}

@media(max-width: 420px) {

    .summary-cards {
        grid-template-columns: 1fr;
    }

}

/* ================= PRINT ================= */

@media print {

    body {
        background: white;
    }

    .sidebar,
    .topbar,
    .filter-box,
    .report-actions {
        display: none !important;
    }

    .main-content {
        margin-left: 0 !important;
    }

    .report-page {
        padding: 10px;
    }

    .section-box,
    .summary-card {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
    }

    table {
        min-width: 100%;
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

        <li>
            <a href="complaints.php">
                <span>📝</span>
                Complaints
            </a>
        </li>

        <li class="active">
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


    <!-- REPORT CONTENT -->

    <div class="report-page">

        <!-- HEADER -->

        <div class="report-header">

            <div>

                <h1>Reports</h1>

                <p>View and analyze your bookstore performance.</p>

            </div>

            <div class="report-actions">

                <button class="print-btn" onclick="window.print()">
                    🖨 Print / Save PDF
                </button>

            </div>

        </div>


        <!-- DATE FILTER -->

        <form method="GET" class="filter-box">

            <div class="filter-group">

                <label>Start Date</label>

                <input
                    type="date"
                    name="start_date"
                    value="<?php echo htmlspecialchars($start_date); ?>"
                >

            </div>

            <div class="filter-group">

                <label>End Date</label>

                <input
                    type="date"
                    name="end_date"
                    value="<?php echo htmlspecialchars($end_date); ?>"
                >

            </div>

            <button type="submit" class="filter-btn">
                Apply Filter
            </button>

            <a href="reports.php" class="reset-btn">
                Reset
            </a>

        </form>


        <!-- SUMMARY CARDS -->

        <div class="summary-cards">

            <div class="summary-card sales-card">

                <h3>Total Sales</h3>

                <h2>
                    Rs. <?php echo number_format((float)$total_sales, 2); ?>
                </h2>

            </div>

            <div class="summary-card">

                <h3>Total Orders</h3>

                <h2><?php echo (int)$total_orders; ?></h2>

            </div>

            <div class="summary-card pending-card">

                <h3>Pending Orders</h3>

                <h2><?php echo (int)$pending_orders; ?></h2>

            </div>

            <div class="summary-card approved-card">

                <h3>Approved Orders</h3>

                <h2><?php echo (int)$approved_orders; ?></h2>

            </div>

            <div class="summary-card cancelled-card">

                <h3>Cancelled Orders</h3>

                <h2><?php echo (int)$cancelled_orders; ?></h2>

            </div>

            <div class="summary-card stock-card">

                <h3>Total Books</h3>

                <h2><?php echo (int)$total_books; ?></h2>

            </div>

            <div class="summary-card stock-card">

                <h3>Total Stock</h3>

                <h2><?php echo (int)$total_stock; ?></h2>

            </div>

            <div class="summary-card pending-card">

                <h3>Low Stock Books</h3>

                <h2><?php echo (int)$low_stock; ?></h2>

            </div>

            <div class="summary-card approved-card">

                <h3>Registered Users</h3>

                <h2><?php echo (int)$total_users; ?></h2>

            </div>

        </div>


        <!-- MONTHLY SALES REPORT -->

        <div class="section-box">

            <h2>Monthly Sales Report</h2>

            <table>

                <tr>
                    <th>Month</th>
                    <th>Total Orders</th>
                    <th>Total Sales</th>
                </tr>

                <?php if ($monthly_result->num_rows > 0) { ?>

                    <?php while ($row = $monthly_result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row["month"]); ?>
                            </td>

                            <td>
                                <?php echo (int)$row["total_orders"]; ?>
                            </td>

                            <td>
                                Rs. <?php echo number_format((float)$row["total_sales"], 2); ?>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="3" class="empty-data">
                            No monthly sales data found.
                        </td>
                    </tr>

                <?php } ?>

            </table>

            <p class="report-note">
                Monthly sales include approved orders only.
            </p>

        </div>


        <!-- ORDER REPORT -->

        <div class="section-box">

            <h2>Order Report</h2>

            <table>

                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Order Date</th>
                </tr>

                <?php if ($orders_result->num_rows > 0) { ?>

                    <?php while ($row = $orders_result->fetch_assoc()) { ?>

                        <?php

                        $status_class = in_array(
                            $row["status"],
                            ["Pending", "Approved", "Cancelled"],
                            true
                        ) ? $row["status"] : "other-status";

                        ?>

                        <tr>

                            <td>
                                #<?php echo (int)$row["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["customer_name"]); ?>
                            </td>

                            <td>
                                Rs. <?php echo number_format((float)$row["total_amount"], 2); ?>
                            </td>

                            <td>

                                <span class="status <?php echo $status_class; ?>">

                                    <?php echo htmlspecialchars($row["status"]); ?>

                                </span>

                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($row["created_at"])); ?>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5" class="empty-data">
                            No orders found for this date range.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>


        <!-- BOOK STOCK REPORT -->

        <div class="section-box">

            <h2>Book & Stock Report</h2>

            <table>

                <tr>
                    <th>Book ID</th>
                    <th>Book Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                </tr>

                <?php if ($books_result->num_rows > 0) { ?>

                    <?php while ($book = $books_result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo (int)$book["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($book["title"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($book["author"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($book["category"]); ?>
                            </td>

                            <td>
                                Rs. <?php echo number_format((float)$book["price"], 2); ?>
                            </td>

                            <td>
                                <?php echo (int)$book["stock"]; ?>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" class="empty-data">
                            No books found.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
