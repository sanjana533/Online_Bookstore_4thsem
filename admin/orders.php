<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

$sql = "SELECT * FROM orders ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Orders Management - BookStore</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>

        /* ================= ORDERS PAGE ================= */

        .orders-content {
            padding: 0 30px 30px;
        }

        .orders-heading {
            padding: 25px 30px 20px;
        }

        .orders-heading h1 {
            font-size: 28px;
            color: #222;
            margin-bottom: 5px;
        }

        .orders-heading p {
            font-size: 14px;
            color: #777;
        }

        /* MESSAGES */

        .success {
            margin: 0 30px 20px;
            padding: 13px 16px;
            background: #d4edda;
            color: #155724;
            border-radius: 5px;
            font-size: 14px;
        }

        .error {
            margin: 0 30px 20px;
            padding: 13px 16px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            font-size: 14px;
        }

        /* FILTER SECTION */

        .filter-section {
            background: white;
            padding: 18px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .filter-section input,
        .filter-section select {
            padding: 11px 14px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
            outline: none;
            background: white;
        }

        .filter-section input {
            flex: 1;
            min-width: 220px;
        }

        .filter-section select {
            min-width: 160px;
        }

        .filter-section input:focus,
        .filter-section select:focus {
            border-color: #3d3cc7;
        }

        /* TABLE */

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .table-container h2 {
            font-size: 17px;
            color: #222;
            margin-bottom: 18px;
        }

        .table-container table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        .table-container th {
            text-align: left;
            padding: 13px 12px;
            background: #f7f7f7;
            color: #555;
            font-size: 12px;
            font-weight: 600;
        }

        .table-container td {
            padding: 13px 12px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
            color: #444;
            vertical-align: middle;
        }

        .table-container tr:hover {
            background: #fafafa;
        }

        /* STATUS SELECT */

        .status-select {
            padding: 7px 9px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            outline: none;
        }

        .status-select.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-select.approved {
            background: #d4edda;
            color: #155724;
        }

        .status-select.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* ACTION BUTTONS */

        .view-btn,
        .delete-btn {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            margin: 2px;
        }

        .view-btn {
            background: #e3f2fd;
            color: #1565c0;
        }

        .view-btn:hover {
            background: #bbdefb;
        }

        .delete-btn {
            background: #ffebee;
            color: #c62828;
        }

        .delete-btn:hover {
            background: #ffcdd2;
        }

        /* NO DATA */

        .no-data {
            text-align: center;
            padding: 40px !important;
            color: #888 !important;
        }

        /* RESPONSIVE */

        @media (max-width: 700px) {

            .orders-content {
                padding: 0 15px 20px;
            }

            .orders-heading {
                padding: 20px 15px;
            }

            .success,
            .error {
                margin: 0 15px 20px;
            }

            .orders-heading h1 {
                font-size: 23px;
            }

            .filter-section {
                flex-direction: column;
            }

            .filter-section input,
            .filter-section select {
                width: 100%;
            }

        }

    </style>

</head>

<body>


<!-- ================= SIDEBAR ================= -->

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
                <span>🏠</span>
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
                <span>📂</span>
                Categories
            </a>
        </li>

        <li class="active">
            <a href="orders.php">
                <span>🛒</span>
                Orders
            </a>
        </li>

        <li>
            <a href="users.php">
                <span>👥</span>
                User Management
            </a>
        </li>

        <li>
            <a href="complaints.php">
                <span>📩</span>
                Complaints
            </a>
        </li>

        <li>
            <a href="reports.php">
                <span>📊</span>
                Reports
            </a>
        </li>

        <li>
            <a href="settings.php">
                <span>⚙️</span>
                Settings
            </a>
        </li>

    </ul>

    <div class="logout">

        <a href="logout.php">
            <span>🚪</span>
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

            </div>

        </div>

    </div>


    <!-- PAGE HEADING -->

    <div class="orders-heading">

        <h1>Orders Management</h1>

        <p>
            Manage customer orders and update order status.
        </p>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if ($success != ""): ?>

        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>


    <!-- ERROR MESSAGE -->

    <?php if ($error != ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <div class="orders-content">


        <!-- SEARCH AND FILTER -->

        <div class="filter-section">

            <input
                type="text"
                id="orderSearch"
                placeholder="Search customer or email..."
                onkeyup="applyFilters()"
            >

            <select
                id="statusFilter"
                onchange="applyFilters()"
            >

                <option value="">All Status</option>

                <option value="Pending">Pending</option>

                <option value="Approved">Approved</option>

                <option value="Cancelled">Cancelled</option>

            </select>

        </div>


        <!-- ORDERS TABLE -->

        <div class="table-container">

            <h2>All Orders</h2>

            <table id="ordersTable">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($order = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$order["id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order["customer_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order["customer_email"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order["customer_phone"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order["customer_address"]) ?>
                            </td>

                            <td>
                                Rs. <?= number_format($order["total_amount"], 2) ?>
                            </td>

                            <!-- STATUS -->

                            <td>

                                <form action="update_order_status.php" method="POST">

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= (int)$order["id"] ?>"
                                    >

                                    <select
                                        name="status"
                                        class="status-select"
                                        onchange="this.form.submit();"
                                    >

                                        <option
                                            value="Pending"
                                            <?= ($order["status"] === "Pending") ? "selected" : "" ?>
                                        >
                                            Pending
                                        </option>

                                        <option
                                            value="Approved"
                                            <?= ($order["status"] === "Approved") ? "selected" : "" ?>
                                        >
                                            Approved
                                        </option>

                                        <option
                                            value="Cancelled"
                                            <?= ($order["status"] === "Cancelled") ? "selected" : "" ?>
                                        >
                                            Cancelled
                                        </option>

                                    </select>

                                </form>

                            </td>

                            <!-- DATE -->

                            <td>
                                <?= htmlspecialchars($order["created_at"]) ?>
                            </td>

                            <!-- ACTION -->

                            <td>

                                <a
                                    href="view_order.php?id=<?= (int)$order["id"] ?>"
                                    class="view-btn"
                                >
                                    View
                                </a>

                                <a
                                    href="delete_order.php?id=<?= (int)$order["id"] ?>"
                                    class="delete-btn"
                                    onclick="return confirm('Are you sure you want to delete this order?');"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="9" class="no-data">
                            🛒 No orders available yet.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ================= JAVASCRIPT ================= -->

<script>

function applyFilters() {

    let search = document
        .getElementById("orderSearch")
        .value
        .toLowerCase();

    let filter = document
        .getElementById("statusFilter")
        .value
        .toLowerCase();

    let rows = document.querySelectorAll(
        "#ordersTable tbody tr"
    );

    rows.forEach(function(row) {

        let text = row.textContent.toLowerCase();

        let statusSelect = row.querySelector(".status-select");

        let status = statusSelect
            ? statusSelect.value.toLowerCase()
            : "";

        let matchesSearch = text.includes(search);

        let matchesStatus =
            filter === "" || status === filter;

        row.style.display =
            (matchesSearch && matchesStatus) ? "" : "none";

    });

}


/* STATUS COLOR */

function updateStatusColor(select) {

    select.classList.remove(
        "pending",
        "approved",
        "cancelled"
    );

    if (select.value === "Pending") {

        select.classList.add("pending");

    } else if (select.value === "Approved") {

        select.classList.add("approved");

    } else if (select.value === "Cancelled") {

        select.classList.add("cancelled");

    }

}


document.addEventListener("DOMContentLoaded", function() {

    document.querySelectorAll(".status-select").forEach(function(select) {

        updateStatusColor(select);

    });

});

</script>

</body>
</html>
