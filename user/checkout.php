<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

if (!isset($_SESSION["cart"]) || empty($_SESSION["cart"])) {
    header("Location: cart.php");
    exit();
}

$user_name = $_SESSION["user_name"] ?? "";
$user_email = $_SESSION["user_email"] ?? "";

$error = "";
$total_amount = 0;
$cart_items = [];


// ==========================================
// FUNCTION: GET LATEST CART ITEMS FROM DATABASE
// ==========================================

function getCheckoutItems($conn, $cart)
{
    $items = [];
    $total = 0;

    foreach ($cart as $book_id => $cart_item) {

        $book_id = (int)$book_id;
        $quantity = (int)($cart_item["quantity"] ?? 0);

        if ($book_id <= 0 || $quantity <= 0) {
            throw new Exception("Invalid book or quantity in your cart.");
        }

        $stmt = $conn->prepare("
            SELECT id, title, author, price, stock, image
            FROM books
            WHERE id = ?
        ");

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $book = $result->fetch_assoc();

        $stmt->close();

        if (!$book) {
            throw new Exception(
                "A book in your cart no longer exists. Please check your cart."
            );
        }

        $stock = (int)$book["stock"];

        if ($stock <= 0) {
            throw new Exception(
                $book["title"] . " is currently out of stock."
            );
        }

        if ($quantity > $stock) {
            throw new Exception(
                "Only " . $stock . " copies of " .
                $book["title"] . " are available. Please update your cart."
            );
        }

        $price = (float)$book["price"];
        $subtotal = $price * $quantity;

        $items[] = [
            "id" => (int)$book["id"],
            "title" => $book["title"],
            "author" => $book["author"],
            "price" => $price,
            "quantity" => $quantity,
            "subtotal" => $subtotal,
            "image" => $book["image"]
        ];

        $total += $subtotal;
    }

    return [
        "items" => $items,
        "total" => $total
    ];
}


// ==========================================
// LOAD CART ITEMS AND VALIDATE STOCK
// ==========================================

try {

    $checkout_data = getCheckoutItems($conn, $_SESSION["cart"]);

    $cart_items = $checkout_data["items"];
    $total_amount = $checkout_data["total"];

} catch (Exception $e) {

    $error = $e->getMessage();
}


// ==========================================
// PLACE ORDER
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === "") {

    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($phone === "" || $address === "") {

        $error = "Please enter phone number and address.";

    } else {

        $transaction_started = false;

        try {

            // Begin database transaction
            $conn->begin_transaction();
            $transaction_started = true;


            // ==========================================
            // 1. LOCK BOOK ROWS AND CHECK CURRENT STOCK
            // ==========================================

            $locked_items = [];
            $locked_total = 0;

            // Sort IDs to keep locking order consistent.
            $book_ids = array_map("intval", array_keys($_SESSION["cart"]));
            sort($book_ids);

            foreach ($book_ids as $book_id) {

                $quantity = (int)(
                    $_SESSION["cart"][$book_id]["quantity"] ?? 0
                );

                if ($quantity <= 0) {
                    throw new Exception("Invalid book quantity.");
                }

                $stmt = $conn->prepare("
                    SELECT id, title, author, price, stock, image
                    FROM books
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmt->bind_param("i", $book_id);
                $stmt->execute();

                $result = $stmt->get_result();
                $book = $result->fetch_assoc();

                $stmt->close();

                if (!$book) {
                    throw new Exception(
                        "A book in your cart no longer exists."
                    );
                }

                $stock = (int)$book["stock"];

                if ($stock <= 0) {
                    throw new Exception(
                        $book["title"] . " is currently out of stock."
                    );
                }

                if ($quantity > $stock) {
                    throw new Exception(
                        "Only " . $stock . " copies of " .
                        $book["title"] . " are available. " .
                        "Please update your cart."
                    );
                }

                $price = (float)$book["price"];
                $subtotal = $price * $quantity;

                $locked_items[] = [
                    "id" => (int)$book["id"],
                    "title" => $book["title"],
                    "author" => $book["author"],
                    "price" => $price,
                    "quantity" => $quantity,
                    "subtotal" => $subtotal,
                    "image" => $book["image"]
                ];

                $locked_total += $subtotal;
            }


            if (empty($locked_items)) {
                throw new Exception("Your cart is empty.");
            }


            // ==========================================
            // 2. INSERT ORDER
            // ==========================================

            $stmt = $conn->prepare("
                INSERT INTO orders
                (
                    customer_name,
                    customer_email,
                    customer_phone,
                    customer_address,
                    total_amount,
                    status
                )
                VALUES (?, ?, ?, ?, ?, 'Pending')
            ");

            $stmt->bind_param(
                "ssssd",
                $user_name,
                $user_email,
                $phone,
                $address,
                $locked_total
            );

            $stmt->execute();

            $order_id = $conn->insert_id;

            $stmt->close();


            // ==========================================
            // 3. INSERT ORDER ITEMS
            // ==========================================

            $item_stmt = $conn->prepare("
                INSERT INTO order_items
                (
                    order_id,
                    book_id,
                    title,
                    author,
                    price,
                    quantity,
                    subtotal,
                    image
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($locked_items as $item) {

                $item_subtotal =
                    $item["price"] * $item["quantity"];

                $item_stmt->bind_param(
                    "iissdids",
                    $order_id,
                    $item["id"],
                    $item["title"],
                    $item["author"],
                    $item["price"],
                    $item["quantity"],
                    $item_subtotal,
                    $item["image"]
                );

                $item_stmt->execute();
            }

            $item_stmt->close();


            // ==========================================
            // 4. REDUCE STOCK
            // ==========================================

            $stock_stmt = $conn->prepare("
                UPDATE books
                SET stock = stock - ?
                WHERE id = ?
                  AND stock >= ?
            ");

            foreach ($locked_items as $item) {

                $quantity = (int)$item["quantity"];
                $book_id = (int)$item["id"];

                $stock_stmt->bind_param(
                    "iii",
                    $quantity,
                    $book_id,
                    $quantity
                );

                $stock_stmt->execute();

                if ($stock_stmt->affected_rows !== 1) {
                    throw new Exception(
                        "Stock could not be updated for " .
                        $item["title"] . ". Please try again."
                    );
                }
            }

            $stock_stmt->close();


            // ==========================================
            // 5. COMMIT ORDER
            // ==========================================

            $conn->commit();
            $transaction_started = false;


            // Clear cart only after successful order
            $_SESSION["cart"] = [];


            // Redirect to success page
            header("Location: order_success.php");
            exit();


        } catch (Exception $e) {

            if ($transaction_started) {
                $conn->rollback();
            }

            // Show validation errors to the customer.
            $error = $e->getMessage();
        }
    }
}
// ==========================================
// 6. CREATE ADMIN NOTIFICATION
// ==========================================

$notification_title = "New Order Received";

$notification_message =
    "A new order #" . $order_id .
    " has been placed by " . $user_name .
    ". Total Amount: Rs. " .
    number_format($locked_total, 2);

$notification_link = "orders.php";

$notification_stmt = $conn->prepare("
    INSERT INTO admin_notifications
    (title, message, link)
    VALUES (?, ?, ?)
");

$notification_stmt->bind_param(
    "sss",
    $notification_title,
    $notification_message,
    $notification_link
);

$notification_stmt->execute();
$notification_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Checkout - BookStore</title>

    <link rel="stylesheet" href="checkout.css">

    <style>

        /* Book Image in Order Summary */

        .summary-book {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }

        .summary-book-image {
            width: 60px;
            height: 80px;
            background: #f5f5f5;
            border-radius: 5px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .summary-book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .summary-book-placeholder {
            font-size: 28px;
        }

        .summary-book-info h3 {
            margin: 0 0 5px 0;
        }

        .summary-book-info p {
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

        <?php render_cart_link(); ?>

        <a href="orders.php">My Orders</a>

        <a href="logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</nav>


<!-- CHECKOUT -->

<div class="checkout-container">

    <h1>Checkout</h1>

    <p class="subtitle">
        Complete your order
    </p>


    <?php if (!empty($error)) { ?>

        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php } ?>


    <div class="checkout-content">


        <!-- CUSTOMER INFORMATION -->

        <div class="checkout-form">

            <h2>Customer Information</h2>

            <form method="POST">

                <div class="form-group">

                    <label>Name</label>

                    <input
                        type="text"
                        value="<?php echo htmlspecialchars($user_name); ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label>Email</label>

                    <input
                        type="email"
                        value="<?php echo htmlspecialchars($user_email); ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="<?php
                        echo isset($_POST["phone"])
                            ? htmlspecialchars($_POST["phone"])
                            : "";
                        ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Address</label>

                    <textarea
                        name="address"
                        rows="4"
                        placeholder="Enter your delivery address"
                        required
                    ><?php
                    echo isset($_POST["address"])
                        ? htmlspecialchars($_POST["address"])
                        : "";
                    ?></textarea>

                </div>


                <button
                    type="submit"
                    class="place-order-btn"
                >
                    Place Order
                </button>

            </form>

        </div>


        <!-- ORDER SUMMARY -->

        <div class="order-summary">

            <h2>Order Summary</h2>


            <?php foreach ($cart_items as $item) { ?>

                <div class="summary-item">


                    <!-- BOOK IMAGE + INFORMATION -->

                    <div class="summary-book">

                        <div class="summary-book-image">

                            <?php

                            $image_path =
                                "../uploads/books/" . $item["image"];

                            if (
                                !empty($item["image"]) &&
                                file_exists($image_path)
                            ):

                            ?>

                                <img
                                    src="<?php
                                    echo htmlspecialchars($image_path);
                                    ?>"
                                    alt="<?php
                                    echo htmlspecialchars($item["title"]);
                                    ?>"
                                >

                            <?php else: ?>

                                <div class="summary-book-placeholder">
                                    📖
                                </div>

                            <?php endif; ?>

                        </div>


                        <div class="summary-book-info">

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $item["title"]
                                );
                                ?>
                            </h3>

                            <p>
                                <?php
                                echo $item["quantity"];
                                ?>
                                ×
                                Rs.
                                <?php
                                echo number_format(
                                    $item["price"],
                                    2
                                );
                                ?>
                            </p>

                        </div>

                    </div>


                    <!-- SUBTOTAL -->

                    <strong>

                        Rs.
                        <?php
                        echo number_format(
                            $item["subtotal"],
                            2
                        );
                        ?>

                    </strong>


                </div>

            <?php } ?>


            <!-- TOTAL -->

            <div class="summary-total">

                <span>
                    Total
                </span>

                <strong>
                    Rs.
                    <?php
                    echo number_format(
                        $total_amount,
                        2
                    );
                    ?>
                </strong>

            </div>


            <a
                href="cart.php"
                class="back-cart"
            >
                ← Back to Cart
            </a>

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