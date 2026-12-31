<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

$user_email = $_SESSION["user_email"] ?? "";

// Check order ID
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    header("Location: orders.php");
    exit();
}

$order_id = (int)$_GET["id"];

// ==========================================
// GET ORDER INFORMATION
// ==========================================

$stmt = $conn->prepare("
    SELECT
        id,
        customer_name,
        customer_email,
        customer_phone,
        customer_address,
        total_amount,
        status,
        created_at
    FROM orders
    WHERE id = ? AND customer_email = ?
");

$stmt->bind_param("is", $order_id, $user_email);
$stmt->execute();

$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: orders.php");
    exit();
}

$order = $order_result->fetch_assoc();
$stmt->close();

// Normalize status
$current_status = strtolower(trim($order["status"]));

// ==========================================
// GET ORDER ITEMS
// ==========================================

$item_stmt = $conn->prepare("
    SELECT
        id,
        book_id,
        title,
        author,
        price,
        quantity,
        subtotal,
        image
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
");

$item_stmt->bind_param("i", $order_id);
$item_stmt->execute();

$order_items = $item_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Details - BookStore</title>

    <link rel="stylesheet" href="orders.css">

    <style>

        /* ORDER DETAILS PAGE */

        .order-details-container {
            width: 94%;
            max-width: 1000px;
            margin: 25px auto;
        }

        .back-orders {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }

        .back-orders:hover {
            text-decoration: underline;
        }

        /* ORDER HEADER */

        .order-header {
            background: white;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .order-header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .order-header h1 {
            margin: 0;
            font-size: 28px;
        }

        .order-date {
            color: #666;
            margin-top: 5px;
            font-size: 14px;
        }

        /* CUSTOMER INFORMATION */

        .customer-info {
            background: white;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .customer-info h2,
        .ordered-books h2,
        .order-tracking h2 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .customer-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .customer-item {
            padding: 6px 0;
        }

        .customer-item strong {
            display: block;
            margin-bottom: 3px;
            color: #333;
            font-size: 14px;
        }

        .customer-item span {
            color: #666;
            font-size: 14px;
        }

        /* ORDER ITEMS */

        .ordered-books {
            background: white;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .book-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .book-image {
            width: 70px;
            height: 90px;
            border-radius: 6px;
            overflow: hidden;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-placeholder {
            font-size: 30px;
        }

        .book-info {
            flex: 1;
        }

        .book-info h3 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .book-info p {
            margin: 3px 0;
            color: #666;
            font-size: 13px;
        }

        .book-price {
            text-align: right;
            min-width: 120px;
        }

        .book-price p {
            margin: 3px 0;
            color: #666;
            font-size: 13px;
        }

        .book-price strong {
            font-size: 15px;
        }

        /* ORDER TOTAL */

        .order-total {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 25px;
            padding-top: 14px;
            margin-top: 8px;
            border-top: 1px solid #eee;
            font-size: 16px;
        }

        .order-total strong {
            font-size: 18px;
        }

        /* STATUS BADGES */

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status.approved {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status.cancelled {
            background: #f8d7da;
            color: #842029;
        }

        /* ORDER TRACKING */

        .order-tracking {
            background: white;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .tracking {
            display: flex;
            align-items: center;
            width: 100%;
        }

        .tracking-step {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .tracking-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
        }

        .tracking-step.active .tracking-circle {
            background: #2563eb;
            color: white;
        }

        .tracking-text {
            display: flex;
            flex-direction: column;
        }

        .tracking-text strong {
            font-size: 14px;
            color: #333;
        }

        .tracking-text span {
            font-size: 11px;
            color: #777;
            margin-top: 2px;
        }

        .tracking-line {
            flex: 1;
            height: 3px;
            background: #e5e7eb;
            margin: 0 12px;
        }

        .tracking-line.active {
            background: #2563eb;
        }

        /* CANCELLED MESSAGE */

        .cancelled-status {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
        }

        .tracking-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #f8d7da;
            color: #842029;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .cancelled-status h3 {
            margin: 0 0 3px;
            color: #842029;
        }

        .cancelled-status p {
            margin: 0;
            font-size: 13px;
            color: #666;
        }

        .no-items {
            text-align: center;
            padding: 30px;
            color: #666;
        }

        /* RESPONSIVE */

        @media (max-width: 700px) {

            .customer-grid {
                grid-template-columns: 1fr;
            }

            .order-header-top {
                flex-direction: column;
                align-items: flex-start;
            }

            .tracking {
                flex-direction: column;
                align-items: flex-start;
            }

            .tracking-line {
                width: 3px;
                height: 25px;
                margin: 3px 0 3px 15px;
                flex: none;
            }

            .tracking-step {
                width: 100%;
            }

            .book-item {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .book-price {
                min-width: 90px;
                margin-left: auto;
            }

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

        <?php render_cart_link(); ?>

        <a href="orders.php" class="active">My Orders</a>

        <a href="profile.php">Profile</a>

        <a href="logout.php" class="logout-btn">Logout</a>

    </div>

</nav>


<!-- ORDER DETAILS -->

<div class="order-details-container">

    <a href="orders.php" class="back-orders">
        ← Back to My Orders
    </a>


    <!-- ORDER HEADER -->

    <div class="order-header">

        <div class="order-header-top">

            <div>

                <h1>
                    Order #<?php echo (int)$order["id"]; ?>
                </h1>

                <p class="order-date">

                    Ordered on:

                    <?php
                    $date = strtotime($order["created_at"]);

                    echo $date !== false
                        ? date("Y-m-d H:i", $date)
                        : "N/A";
                    ?>

                </p>

            </div>

            <div>

                <span class="status <?php
                    echo htmlspecialchars($current_status);
                ?>">
                    <?php
                    echo htmlspecialchars($order["status"]);
                    ?>
                </span>

            </div>

        </div>

    </div>


    <!-- CUSTOMER INFORMATION -->

    <div class="customer-info">

        <h2>Customer Information</h2>

        <div class="customer-grid">

            <div class="customer-item">
                <strong>Name</strong>
                <span>
                    <?php echo htmlspecialchars($order["customer_name"]); ?>
                </span>
            </div>

            <div class="customer-item">
                <strong>Email</strong>
                <span>
                    <?php echo htmlspecialchars($order["customer_email"]); ?>
                </span>
            </div>

            <div class="customer-item">
                <strong>Phone</strong>
                <span>
                    <?php echo htmlspecialchars($order["customer_phone"]); ?>
                </span>
            </div>

            <div class="customer-item">
                <strong>Address</strong>
                <span>
                    <?php
                    echo nl2br(
                        htmlspecialchars($order["customer_address"])
                    );
                    ?>
                </span>
            </div>

        </div>

    </div>


    <!-- ORDER STATUS TRACKING -->

    <div class="order-tracking">

        <h2>Order Status</h2>

        <?php if ($current_status === "cancelled") { ?>

            <div class="cancelled-status">

                <div class="tracking-icon">
                    ✕
                </div>

                <div>
                    <h3>Order Cancelled</h3>

                    <p>
                        This order has been cancelled.
                    </p>
                </div>

            </div>

        <?php } elseif (
            $current_status === "pending" ||
            $current_status === "approved"
        ) { ?>

            <?php
            $current_step = (
                $current_status === "approved"
            ) ? 2 : 1;
            ?>

            <div class="tracking">

                <!-- PENDING -->

                <div class="tracking-step active">

                    <div class="tracking-circle">
                        ✓
                    </div>

                    <div class="tracking-text">

                        <strong>Pending</strong>

                        <span>
                            Order received
                        </span>

                    </div>

                </div>


                <div class="tracking-line <?php
                    echo ($current_step >= 2) ? "active" : "";
                ?>"></div>


                <!-- APPROVED -->

                <div class="tracking-step <?php
                    echo ($current_step >= 2) ? "active" : "";
                ?>">

                    <div class="tracking-circle">
                        <?php
                        echo ($current_step >= 2) ? "✓" : "2";
                        ?>
                    </div>

                    <div class="tracking-text">

                        <strong>Approved</strong>

                        <span>
                            Order approved by admin
                        </span>

                    </div>

                </div>

            </div>

        <?php } else { ?>

            <p>
                Order status:
                <?php echo htmlspecialchars($order["status"]); ?>
            </p>

        <?php } ?>

    </div>


    <!-- ORDERED BOOKS -->

    <div class="ordered-books">

        <h2>Ordered Books</h2>

        <?php if ($order_items->num_rows > 0) { ?>

            <?php while ($item = $order_items->fetch_assoc()) { ?>

                <div class="book-item">

                    <!-- BOOK IMAGE -->

                    <div class="book-image">

                        <?php
                        $image_path =
                            "../uploads/books/" . $item["image"];

                        if (
                            !empty($item["image"]) &&
                            file_exists($image_path)
                        ) {
                        ?>

                            <img
                                src="<?php echo htmlspecialchars($image_path); ?>"
                                alt="<?php echo htmlspecialchars($item["title"]); ?>"
                            >

                        <?php } else { ?>

                            <div class="book-placeholder">
                                📖
                            </div>

                        <?php } ?>

                    </div>


                    <!-- BOOK INFORMATION -->

                    <div class="book-info">

                        <h3>
                            <?php echo htmlspecialchars($item["title"]); ?>
                        </h3>

                        <p>
                            Author:
                            <?php echo htmlspecialchars($item["author"]); ?>
                        </p>

                        <p>
                            Quantity:
                            <?php echo (int)$item["quantity"]; ?>
                        </p>

                    </div>


                    <!-- PRICE -->

                    <div class="book-price">

                        <p>

                            Rs.
                            <?php
                            echo number_format(
                                (float)$item["price"],
                                2
                            );
                            ?>

                            ×

                            <?php echo (int)$item["quantity"]; ?>

                        </p>

                        <strong>

                            Rs.
                            <?php
                            echo number_format(
                                (float)$item["subtotal"],
                                2
                            );
                            ?>

                        </strong>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="no-items">
                No books found for this order.
            </div>

        <?php } ?>


        <!-- ORDER TOTAL -->

        <div class="order-total">

            <span>Total Amount</span>

            <strong>
                Rs.
                <?php
                echo number_format(
                    (float)$order["total_amount"],
                    2
                );
                ?>
            </strong>

        </div>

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