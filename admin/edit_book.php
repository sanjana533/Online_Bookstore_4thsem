<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

$error = "";
$success = "";


// Get book ID
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: books.php");
    exit();
}

$id = intval($_GET["id"]);


// Fetch book
$stmt = $conn->prepare("
    SELECT *
    FROM books
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: books.php");
    exit();
}

$book = $result->fetch_assoc();


// Get categories
$categories = $conn->query("
    SELECT *
    FROM categories
    ORDER BY name ASC
");


// ==============================
// UPDATE BOOK
// ==============================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $category = trim($_POST["category"]);
    $price = trim($_POST["price"]);
    $stock = trim($_POST["stock"]);
    $description = trim($_POST["description"]);

    // Keep old image
    $image_name = $book["image"];


    // Check required fields
    if (
        empty($title) ||
        empty($author) ||
        empty($category) ||
        empty($price) ||
        empty($stock)
    ) {

        $error = "Please fill all required fields.";

    } else {

        // ==============================
        // NEW IMAGE UPLOAD
        // ==============================

        if (
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] == 0
        ) {

            $allowed_types = [
                "image/jpeg",
                "image/jpg",
                "image/png",
                "image/webp"
            ];

            if (!in_array($_FILES["image"]["type"], $allowed_types)) {

                $error = "Only JPG, JPEG, PNG and WEBP images are allowed.";

            } else {

                $extension = pathinfo(
                    $_FILES["image"]["name"],
                    PATHINFO_EXTENSION
                );

                $new_image_name =
                    uniqid("book_", true) . "." . $extension;

                $upload_path =
                    "../uploads/books/" . $new_image_name;


                if (
                    move_uploaded_file(
                        $_FILES["image"]["tmp_name"],
                        $upload_path
                    )
                ) {

                    // Delete old image if exists
                    if (
                        !empty($book["image"]) &&
                        file_exists(
                            "../uploads/books/" . $book["image"]
                        )
                    ) {

                        unlink(
                            "../uploads/books/" . $book["image"]
                        );
                    }

                    $image_name = $new_image_name;
                }
            }
        }


        // ==============================
        // UPDATE DATABASE
        // ==============================

        if (empty($error)) {

            $stmt = $conn->prepare("
                UPDATE books
                SET
                    title = ?,
                    author = ?,
                    category = ?,
                    price = ?,
                    stock = ?,
                    description = ?,
                    image = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "sssdisss",
                $title,
                $author,
                $category,
                $price,
                $stock,
                $description,
                $image_name,
                $id
            );

            if ($stmt->execute()) {

                header("Location: books.php?success=Book updated successfully");
                exit();

            } else {

                $error = "Failed to update book.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Book - BookStore</title>

    <link rel="stylesheet" href="add_book.css">

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

    <div class="brand">

        <div class="book-icon">
            📖
        </div>

        <div>

            <h2>BookStore</h2>

            <p>Admin Panel</p>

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
            <a href="books.php" class="active">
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

        <li>
            <a href="orders.php">
                <span>🛒</span>
                Orders
            </a>
        </li>

        <li>
            <a href="users.php">
                <span>👥</span>
                Users
            </a>
        </li>

    </ul>


    <div class="logout">

        <a href="logout.php">
            🚪 Logout
        </a>

    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <div></div>

        <div class="top-right">

            <div class="notification">
                🔔
            </div>

            <div class="profile">
                👤 Admin
            </div>

        </div>

    </div>


    <div class="page-content">

        <h1 class="page-heading">
            Edit Book
        </h1>


        <?php if (!empty($error)) { ?>

            <div class="error-message">

                <?php echo htmlspecialchars($error); ?>

            </div>

        <?php } ?>


        <div class="form-container">

            <form
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- TITLE -->

                <div class="form-group">

                    <label>
                        Book Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        value="<?php echo htmlspecialchars($book["title"]); ?>"
                        required
                    >

                </div>


                <!-- AUTHOR -->

                <div class="form-group">

                    <label>
                        Author
                    </label>

                    <input
                        type="text"
                        name="author"
                        value="<?php echo htmlspecialchars($book["author"]); ?>"
                        required
                    >

                </div>


                <!-- CATEGORY -->

                <div class="form-group">

                    <label>
                        Category
                    </label>

                    <select name="category" required>

                        <option value="">
                            Select Category
                        </option>

                        <?php while ($cat = $categories->fetch_assoc()) { ?>

                            <option
                                value="<?php echo htmlspecialchars($cat["name"]); ?>"
                                <?php
                                if (
                                    $book["category"] == $cat["name"]
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >

                                <?php echo htmlspecialchars($cat["name"]); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <!-- PRICE -->

                <div class="form-group">

                    <label>
                        Price
                    </label>

                    <input
                        type="number"
                        name="price"
                        step="0.01"
                        value="<?php echo htmlspecialchars($book["price"]); ?>"
                        required
                    >

                </div>


                <!-- STOCK -->

                <div class="form-group">

                    <label>
                        Stock
                    </label>

                    <input
                        type="number"
                        name="stock"
                        min="0"
                        value="<?php echo htmlspecialchars($book["stock"]); ?>"
                        required
                    >

                </div>


                <!-- DESCRIPTION -->

                <div class="form-group">

                    <label>
                        Description
                    </label>

                    <textarea
                        name="description"
                        rows="5"
                    ><?php echo htmlspecialchars($book["description"]); ?></textarea>

                </div>


                <!-- CURRENT IMAGE -->

                <?php if (!empty($book["image"])) { ?>

                    <div class="form-group">

                        <label>
                            Current Image
                        </label>

                        <img
                            src="../uploads/books/<?php echo htmlspecialchars($book["image"]); ?>"
                            alt="Book Image"
                            style="
                                width: 120px;
                                height: 160px;
                                object-fit: cover;
                                border-radius: 6px;
                                border: 1px solid #ddd;
                                display: block;
                                margin-top: 8px;
                            "
                        >

                    </div>

                <?php } ?>


                <!-- NEW IMAGE -->

                <div class="form-group">

                    <label>
                        Book Image
                    </label>

                    <input
                        type="file"
                        name="image"
                        accept="image/jpeg,image/jpg,image/png,image/webp"
                    >

                    <small>
                        Select a new image only if you want to change the current image.
                    </small>

                </div>


                <!-- BUTTONS -->

                <div class="form-actions">

                    <a
                        href="books.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="save-btn"
                    >
                        Update Book
                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


</body>

</html>