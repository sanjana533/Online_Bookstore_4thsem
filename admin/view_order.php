<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: orders.php");
    exit();
}

$id = intval($_GET["id"]);

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: orders.php");
    exit();
}

$order = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>View Order - Admin</title>

    <link rel="stylesheet" href="orders.css">

</head>

<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">
            📚
        </div>

        <ul>

            <li>
                <a href="dashboard.php">
                    🏠
                    <span>Dashboard</span>
                </a>
            </li>

            <li>
                <a href="books.php">
                    📚
                    <span>Books</span>
                </a>
            </li>

            <li class="active">
                <a href="orders.php">
                    🛒
                    <span>Orders</span>
                </a>
            </li>

            <li>
                <a href="#">
                    👥
                    <span>Customers</span>
                </a>
            </li>

            <li>
                <a href="#">
                    ⚙️
                    <span>Settings</span>
                </a>
            </li>

            <li>
                <a href="logout.php">
                    🚪
                    <span>Logout</span>
                </a>
            </li>

        </ul>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <h2>Order Details</h2>
            </div>

            <div class="admin-info">
                Admin
            </div>

        </header>


        <!-- ORDER DETAILS -->
        <div class="orders-container">

            <div class="page-header">

                <div>

                    <h1>Order Details</h1>

                    <p>
                        View complete information about this order.
                    </p>

                </div>

            </div>


            <div class="order-details-card">

                <div class="detail-row">

                    <strong>Order ID:</strong>

                    <span>
                        #<?php echo $order['id']; ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Customer Name:</strong>

                    <span>
                        <?php
                        echo htmlspecialchars(
                            $order['customer_name']
                        );
                        ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Email:</strong>

                    <span>
                        <?php
                        echo htmlspecialchars(
                            $order['customer_email']
                        );
                        ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Phone:</strong>

                    <span>
                        <?php
                        echo htmlspecialchars(
                            $order['customer_phone']
                        );
                        ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Address:</strong>

                    <span>
                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $order['customer_address']
                            )
                        );
                        ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Total Amount:</strong>

                    <span>
                        Rs.
                        <?php
                        echo number_format(
                            $order['total_amount'],
                            2
                        );
                        ?>
                    </span>

                </div>


                <div class="detail-row">

                    <strong>Status:</strong>

                    <span class="status-badge">

                        <?php
                        echo htmlspecialchars(
                            $order['status']
                        );
                        ?>

                    </span>

                </div>


                <div class="detail-row">

                    <strong>Order Date:</strong>

                    <span>
                        <?php
                        echo htmlspecialchars(
                            $order['created_at']
                        );
                        ?>
                    </span>

                </div>


                <div class="details-actions">

                    <a href="orders.php"
                       class="back-btn">
                        ← Back to Orders
                    </a>

                </div>

            </div>

        </div>

    </main>

</body>

</html>