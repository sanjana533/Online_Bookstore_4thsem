
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");


// ================= NOTIFICATIONS =================

$notification_count_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM admin_notifications
    WHERE is_read = 0
");

$notification_count = 0;

if ($notification_count_result) {
    $notification_count = (int)$notification_count_result
        ->fetch_assoc()["total"];
}


// Fetch latest notifications
$notifications = $conn->query("
    SELECT *
    FROM admin_notifications
    ORDER BY id DESC
    LIMIT 10
");


// ================= TOTAL BOOKS =================

$books_result = $conn->query("
    SELECT COUNT(*) AS total FROM books
");

$total_books = $books_result->fetch_assoc()["total"];


// ================= TOTAL ORDERS =================

$orders_result = $conn->query("
    SELECT COUNT(*) AS total FROM orders
");

$total_orders = $orders_result->fetch_assoc()["total"];


// ================= TOTAL USERS =================

$users_result = $conn->query("
    SELECT COUNT(*) AS total FROM users
");

$total_users = $users_result->fetch_assoc()["total"];


// ================= TOTAL COMPLAINTS =================

$complaints_result = $conn->query("
    SELECT COUNT(*) AS total FROM complaints
");

$total_complaints = $complaints_result->fetch_assoc()["total"];


// ================= TOTAL REVENUE =================

$revenue_result = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total
    FROM orders
    WHERE status = 'Completed'
");

$total_revenue = $revenue_result->fetch_assoc()["total"];


// ================= RECENT ORDERS =================

$recent_orders = $conn->query("
    SELECT id, customer_name, created_at, total_amount, status
    FROM orders
    ORDER BY id DESC
    LIMIT 5
");


// ================= SALES OVERVIEW =================

$sales_result = $conn->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status = 'Completed'
");

$sales_data = $sales_result->fetch_assoc();

$sales_orders = $sales_data["total_orders"];
$sales_amount = $sales_data["total_sales"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - BookStore</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>

        /* ================= NOTIFICATION ================= */

        .notification-wrapper {
            position: relative;
        }

        .notification {
            position: relative;
            border: none;
            background: #f3f5f9;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            font-size: 19px;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e63946;
            color: white;
            font-size: 11px;
            min-width: 19px;
            height: 19px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-dropdown {
            display: none;
            position: absolute;
            top: 52px;
            right: 0;
            width: 350px;
            max-height: 430px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
            z-index: 1000;
            overflow: hidden;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-header {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }

        .notification-header h3 {
            margin: 0;
            font-size: 17px;
            color: #202b3f;
        }

        .notification-header span {
            font-size: 12px;
            color: #3157a4;
        }

        .notification-list {
            max-height: 350px;
            overflow-y: auto;
        }

        .notification-item {
            display: flex;
            gap: 12px;
            padding: 15px;
            text-decoration: none;
            color: #333;
            border-bottom: 1px solid #eee;
        }

        .notification-item:hover {
            background: #f5f7fb;
        }

        .notification-item.unread {
            background: #eef4ff;
        }

        .notification-icon {
            font-size: 20px;
        }

        .notification-details {
            flex: 1;
        }

        .notification-details h4 {
            margin: 0 0 5px;
            font-size: 14px;
        }

        .notification-details p {
            margin: 0 0 6px;
            font-size: 12px;
            color: #666;
            line-height: 1.5;
        }

        .notification-details small {
            color: #999;
            font-size: 11px;
        }

        .no-notifications {
            padding: 25px;
            text-align: center;
            color: #888;
            font-size: 13px;
        }

        .sales-summary {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .sales-summary-item {
            padding: 15px;
            background: #f7f8fc;
            border-radius: 8px;
        }

        .sales-summary-item p {
            margin: 0 0 8px;
            color: #777;
            font-size: 13px;
        }

        .sales-summary-item h3 {
            margin: 0;
            color: #202b3f;
            font-size: 22px;
        }

        @media (max-width: 500px) {
            .notification-dropdown {
                width: 290px;
                right: -60px;
            }
        }

    </style>

</head>

<body>


<!-- ================= SIDEBAR ================= -->

<div class="sidebar">

    <div class="brand">

        <div class="book-icon">
            📖
        </div>

        <div>
            <h2>BookStore</h2>
            <span>Admin Panel</span>
        </div>

    </div>


    <ul class="menu">

        <li class="active">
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


    <!-- ================= TOPBAR ================= -->

    <div class="topbar">

        <div class="menu-button">
            ☰
        </div>

        <div class="top-right">


            <!-- NOTIFICATION BELL -->

            <div class="notification-wrapper">

                <button
                    type="button"
                    class="notification"
                    id="notificationBtn"
                >

                    🔔

                    <?php if ($notification_count > 0) { ?>

                        <span class="notification-badge">
                            <?php echo $notification_count; ?>
                        </span>

                    <?php } ?>

                </button>


                <!-- NOTIFICATION DROPDOWN -->

                <div
                    class="notification-dropdown"
                    id="notificationDropdown"
                >

                    <div class="notification-header">

                        <h3>Notifications</h3>

                        <span>
                            <?php echo $notification_count; ?> Unread
                        </span>

                    </div>


                    <div class="notification-list">

                        <?php if ($notifications && $notifications->num_rows > 0) { ?>

                            <?php while ($notification = $notifications->fetch_assoc()) { ?>

                                <a
                                    href="notification_action.php?id=<?php echo (int)$notification["id"]; ?>"
                                    class="notification-item <?php echo $notification["is_read"] == 0 ? "unread" : ""; ?>"
                                >

                                    <div class="notification-icon">
                                        🔔
                                    </div>

                                    <div class="notification-details">

                                        <h4>
                                            <?php
                                            echo htmlspecialchars(
                                                $notification["title"]
                                            );
                                            ?>
                                        </h4>

                                        <p>
                                            <?php
                                            echo htmlspecialchars(
                                                $notification["message"]
                                            );
                                            ?>
                                        </p>

                                        <small>
                                            <?php
                                            echo date(
                                                "M d, Y h:i A",
                                                strtotime($notification["created_at"])
                                            );
                                            ?>
                                        </small>

                                    </div>

                                </a>

                            <?php } ?>

                        <?php } else { ?>

                            <div class="no-notifications">
                                No notifications available.
                            </div>

                        <?php } ?>

                    </div>

                </div>

            </div>


            <!-- ADMIN PROFILE -->

            <div class="profile">

                <div class="profile-icon">
                    👤
                </div>

                <span>Admin</span>

                <span>⌄</span>

            </div>

        </div>

    </div>


    <!-- ================= PAGE HEADING ================= -->

    <div class="page-heading">

        <h1>Dashboard</h1>

        <p>Welcome back, Admin!</p>

    </div>


    <!-- ================= DASHBOARD CARDS ================= -->

    <div class="dashboard-cards">


        <!-- BOOKS -->

        <a href="books.php" class="card">

            <div class="card-icon">
                📚
            </div>

            <div>
                <h3>Books</h3>

                <p>
                    <?php echo $total_books; ?> books
                </p>
            </div>

        </a>


        <!-- CATEGORIES -->

        <a href="categories.php" class="dashboard-card">

            <div class="card-icon categories">
                📂
            </div>

            <div>
                <h3>Categories</h3>
                <p>Manage categories</p>
            </div>

        </a>


        <!-- ORDERS -->

        <a href="orders.php" class="dashboard-card">

            <div class="card-icon orders">
                🛒
            </div>

            <div>
                <h3>Orders</h3>

                <p>
                    <?php echo $total_orders; ?> orders
                </p>
            </div>

        </a>


        <!-- USERS -->

        <a href="users.php" class="dashboard-card">

            <div class="card-icon users">
                👥
            </div>

            <div>
                <h3>Users</h3>

                <p>
                    <?php echo $total_users; ?> users
                </p>
            </div>

        </a>


        <!-- REVENUE -->

        <a href="#" class="dashboard-card">

            <div class="card-icon revenue">
                💰
            </div>

            <div>
                <h3>Revenue</h3>

                <p>
                    Rs. <?php echo number_format($total_revenue, 2); ?>
                </p>
            </div>

        </a>


        <!-- COMPLAINTS -->

        <a href="complaints.php" class="dashboard-card">

            <div class="card-icon complaints">
                📝
            </div>

            <div>
                <h3>Complaints</h3>

                <p>
                    <?php echo $total_complaints; ?> complaints
                </p>
            </div>

        </a>


    </div>


    <!-- ================= LOWER SECTION ================= -->

    <div class="lower-section">


        <!-- RECENT ORDERS -->

        <div class="recent-orders">

            <div class="section-title">

                <h2>Recent Orders</h2>

                <a href="orders.php">View all</a>

            </div>


            <table>

                <thead>

                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if ($recent_orders && $recent_orders->num_rows > 0) { ?>

                        <?php while ($order = $recent_orders->fetch_assoc()) { ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$order["id"]; ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $order["customer_name"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo date(
                                        "Y-m-d",
                                        strtotime($order["created_at"])
                                    );
                                    ?>
                                </td>

                                <td>
                                    Rs.
                                    <?php
                                    echo number_format(
                                        $order["total_amount"],
                                        2
                                    );
                                    ?>
                                </td>

                                <td>

                                    <span class="order-status <?php
                                        echo strtolower($order["status"]);
                                    ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $order["status"]
                                        );
                                        ?>

                                    </span>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="5" class="empty">
                                No orders available yet.
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>


        <!-- SALES OVERVIEW -->

        <div class="sales-overview">

            <div class="section-title">

                <h2>Sales Overview</h2>

            </div>


            <div class="sales-summary">

                <div class="sales-summary-item">

                    <p>Completed Orders</p>

                    <h3>
                        <?php echo $sales_orders; ?>
                    </h3>

                </div>


                <div class="sales-summary-item">

                    <p>Total Sales</p>

                    <h3>
                        Rs.
                        <?php
                        echo number_format(
                            $sales_amount,
                            2
                        );
                        ?>
                    </h3>

                </div>


                <div class="sales-summary-item">

                    <p>Total Registered Users</p>

                    <h3>
                        <?php echo $total_users; ?>
                    </h3>

                </div>

            </div>

        </div>


    </div>

</div>


<!-- ================= NOTIFICATION JAVASCRIPT ================= -->

<script>

const notificationBtn =
    document.getElementById("notificationBtn");

const notificationDropdown =
    document.getElementById("notificationDropdown");


notificationBtn.addEventListener("click", function(event) {

    event.stopPropagation();

    notificationDropdown.classList.toggle("show");

});


document.addEventListener("click", function(event) {

    if (
        !notificationDropdown.contains(event.target) &&
        !notificationBtn.contains(event.target)
    ) {

        notificationDropdown.classList.remove("show");

    }

});

</script>


</body>
</html>
