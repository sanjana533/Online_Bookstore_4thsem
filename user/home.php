<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

require_once __DIR__ . "/cart_count.php";

// Get only available books from database
$books = $conn->query("
    SELECT id, title, author, category, price, stock, description, image
    FROM books
    WHERE stock > 0
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BookStore - Home</title>

    <link rel="stylesheet" href="home.css">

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

        /* STOCK QUANTITY */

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

        .no-books {
            width: 100%;
            text-align: center;
            padding: 30px 15px;
            color: #666;
            box-sizing: border-box;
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

        <a href="home.php" class="active">Home</a>

        <a href="books.php">Books</a>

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


<!-- WELCOME SECTION -->

<section class="hero">

    <div class="hero-content">

        <h1>
            Welcome to BookStore
        </h1>

        <p>
            Find your favorite books and explore new stories.
        </p>

        <a href="books.php" class="shop-btn">
            Browse Books
        </a>

    </div>

</section>


<!-- BOOKS SECTION -->

<section class="books-section">

    <div class="section-heading">

        <h2>
            Latest Books
        </h2>

        <a href="books.php">
            View All
        </a>

    </div>


    <div class="book-grid">

        <?php if ($books && $books->num_rows > 0) { ?>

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

                        <span class="category">

                            <?php
                            echo htmlspecialchars($book["category"]);
                            ?>

                        </span>


                        <h3>

                            <?php
                            echo htmlspecialchars($book["title"]);
                            ?>

                        </h3>


                        <p class="author">

                            By
                            <?php
                            echo htmlspecialchars($book["author"]);
                            ?>

                        </p>


                        <p class="description">

                            <?php

                            $description = $book["description"] ?? "";

                            if (strlen($description) > 90) {

                                echo htmlspecialchars(
                                    substr($description, 0, 90)
                                ) . "...";

                            } else {

                                echo htmlspecialchars($description);

                            }

                            ?>

                        </p>


                        <!-- PRICE AND STOCK -->

                        <div class="book-bottom">

                            <strong>

                                Rs.
                                <?php
                                echo number_format(
                                    (float)$book["price"],
                                    2
                                );
                                ?>

                            </strong>


                            <span class="available">

                                In Stock
                                (<?php echo (int)$book["stock"]; ?> available)

                            </span>

                        </div>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p class="no-books">
                No books available right now.
            </p>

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