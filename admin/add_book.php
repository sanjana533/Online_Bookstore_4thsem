<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

$error = "";
$success = "";

// Get categories
$categories = $conn->query("
    SELECT * FROM categories
    ORDER BY name ASC
");

// ===============================
// ADD BOOK
// ===============================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $category = trim($_POST["category"]);
    $price = trim($_POST["price"]);
    $stock = trim($_POST["stock"]);
    $description = trim($_POST["description"]);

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

        // ===============================
        // IMAGE UPLOAD
        // ===============================

        $image_name = "";
      if (
    isset($_FILES["image"]) &&
    $_FILES["image"]["error"] == UPLOAD_ERR_OK
) {

    $allowed_extensions = ["jpg", "jpeg", "png", "webp"];

    $extension = strtolower(
        pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION)
    );

    // Check extension
    if (!in_array($extension, $allowed_extensions)) {

        $error = "Only JPG, JPEG, PNG and WEBP images are allowed.";

    } 
    // Check file size - maximum 5MB
    elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {

        $error = "Image size must be less than 5MB.";

    } 
    else {

        // Check actual image
        $image_info = getimagesize($_FILES["image"]["tmp_name"]);

        if ($image_info === false) {

            $error = "Please upload a valid image.";

        } 
        else {

            // Create unique image name
            $image_name = uniqid("book_", true) . "." . $extension;

            // Upload folder
            $upload_directory = "../uploads/books/";

            // Create folder if it doesn't exist
            if (!is_dir($upload_directory)) {
                mkdir($upload_directory, 0777, true);
            }

            // Complete upload path
            $upload_path = $upload_directory . $image_name;

            // Move uploaded image
            if (!move_uploaded_file(
                $_FILES["image"]["tmp_name"],
                $upload_path
            )) {

                $error = "Failed to upload image.";
                $image_name = "";
            }
        }
    }
}

        // ===============================
        // INSERT BOOK
        // ===============================


        if (empty($error)) {

            $stmt = $conn->prepare("
                INSERT INTO books
                (
                    title,
                    author,
                    category,
                    price,
                    stock,
                    description,
                    image
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssdiss",
                $title,
                $author,
                $category,
                $price,
                $stock,
                $description,
                $image_name
            );

            if ($stmt->execute()) {

                header("Location: books.php?success=Book added successfully");
                exit();

            } else {

                $error = "Failed to add book.";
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

    <title>Add Book - BookStore</title>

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
            Add New Book
        </h1>


        <?php if (!empty($error)) { ?>

            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php } ?>


        <div class="form-container">

            <form
                method="POST"
                enctype="multipart/form-data">
             <!-- TITLE -->
                <div class="form-group">
                    <label>
                        Book Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        placeholder="Enter book title"
                        value="<?php echo isset($_POST["title"]) ? htmlspecialchars($_POST["title"]) : ""; ?>"
                        required>
                </div>

                <!-- AUTHOR -->

                <div class="form-group">

                    <label>
                        Author
                    </label>

                    <input
                        type="text"
                        name="author"
                        placeholder="Enter author name"
                        value="<?php echo isset($_POST["author"]) ? htmlspecialchars($_POST["author"]) : ""; ?>"
                        required>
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
                                    isset($_POST["category"]) &&
                                    $_POST["category"] == $cat["name"]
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
                        placeholder="Enter price"
                        value="<?php echo isset($_POST["price"]) ? htmlspecialchars($_POST["price"]) : ""; ?>"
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
                        placeholder="Enter stock quantity"
                        value="<?php echo isset($_POST["stock"]) ? htmlspecialchars($_POST["stock"]) : ""; ?>"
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
                        placeholder="Enter book description"
                    ><?php echo isset($_POST["description"]) ? htmlspecialchars($_POST["description"]) : ""; ?></textarea>

                </div>


                <!-- IMAGE -->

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
                        JPG, JPEG, PNG or WEBP only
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
                        Add Book
                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


</body>

</html>