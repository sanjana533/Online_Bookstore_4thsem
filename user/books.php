<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

// =====================================
// SEARCH, CATEGORY AND SORT VARIABLES
// =====================================

$search = trim($_GET["search"] ?? "");
$category = trim($_GET["category"] ?? "");

$sort = $_GET["sort"] ?? "title_asc";

// Allow only valid sorting options
$allowed_sorts = [
    "title_asc",
    "title_desc",
    "price_asc",
    "price_desc"
];

if (!in_array($sort, $allowed_sorts, true)) {
    $sort = "title_asc";
}


// =====================================
// GET CATEGORIES
// =====================================

$categories = $conn->query("
    SELECT name
    FROM categories
    ORDER BY name ASC
");


// =====================================
// GET BOOKS
// =====================================

$sql = "
    SELECT id, title, author, category, price, stock, description, image
    FROM books
    WHERE 1 = 1
";

$params = [];
$types = "";


// Search by book title or author
if ($search !== "") {

    $sql .= "
        AND (title LIKE ? OR author LIKE ?)
    ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "ss";
}


// Filter by category
if ($category !== "") {

    $sql .= " AND category = ? ";

    $params[] = $category;

    $types .= "s";
}


// =====================================
// SORTING
// =====================================

switch ($sort) {

    case "title_asc":
        $sql .= " ORDER BY title ASC, id ASC";
        break;

    case "title_desc":
        $sql .= " ORDER BY title DESC, id DESC";
        break;

    case "price_asc":
        $sql .= " ORDER BY price ASC, title ASC";
        break;

    case "price_desc":
        $sql .= " ORDER BY price DESC, title ASC";
        break;

    default:
        $sql .= " ORDER BY title ASC, id ASC";
        break;
}


// Prepare SQL
$stmt = $conn->prepare($sql);


// Bind search and category parameters
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}


// Execute query
$stmt->execute();

$books = $stmt->get_result();

// CSRF token for the Add to Cart forms
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Flash message from cart actions
$cart_message = $_SESSION["cart_message"] ?? "";
$cart_message_type = $_SESSION["cart_message_type"] ?? "success";
unset($_SESSION["cart_message"], $_SESSION["cart_message_type"]);

// Return to the current search/filter after adding a book
$return_to = "books.php?" . http_build_query([
    "search" => $search,
    "category" => $category,
    "sort" => $sort
]);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Books - BookStore</title>

    <link rel="stylesheet" href="books.css">

    <style>

        /* BOOK IMAGE */

        .book-image {
            width: 100%;
            height: 220px;
            overflow: hidden;
            background: #f5f5f5;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .book-placeholder {
            font-size: 55px;
        }


        /* SEARCH AND FILTER FORM */

        .filter-form {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .search-box {
            flex: 1;
            min-width: 200px;
        }

        .search-box input {
            width: 100%;
            box-sizing: border-box;
        }

        .category-box,
        .sort-box {
            min-width: 170px;
        }

        .category-box select,
        .sort-box select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            font-size: 14px;
        }

        .search-box input:focus,
        .category-box select:focus,
        .sort-box select:focus {
            outline: none;
            border-color: #2563eb;
        }

        .filter-btn,
        .clear-btn {
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
        }

        .filter-btn {
            background: #2563eb;
            color: white;
        }

        .filter-btn:hover {
            background: #1d4ed8;
        }

        .clear-btn {
            background: #e5e7eb;
            color: #333;
        }

        .clear-btn:hover {
            background: #d1d5db;
        }


        /* BOOK COUNT */

        .books-count {
            margin-bottom: 18px;
            color: #555;
            font-size: 15px;
        }


        /* BOOK CARDS */

        .book-card {
            overflow: hidden;
        }

        .book-card img {
            transition: transform 0.3s ease;
        }

        .book-card:hover .book-image img {
            transform: scale(1.04);
        }


        /* BOOK TITLE */

        .book-info h3 {
            overflow-wrap: anywhere;
        }


        /* BOOK DETAILS BUTTON */

        .details-btn {
            display: block;
            text-align: center;
            text-decoration: none;
            margin-top: 12px;
        }


        /* EMPTY RESULT */

        .no-books {
            width: 100%;
            padding: 35px 15px;
            text-align: center;
            box-sizing: border-box;
        }

        .no-books h3 {
            margin-bottom: 8px;
        }


        /* RESPONSIVE DESIGN */

        @media (max-width: 650px) {

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box,
            .category-box,
            .sort-box {
                width: 100%;
                min-width: 0;
            }

            .filter-btn,
            .clear-btn {
                text-align: center;
                box-sizing: border-box;
            }
        }

 .available {
    display: inline-block;
    color: #15803d;
    background: #dcfce7;
    padding: 5px 9px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.out-stock {
    display: inline-block;
    color: #b91c1c;
    background: #fee2e2;
    padding: 5px 9px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}
.add-to-cart-btn {
    display: inline-block;
    padding: 10px 15px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 5px;
    text-decoration: none;
    text-align: center;
    font-size: 14px;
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
.book-actions {
    display: flex;
    gap: 10px;
    margin-top: 12px;
}

.book-actions .details-btn,
.book-actions .add-to-cart-btn {
    flex: 1;
    box-sizing: border-box;
    margin-top: 0;
    padding: 10px 8px;
    font-size: 13px;
    text-align: center;
    text-decoration: none;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.book-actions .details-btn {
    background: #e5e7eb;
    color: #333;
}

.book-actions .details-btn:hover {
    background: #d1d5db;
}

.book-actions .add-to-cart-btn {
    background: #2563eb;
    color: white;
}

.book-actions .add-to-cart-btn:hover {
    background: #1d4ed8;
}

.book-actions .add-to-cart-btn.disabled {
    background: #d1d5db;
    color: #6b7280;
    cursor: not-allowed;
}
.book-actions .add-to-cart-form {
    flex: 1;
    display: flex;
    margin: 0;
}

.book-actions .add-to-cart-form .add-to-cart-btn {
    width: 100%;
}

.cart-message {
    margin-bottom: 18px;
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

        <a href="books.php" class="active">Books</a>

        <a href="orders.php">My Orders</a>
        
        <a href="submit_complaint.php">Report</a>

<a href="my_complaints.php">Complaints</a>

        <?php render_cart_link(); ?>

        <a href="profile.php">Profile</a>

    </nav>

    <div class="user-menu">

        <span>
            👤 <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
        </span>

        <a href="logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</header>


<!-- PAGE HEADER -->

<section class="page-header">

    <h1>Our Books</h1>

    <p>Explore our collection of books</p>

</section>


<!-- SEARCH, CATEGORY AND SORT -->

<section class="filter-section">

    <form method="GET" action="books.php" class="filter-form">


        <!-- SEARCH -->

        <div class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search by title or author..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

        </div>


        <!-- CATEGORY FILTER -->

        <div class="category-box">

            <select name="category">

                <option value="">All Categories</option>

                <?php while ($cat = $categories->fetch_assoc()) { ?>

                    <option
                        value="<?php echo htmlspecialchars($cat["name"]); ?>"
                        <?php
                        echo ($category === $cat["name"])
                            ? "selected"
                            : "";
                        ?>
                    >
                        <?php echo htmlspecialchars($cat["name"]); ?>
                    </option>

                <?php } ?>

            </select>

        </div>


        <!-- SORTING -->

        <div class="sort-box">

            <select name="sort">

                <option
                    value="title_asc"
                    <?php echo ($sort === "title_asc") ? "selected" : ""; ?>
                >
                    Title: A–Z
                </option>

                <option
                    value="title_desc"
                    <?php echo ($sort === "title_desc") ? "selected" : ""; ?>
                >
                    Title: Z–A
                </option>

                <option
                    value="price_asc"
                    <?php echo ($sort === "price_asc") ? "selected" : ""; ?>
                >
                    Price: Low to High
                </option>

                <option
                    value="price_desc"
                    <?php echo ($sort === "price_desc") ? "selected" : ""; ?>
                >
                    Price: High to Low
                </option>

            </select>

        </div>


        <!-- SEARCH BUTTON -->

        <button type="submit" class="filter-btn">
            Search
        </button>


        <!-- CLEAR BUTTON -->

        <?php
        if (
            $search !== "" ||
            $category !== "" ||
            $sort !== "title_asc"
        ) {
        ?>

            <a href="books.php" class="clear-btn">
                Clear Filters
            </a>

        <?php } ?>

    </form>

</section>


<!-- BOOKS SECTION -->

<section class="books-section">

    <?php if ($cart_message !== "") { ?>
        <p class="cart-message <?php echo $cart_message_type === "error" ? "error" : "success"; ?>">
            <?php echo htmlspecialchars($cart_message); ?>
        </p>
    <?php } ?>


    <!-- BOOK COUNT -->

    <div class="books-count">

        <?php echo $books->num_rows; ?>

        <?php echo ($books->num_rows === 1) ? "book" : "books"; ?>

        found

    </div>


    <!-- BOOK GRID -->

    <div class="book-grid">


        <?php if ($books->num_rows > 0) { ?>
            <?php while ($book = $books->fetch_assoc()) { ?>
                <div class="book-card">

                    <!-- BOOK IMAGE -->

                    <div class="book-image">
                        <?php
                        $image_path = "../uploads/books/" . $book["image"];
                        if (
                            !empty($book["image"]) &&
                            file_exists($image_path)
                        ) {

                        ?>

                            <img
                                src="<?php echo htmlspecialchars($image_path); ?>"
                                alt="<?php echo htmlspecialchars($book["title"]); ?>"
                            >

                        <?php } else { ?>

                            <div class="book-placeholder">
                                📖
                            </div>

                        <?php } ?>

                    </div>


                    <!-- BOOK INFORMATION -->

                    <div class="book-info">


                        <!-- CATEGORY -->

                        <span class="category">

                            <?php
                            echo htmlspecialchars($book["category"] ?? "");
                            ?>

                        </span>


                        <!-- TITLE -->

                        <h3>

                            <?php
                            echo htmlspecialchars($book["title"]);
                            ?>

                        </h3>


                        <!-- AUTHOR -->

                        <p class="author">

                            By
                            <?php
                            echo htmlspecialchars($book["author"]);
                            ?>

                        </p>


                        <!-- DESCRIPTION -->

                        <p class="description">

                            <?php

                            $description = $book["description"] ?? "";

                            if (strlen($description) > 100) {

                                echo htmlspecialchars(
                                    substr($description, 0, 100)
                                ) . "...";

                            } else {

                                echo htmlspecialchars($description);

                            }

                            ?>

                        </p>


                        <!-- PRICE AND STOCK -->

    <div class="book-bottom">
  <strong>
        Rs. <?php
         echo number_format((float)$book["price"], 2);
        ?> </strong>
  <?php if ((int)$book["stock"] > 0) { ?>
    <span class="available">
        In Stock (<?php echo (int)$book["stock"]; ?> available)
    </span>

<?php } else { ?>
    <span class="out-stock">
        Out of Stock
    </span>

<?php } ?>
    </div>

 <!-- BOOK ACTIONS -->

<div class="book-actions">

    <!-- VIEW DETAILS -->
    <a
        href="book_details.php?id=<?php echo (int)$book["id"]; ?>"
        class="details-btn"
    >
        View Details
    </a>

    <!-- ADD TO CART -->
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
                value="<?php echo htmlspecialchars($return_to); ?>"
            >
            <button type="submit" class="add-to-cart-btn">
                Add to Cart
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

</div>

                    </div>

                </div>


            <?php } ?>


        <?php } else { ?>


            <!-- NO BOOKS FOUND -->

            <div class="no-books">

                <h3>No books found</h3>

                <p>
                    Try another book title, author name or category.
                </p>

            </div>


        <?php } ?>


    </div>

</section>


<!-- FOOTER -->

<footer>

    <p>
        © 2026 BookStore. All rights reserved.
    </p>

</footer>


</body>

</html>