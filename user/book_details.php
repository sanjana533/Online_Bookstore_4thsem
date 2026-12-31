<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: books.php");
    exit();
}

$book_id = intval($_GET["id"]);

$stmt = $conn->prepare("
    SELECT id, title, author, category, price, stock, description, image
    FROM books
    WHERE id = ?
");

$stmt->bind_param("i", $book_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: books.php");
    exit();
}

$book = $result->fetch_assoc();

$stmt->close();

// CSRF token for the Add to Cart form
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Flash message from cart actions
$cart_message = $_SESSION["cart_message"] ?? "";
$cart_message_type = $_SESSION["cart_message_type"] ?? "success";
unset($_SESSION["cart_message"], $_SESSION["cart_message_type"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($book["title"]); ?> - BookStore
    </title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            color: #333;
        }

        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #222;
            padding: 15px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-size: 15px;
        }

        .nav-links a:hover {
            color: #ddd;
        }

        .user-name {
            color: #fff;
            font-size: 14px;
        }

        /* Main */
        .container {
            width: 90%;
            max-width: 1000px;
            margin: 50px auto;
        }

        .book-details {
            background: white;
            padding: 30px;
            border-radius: 10px;
            display: flex;
            gap: 40px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        /* Book Image */
        .book-image {
            width: 320px;
            height: 420px;
            background: #f5f5f5;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .book-placeholder {
            font-size: 90px;
        }

        /* Book Information */
        .book-info {
            flex: 1;
            padding-top: 10px;
        }

        .book-info h1 {
            font-size: 32px;
            margin-bottom: 15px;
            color: #222;
        }

        .book-info p {
            margin-bottom: 12px;
            font-size: 16px;
        }

        .book-info strong {
            color: #222;
        }

        .price {
            font-size: 25px;
            font-weight: bold;
            color: #27ae60;
            margin: 20px 0;
        }

        .description {
            line-height: 1.7;
            margin-top: 20px;
        }

        .stock {
            margin-top: 15px;
            font-weight: bold;
        }

        .in-stock {
            color: #27ae60;
        }

        .out-stock {
            color: #e74c3c;
        }

        /* Buttons */
        .cart-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 22px;
            background: #222;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .cart-btn:hover {
            background: #444;
        }

        .back-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #ddd;
            color: #222;
            text-decoration: none;
            border-radius: 5px;
        }

        .back-btn:hover {
            background: #ccc;
        }

        /* Add to Cart button */
        .add-to-cart-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 22px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .add-to-cart-btn:hover {
            background: #1d4ed8;
        }

        .add-to-cart-btn.disabled {
            background: #d1d5db;
            color: #6b7280;
            cursor: not-allowed;
        }

        .add-to-cart-form {
            margin: 0;
        }

        /* Cart messages */
        .cart-message {
            margin-bottom: 20px;
            padding: 12px 16px;
            border-radius: 6px;
            font-weight: 600;
        }

        .cart-message.success {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .cart-message.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        /* Footer */
        footer {
            text-align: center;
            padding: 25px;
            margin-top: 40px;
            background: #222;
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .book-details {
                flex-direction: column;
                align-items: center;
            }

            .book-image {
                width: 260px;
                height: 350px;
            }

            .book-info {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar">

    <div class="logo">
        📖 BookStore
    </div>

    <div class="nav-links">

        <a href="home.php">Home</a>

        <a href="books.php">Books</a>

        <a href="orders.php">My Orders</a>

        <?php render_cart_link(); ?>

        <span class="user-name">
            Welcome, <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
        </span>

        <a href="logout.php">Logout</a>

    </div>

</nav>


<!-- Book Details -->
<div class="container">

    <?php if ($cart_message !== "") { ?>
        <p class="cart-message <?php echo $cart_message_type === "error" ? "error" : "success"; ?>">
            <?php echo htmlspecialchars($cart_message); ?>
        </p>
    <?php } ?>

    <div class="book-details">

        <!-- Book Image -->
        <div class="book-image">

            <?php
            $image_path = "../uploads/books/" . $book["image"];

            if (
                !empty($book["image"]) &&
                file_exists($image_path)
            ):
            ?>

                <img
                    src="<?php echo htmlspecialchars($image_path); ?>"
                    alt="<?php echo htmlspecialchars($book["title"]); ?>"
                >

            <?php else: ?>

                <div class="book-placeholder">
                    📖
                </div>

            <?php endif; ?>

        </div>


        <!-- Book Information -->
        <div class="book-info">

            <h1>
                <?php echo htmlspecialchars($book["title"]); ?>
            </h1>

            <p>
                <strong>Author:</strong>
                <?php echo htmlspecialchars($book["author"]); ?>
            </p>

            <p>
                <strong>Category:</strong>
                <?php echo htmlspecialchars($book["category"]); ?>
            </p>

            <div class="price">
                Rs. <?php echo number_format($book["price"], 2); ?>
            </div>

            <div class="stock">

                <?php if ($book["stock"] > 0): ?>

                    <span class="in-stock">
                        ✔ In Stock (<?php echo $book["stock"]; ?> available)
                    </span>

                <?php else: ?>

                    <span class="out-stock">
                        ✖ Out of Stock
                    </span>

                <?php endif; ?>

            </div>


            <div class="description">

                <strong>Description:</strong>

                <p>
                    <?php
                    echo nl2br(
                        htmlspecialchars($book["description"])
                    );
                    ?>
                </p>

            </div>


            <!-- Add to Cart -->
            <?php if ((int)$book["stock"] > 0) { ?>

                <form method="POST" action="cart.php" class="add-to-cart-form">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?php echo (int)$book["id"]; ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                    >
                    <input
                        type="hidden"
                        name="return_to"
                        value="book_details.php?id=<?php echo (int)$book["id"]; ?>"
                    >
                    <button type="submit" class="add-to-cart-btn">
                        🛒 Add to Cart
                    </button>
                </form>

            <?php } else { ?>

                <button
                    type="button"
                    class="add-to-cart-btn disabled"
                    disabled
                >
                    Out of Stock
                </button>

            <?php } ?>
            <br>

            <a href="books.php" class="back-btn">
                ← Back to Books
            </a>

        </div>

    </div>

</div>


<!-- Footer -->
<footer>

    <p>
        &copy; <?php echo date("Y"); ?> BookStore. All Rights Reserved.
    </p>

</footer>

</body>
</html>