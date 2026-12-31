<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

// Create cart if it does not exist
if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

// CSRF token for cart forms
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Only allow redirects back to local shopping pages
function safe_return_url($value, $fallback = "books.php")
{
    if (!is_string($value) || $value === "") {
        return $fallback;
    }

    $allowed_patterns = [
        '/^books\.php(\?[A-Za-z0-9_%+=.&\-]*)?$/',
        '/^book_details\.php\?id=\d+$/'
    ];

    foreach ($allowed_patterns as $pattern) {
        if (preg_match($pattern, $value)) {
            return $value;
        }
    }

    return $fallback;
}

// Message for cart actions
$cart_message = $_SESSION["cart_message"] ?? "";
$cart_message_type = $_SESSION["cart_message_type"] ?? "success";
unset($_SESSION["cart_message"], $_SESSION["cart_message_type"]);

// ADD TO CART (POST only, CSRF protected)
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "add"
) {

    $return_to = safe_return_url($_POST["return_to"] ?? "");

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $_SESSION["cart_message"] = "Invalid request. Please try again.";
        $_SESSION["cart_message_type"] = "error";

        header("Location: " . $return_to, true, 303);
        exit();
    }

    $book_id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($book_id === false || $book_id === null || $book_id <= 0) {

        $_SESSION["cart_message"] = "Invalid book.";
        $_SESSION["cart_message_type"] = "error";

        header("Location: " . $return_to, true, 303);
        exit();
    }

    $stmt = $conn->prepare("
        SELECT id, title, author, price, stock, image
        FROM books
        WHERE id = ?
    ");

    $stmt->bind_param("i", $book_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($book = $result->fetch_assoc()) {

        $stock = (int)$book["stock"];

        if ($stock <= 0) {

            $_SESSION["cart_message"] =
                "Sorry, this book is currently out of stock.";
            $_SESSION["cart_message_type"] = "error";

        } else {

            $current_quantity = isset($_SESSION["cart"][$book_id])
                ? (int)$_SESSION["cart"][$book_id]["quantity"]
                : 0;

            if ($current_quantity >= $stock) {

                $_SESSION["cart_message"] =
                    "You cannot add more than the available stock.";
                $_SESSION["cart_message_type"] = "error";

            } else {

                $_SESSION["cart"][$book_id] = [
                    "id" => (int)$book["id"],
                    "title" => $book["title"],
                    "author" => $book["author"],
                    "price" => $book["price"],
                    "stock" => $stock,
                    "image" => $book["image"],
                    "quantity" => $current_quantity + 1
                ];

                $_SESSION["cart_message"] = "\"" . $book["title"] .
                    "\" was added to your cart.";
                $_SESSION["cart_message_type"] = "success";
            }
        }

    } else {

        $_SESSION["cart_message"] = "Book not found.";
        $_SESSION["cart_message_type"] = "error";
    }

    $stmt->close();

    header("Location: " . $return_to, true, 303);
    exit();
}

// Old GET add links are no longer accepted
if (isset($_GET["action"]) && $_GET["action"] === "add") {

    $_SESSION["cart_message"] =
        "Please use the \"Add to Cart\" button to add a book.";
    $_SESSION["cart_message_type"] = "error";

    header("Location: books.php");
    exit();
}


// REMOVE ITEM
if (isset($_GET["action"]) && $_GET["action"] === "remove") {

    $book_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if ($book_id !== false && $book_id !== null) {
        unset($_SESSION["cart"][$book_id]);
    }

    header("Location: cart.php");
    exit();
}


// CLEAR CART
if (isset($_GET["action"]) && $_GET["action"] === "clear") {

    $_SESSION["cart"] = [];

    header("Location: cart.php");
    exit();
}


// INCREASE QUANTITY
if (isset($_GET["action"]) && $_GET["action"] === "increase") {

    $book_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if (
        $book_id !== false &&
        $book_id !== null &&
        isset($_SESSION["cart"][$book_id])
    ) {

        $stmt = $conn->prepare("
            SELECT stock
            FROM books
            WHERE id = ?
        ");

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $book = $result->fetch_assoc();

        if (!$book || (int)$book["stock"] <= 0) {

            $_SESSION["cart_message"] =
                "This book is currently out of stock.";
            $_SESSION["cart_message_type"] = "error";

        } else {

            $stock = (int)$book["stock"];

            $_SESSION["cart"][$book_id]["stock"] = $stock;

            $current_quantity =
                (int)$_SESSION["cart"][$book_id]["quantity"];

            if ($current_quantity < $stock) {

                $_SESSION["cart"][$book_id]["quantity"]++;

            } else {

                $_SESSION["cart_message"] =
                    "Only " . $stock . " copies are available.";
                $_SESSION["cart_message_type"] = "error";
            }
        }

        $stmt->close();
    }

    header("Location: cart.php");
    exit();
}


// DECREASE QUANTITY
if (isset($_GET["action"]) && $_GET["action"] === "decrease") {

    $book_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if (
        $book_id !== false &&
        $book_id !== null &&
        isset($_SESSION["cart"][$book_id])
    ) {

        if ((int)$_SESSION["cart"][$book_id]["quantity"] > 1) {

            $_SESSION["cart"][$book_id]["quantity"]--;

        } else {

            unset($_SESSION["cart"][$book_id]);
        }
    }

    header("Location: cart.php");
    exit();
}


// REFRESH STOCK FROM DATABASE
// This prevents the cart from relying on old session stock.

$has_unavailable = false;

foreach ($_SESSION["cart"] as $book_id => &$item) {

    $stmt = $conn->prepare("
        SELECT stock
        FROM books
        WHERE id = ?
    ");

    $stmt->bind_param("i", $book_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $book = $result->fetch_assoc();

    if (!$book || (int)$book["stock"] <= 0) {

        $item["stock"] = 0;
        $item["unavailable"] = true;
        $has_unavailable = true;

    } else {

        $item["stock"] = (int)$book["stock"];
        $item["unavailable"] = false;

        // Reduce cart quantity if stock has decreased.
        if ((int)$item["quantity"] > $item["stock"]) {
            $item["quantity"] = $item["stock"];
        }
    }

    $stmt->close();
}

unset($item);


// CALCULATE TOTAL

$total_amount = 0;

foreach ($_SESSION["cart"] as $item) {

    $total_amount +=
        (float)$item["price"] * (int)$item["quantity"];
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Shopping Cart - BookStore</title>

    <link rel="stylesheet" href="cart.css">

    <style>

        /* Book Image */

        .book-image {
            width: 90px;
            height: 120px;
            background: #f5f5f5;
            border-radius: 6px;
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
            font-size: 40px;
        }

    </style>

</head>

<body>


<!-- NAVBAR -->

<header class="navbar">

    <div class="logo">
        📚 BookStore
    </div>

    <nav>

        <a href="home.php">Home</a>

        <a href="books.php">Books</a>

        <?php render_cart_link(true); ?>

        <a href="orders.php">My Orders</a>

        <a href="profile.php">Profile</a>
    </nav>

    <div class="user-menu">

        <span>
            👤
            <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
        </span>

        <a href="logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</header>


<!-- CART -->

<section class="cart-section">
<?php if ($cart_message !== "") { ?>
    <p class="cart-message <?php echo $cart_message_type === "error" ? "error" : "success"; ?>">
        <?php echo htmlspecialchars($cart_message); ?>
    </p>
<?php } ?>

    <div class="page-heading">
        <h1>Shopping Cart </h1>

        <p>Review your selected books</p>

    </div>

    <?php if (count($_SESSION["cart"]) > 0) { ?>
        <div class="cart-layout">
            <!-- CART ITEMS -->

            <div class="cart-items">

                <?php foreach ($_SESSION["cart"] as $item) { ?>

                 <div class="cart-item">
                      <!-- BOOK IMAGE -->
                 <div class="book-image">
  <?php
     $image_path ="../uploads/books/" . $item["image"];
     if (!empty($item["image"]) && file_exists($image_path)):
  ?>
   <img src="<?php echo htmlspecialchars($image_path); ?>"
     alt="<?php echo htmlspecialchars($item["title"]); ?>">
      <?php else: ?>
                                <div class="book-placeholder">
                                    📖
                                </div>

                            <?php endif; ?>

                        </div>
                        <!-- BOOK INFORMATION -->

                        <div class="book-info">
<h3><?php echo htmlspecialchars($item["title"]); ?></h3>

<?php if (!empty($item["unavailable"])) { ?>

    <p style="color: #dc2626; font-weight: bold;">
        Out of Stock — please remove this book.
    </p>

<?php } else { ?>

    <p style="color: #15803d;">
        <?php echo (int)$item["stock"]; ?> available
    </p>

<?php } ?>

    <p>
    By <?php echo htmlspecialchars( $item["author"]);
    ?></p>
  <strong> Rs.
    <?php echo number_format(  $item["price"], 2 );
    ?>
    </strong>
    </div>

 <!-- QUANTITY -->
     <div class="quantity">
   <span>Quantity</span>
  <div class="quantity-controls">
   <a href="cart.php?action=decrease&id=<?php echo $item["id"]; ?>" >− </a>
 <span> <?php
      echo $item["quantity"]; ?> </span>

<?php if (
    empty($item["unavailable"]) &&
    (int)$item["quantity"] < (int)$item["stock"]
) { ?>

    <a href="cart.php?action=increase&id=<?php echo (int)$item["id"]; ?>">
        +
    </a>

<?php } else { ?>

    <span class="quantity-disabled" title="Maximum available stock reached">
        +
    </span>

<?php } ?>
     </div>
     </div>

<!-- SUBTOTAL -->
    <div class="subtotal">
    <span>Subtotal</span>
    <strong>
     Rs.<?php echo number_format( $item["price"] * $item["quantity"], 2); ?>
     </strong>
    </div>

<!-- REMOVE -->
<a href="cart.php?action=remove&id=<?php echo $item["id"]; ?>" class="remove-btn" onclick="return confirm('Remove this book from cart?');"> Remove
</a>
</div>

                <?php } ?>


                <div class="clear-cart">

                    <a
                        href="cart.php?action=clear"
                        onclick="return confirm('Clear the entire cart?');"
                    >
                        Clear Cart
                    </a>

                </div>

            </div>


            <!-- ORDER SUMMARY -->

            <div class="summary">

                <h2>
                    Order Summary
                </h2>


                <div class="summary-row">

                    <span>
                        Items
                    </span>

                    <span>
                        <?php
                        echo count($_SESSION["cart"]);
                        ?>
                    </span>

                </div>


                <div class="summary-row total">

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

<?php if (!$has_unavailable) { ?>

    <a href="checkout.php" class="checkout-btn">
        Proceed to Checkout
    </a>

<?php } else { ?>

    <button
        type="button"
        class="checkout-btn"
        disabled
        style="opacity: 0.5; cursor: not-allowed;"
    >
        Remove Out-of-Stock Books
    </button>

<?php } ?>

                <a
                    href="books.php"
                    class="continue-btn"
                >
                    Continue Shopping
                </a>

            </div>


        </div>


    <?php } else { ?>


        <!-- EMPTY CART -->

        <div class="empty-cart">

            <div class="empty-icon">
                🛒
            </div>

            <h2>
                Your Cart is Empty
            </h2>

            <p>
                You haven't added any books to your cart yet.
            </p>

            <a
                href="books.php"
                class="shop-btn"
            >
                Browse Books
            </a>

        </div>


    <?php } ?>

</section>


<!-- FOOTER -->

<footer>

    <p>
        © 2026 BookStore. All rights reserved.
    </p>

</footer>


</body>

</html>