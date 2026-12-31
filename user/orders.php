<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

$user_email = $_SESSION["user_email"] ?? "";

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

// Get orders of logged-in user
$stmt = $conn->prepare("
    SELECT
        id,
        customer_name,
        customer_email,
        customer_phone,
        customer_address,
        total_amount,
        status,
        created_at,

        CASE
            WHEN created_at <= NOW()
             AND created_at > DATE_SUB(NOW(), INTERVAL 2 HOUR)
             AND LOWER(TRIM(status)) = 'pending'
            THEN 1
            ELSE 0
        END AS can_cancel

    FROM orders
    WHERE customer_email = ?
    ORDER BY id DESC
");

$stmt->bind_param("s", $user_email);
$stmt->execute();

$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Orders - BookStore</title>

    <link rel="stylesheet" href="orders.css">

    <style>
        .view-btn {
            display: inline-block;
            padding: 7px 14px;
            margin: 3px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            transition: 0.2s;
            border: none;
        }

        .view-btn:hover {
            background: #1d4ed8;
        }

        .cancel-btn {
            display: inline-block;
            padding: 7px 12px;
            margin: 3px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
        }

        .cancel-btn:hover {
            background: #b91c1c;
        }

        .success-message,
        .error-message {
            padding: 12px 15px;
            margin: 15px 0;
            border-radius: 6px;
            font-size: 14px;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .action-buttons {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }

        .action-buttons form {
            display: inline-block;
            margin: 0;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">

    <div class="logo">
        📖 BookStore
    </div>

    <div class="nav-links">
        <a href="home.php">Home</a>
        <a href="books.php">Books</a>
        <a href="orders.php" class="active">My Orders</a>
        <a href="submit_complaint.php">Report</a>
        <a href="my_complaints.php">Complaints</a>
        <?php render_cart_link(); ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

</nav>


<!-- ORDERS SECTION -->
<div class="orders-container">

    <h1>My Orders</h1>

    <p class="subtitle">
        View and manage your order history
    </p>

    <!-- SUCCESS MESSAGE -->
    <?php if ($success !== "") { ?>
        <div class="success-message">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php } ?>

    <!-- ERROR MESSAGE -->
    <?php if ($error !== "") { ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php } ?>


    <?php if ($orders->num_rows > 0) { ?>

        <div class="orders-table-container">

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Customer</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($order = $orders->fetch_assoc()) { ?>

                        <tr>

                            <!-- ORDER ID -->
                            <td>
                                #<?php echo (int)$order["id"]; ?>
                            </td>

                            <!-- DATE -->
                            <td>
                                <?php
                                $order_time = strtotime($order["created_at"]);

                                echo $order_time !== false
                                    ? date("Y-m-d", $order_time)
                                    : "N/A";
                                ?>
                            </td>

                            <!-- TOTAL -->
                            <td>
                                Rs.
                                <?php
                                echo number_format(
                                    (float)$order["total_amount"],
                                    2
                                );
                                ?>
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="status <?php
                                    echo htmlspecialchars(
                                        strtolower(trim($order["status"]))
                                    );
                                ?>">
                                    <?php
                                    echo htmlspecialchars($order["status"]);
                                    ?>
                                </span>
                            </td>

                            <!-- CUSTOMER -->
                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $order["customer_name"]
                                );
                                ?>
                            </td>

                            <!-- ACTION -->
                            <td>

                                <div class="action-buttons">

                                    <!-- VIEW BUTTON -->
                                    <a
                                        href="order_details.php?id=<?php
                                            echo (int)$order["id"];
                                        ?>"
                                        class="view-btn"
                                    >
                                        View
                                    </a>

                                    <!-- CANCEL BUTTON -->
                                    <?php if ((int)$order["can_cancel"] === 1) { ?>

                                        <form
                                            action="cancel_order.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to cancel this order?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?php
                                                    echo (int)$order["id"];
                                                ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="cancel-btn"
                                            >
                                                Cancel Order
                                            </button>

                                        </form>

                                    <?php } ?>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    <?php } else { ?>

        <!-- NO ORDERS -->
        <div class="empty-orders">

            <div class="empty-icon">📦</div>

            <h2>No Orders Yet</h2>

            <p>
                You haven't placed any orders yet.
            </p>

            <a href="books.php" class="shop-btn">
                Browse Books
            </a>

        </div>

    <?php } ?>

</div>


<!-- FOOTER -->
<footer>
    <p>
        © 2026 BookStore. All rights reserved.
    </p>
</footer>

</body>
</html>