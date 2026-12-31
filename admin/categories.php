```php
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

$message = "";
$error = "";

// ADD CATEGORY
if (isset($_POST["add_category"])) {

    $name = trim($_POST["name"]);

    if ($name == "") {
        $error = "Category name is required.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO categories (name) VALUES (?)"
        );

        $stmt->bind_param("s", $name);

        if ($stmt->execute()) {
            $message = "Category added successfully.";
        } else {
            $error = "Category already exists or could not be added.";
        }

        $stmt->close();
    }
}


// DELETE CATEGORY
if (isset($_GET["delete"])) {

    $id = intval($_GET["delete"]);

    if ($id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM categories WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "Category deleted successfully.";
        } else {
            $error = "Unable to delete category.";
        }

        $stmt->close();

    }
}


// GET CATEGORIES
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories Management - BookStore</title>

    <!-- COMMON DASHBOARD CSS -->
    <link rel="stylesheet" href="dashboard.css">

    <style>

        /* ================= CATEGORY PAGE ================= */

        .category-content {
            padding: 0 30px 30px;
        }

        /* PAGE HEADING */

        .page-heading {
            padding: 25px 30px 20px;
        }

        .page-heading h1 {
            font-size: 28px;
            color: #222;
            margin-bottom: 5px;
        }

        .page-heading p {
            font-size: 14px;
            color: #777;
        }


        /* SUCCESS MESSAGE */

        .success {
            margin: 0 30px 20px;
            padding: 13px 16px;
            background: #d4edda;
            color: #155724;
            border-radius: 5px;
            font-size: 14px;
        }


        /* ERROR MESSAGE */

        .error {
            margin: 0 30px 20px;
            padding: 13px 16px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            font-size: 14px;
        }


        /* ADD CATEGORY */

        .add-category {
            background: white;
            padding: 22px;
            border-radius: 5px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .add-category h2 {
            font-size: 17px;
            color: #222;
            margin-bottom: 18px;
        }

        .add-category form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .add-category input {
            flex: 1;
            min-width: 220px;
            padding: 12px 14px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
            outline: none;
        }

        .add-category input:focus {
            border-color: #3d3cc7;
        }

        .add-category button {
            background: #3d3cc7;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .add-category button:hover {
            background: #2928a0;
        }


        /* CATEGORY LIST */

        .category-list {
            background: white;
            padding: 22px;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .category-list h2 {
            font-size: 17px;
            color: #222;
            margin-bottom: 18px;
        }

        .category-list table {
            width: 100%;
            border-collapse: collapse;
            min-width: 450px;
        }

        .category-list th {
            text-align: left;
            padding: 13px 12px;
            background: #f7f7f7;
            color: #555;
            font-size: 12px;
            font-weight: 600;
        }

        .category-list td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            color: #444;
        }

        .category-list tr:hover {
            background: #fafafa;
        }


        /* DELETE BUTTON */

        .delete-btn {
            display: inline-block;
            padding: 7px 13px;
            background: #ffebee;
            color: #c62828;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            transition: 0.2s;
        }

        .delete-btn:hover {
            background: #ffcdd2;
        }


        /* NO DATA */

        .no-data {
            text-align: center;
            padding: 35px !important;
            color: #888 !important;
        }


        /* RESPONSIVE */

        @media (max-width: 700px) {

            .category-content {
                padding: 0 15px 20px;
            }

            .page-heading {
                padding: 20px 15px;
            }

            .success,
            .error {
                margin: 0 15px 20px;
            }

            .add-category form {
                flex-direction: column;
            }

            .add-category input {
                width: 100%;
            }

            .add-category button {
                width: 100%;
            }

        }

    </style>

</head>

<body>


<!-- ================= SIDEBAR ================= -->

<div class="sidebar">

    <div class="brand">

        <div class="book-icon">
            📚
        </div>

        <div>
            <h2>BookStore</h2>
            <span>Admin Panel</span>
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
            <a href="books.php">
                <span>📚</span>
                Books
            </a>
        </li>

        <li class="active">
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
                User Management
            </a>
        </li>

        <li>
            <a href="complaints.php">
                <span>📩</span>
                Complaints
            </a>
        </li>

        <li>
            <a href="reports.php">
                <span>📊</span>
                Reports
            </a>
        </li>

        <li>
            <a href="settings.php">
                <span>⚙️</span>
                Settings
            </a>
        </li>

    </ul>


    <div class="logout">

        <a href="logout.php">
            <span>🚪</span>
            Logout
        </a>

    </div>

</div>


<!-- ================= MAIN CONTENT ================= -->

<div class="main-content">


    <!-- TOPBAR -->

    <div class="topbar">

        <div class="menu-button">
            ☰
        </div>

        <div class="top-right">

            <div class="notification">
                🔔
            </div>

            <div class="profile">

                <div class="profile-icon">
                    👤
                </div>

                <span>Admin</span>

            </div>

        </div>

    </div>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h1>Categories Management</h1>

        <p>
            Manage all book categories in your online bookstore.
        </p>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if ($message != ""): ?>

        <div class="success">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <!-- ERROR MESSAGE -->

    <?php if ($error != ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <!-- CATEGORY CONTENT -->

    <div class="category-content">


        <!-- ADD CATEGORY -->

        <div class="add-category">

            <h2>+ Add New Category</h2>

            <form method="POST">

                <input
                    type="text"
                    name="name"
                    placeholder="Enter category name"
                    required
                >

                <button type="submit" name="add_category">
                    + Add Category
                </button>

            </form>

        </div>


        <!-- CATEGORY LIST -->

        <div class="category-list">

            <h2>Category List</h2>

            <?php if ($categories && $categories->num_rows > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Category Name</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= $category["id"] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($category["name"]) ?>
                                </td>

                                <td>

                                    <a
                                        href="categories.php?delete=<?= $category["id"] ?>"
                                        class="delete-btn"
                                        onclick="return confirm('Are you sure you want to delete this category?');"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <p class="no-data">
                    📂 No categories available.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>


</body>
</html>
```