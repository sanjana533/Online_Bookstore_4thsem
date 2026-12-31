<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include "../config/db.php";

$success = $_GET["success"] ?? "";

$sql = "SELECT * FROM books ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Books Management - BookStore</title>

    <!-- COMMON DASHBOARD CSS -->
    <link rel="stylesheet" href="dashboard.css">

    <style>

        /* ================= BOOKS PAGE ================= */

        .books-content {
            padding: 0 30px 30px;
        }

        .books-heading {
            padding: 25px 30px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .books-heading h1 {
            font-size: 28px;
            color: #222;
            margin-bottom: 5px;
        }

        .books-heading p {
            font-size: 14px;
            color: #777;
        }

        .add-button {
            background: #3d3cc7;
            color: white;
            padding: 11px 18px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .add-button:hover {
            background: #2928a0;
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

        /* FILTER */

        .filter-section {
            background: white;
            padding: 18px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .filter-section label {
            font-size: 13px;
            font-weight: 600;
            margin-right: 10px;
        }

        .filter-section select {
            padding: 10px 14px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            font-size: 13px;
            min-width: 180px;
            outline: none;
        }

        .filter-section select:focus {
            border-color: #3d3cc7;
        }

        /* TABLE CONTAINER */

        .table-wrapper {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .table-wrapper h2 {
            font-size: 17px;
            color: #222;
            margin-bottom: 18px;
        }

        .table-wrapper table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .table-wrapper th {
            text-align: left;
            padding: 13px 12px;
            background: #f7f7f7;
            color: #555;
            font-size: 12px;
            font-weight: 600;
        }

        .table-wrapper td {
            padding: 13px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            color: #444;
        }

        .table-wrapper tr:hover {
            background: #fafafa;
        }

        /* BOOK IMAGE */

        .book-info {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 180px;
        }

        .book-image {
            width: 50px;
            height: 65px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
            flex-shrink: 0;
        }

        .no-image {
            width: 50px;
            height: 65px;
            background: #f1f1f1;
            border: 1px solid #ddd;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
            flex-shrink: 0;
        }

        .book-name span {
            font-weight: 600;
            color: #333;
        }

        /* ACTION BUTTONS */

        .edit-btn,
        .delete-btn {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            margin: 2px;
        }

        .edit-btn {
            background: #e3f2fd;
            color: #1565c0;
        }

        .edit-btn:hover {
            background: #bbdefb;
        }

        .delete-btn {
            background: #ffebee;
            color: #c62828;
        }

        .delete-btn:hover {
            background: #ffcdd2;
        }

        /* NO DATA */

        .no-data {
            text-align: center;
            padding: 40px !important;
            color: #888 !important;
        }

        .no-data a {
            color: #3d3cc7;
            text-decoration: none;
            font-weight: 600;
        }

        /* RESPONSIVE */

        @media (max-width: 700px) {

            .books-heading {
                padding: 20px 15px;
            }

            .books-content {
                padding: 0 15px 20px;
            }

            .success {
                margin: 0 15px 20px;
            }

            .books-heading h1 {
                font-size: 23px;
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

        <li class="active">
            <a href="books.php">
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

    <div class="books-heading">

        <div>

            <h1>Books Management</h1>

            <p>
                Manage all books in your online bookstore.
            </p>

        </div>

        <a href="add_book.php" class="add-button">
            + Add New Book
        </a>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if ($success != ""): ?>

        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>


    <!-- BOOKS CONTENT -->

    <div class="books-content">

        <!-- FILTER -->

        <div class="filter-section">

            <label>Filter by Category:</label>

            <select
                id="categoryFilter"
                onchange="filterBooks()"
            >

                <option value="">All Categories</option>

                <option value="Fiction">Fiction</option>

                <option value="Programming">Programming</option>

                <option value="Database">Database</option>

                <option value="Science">Science</option>

            </select>

        </div>


        <!-- BOOKS TABLE -->

        <div class="table-wrapper">

            <h2>All Books</h2>

            <table id="booksTable">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Book</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($book = $result->fetch_assoc()): ?>

                        <tr>

                            <!-- ID -->

                            <td>
                                <?= $book["id"] ?>
                            </td>


                            <!-- BOOK IMAGE AND TITLE -->

                            <td class="book-name">

                                <div class="book-info">

                                    <?php

                                    if (
                                        !empty($book["image"]) &&
                                        file_exists("../uploads/books/" . $book["image"])
                                    ):

                                    ?>

                                        <img
                                            src="../uploads/books/<?= htmlspecialchars($book["image"]) ?>"
                                            alt="<?= htmlspecialchars($book["title"]) ?>"
                                            class="book-image"
                                        >

                                    <?php else: ?>

                                        <div class="no-image">
                                            📖
                                        </div>

                                    <?php endif; ?>

                                    <span>
                                        <?= htmlspecialchars($book["title"]) ?>
                                    </span>

                                </div>

                            </td>


                            <!-- AUTHOR -->

                            <td>
                                <?= htmlspecialchars($book["author"]) ?>
                            </td>


                            <!-- CATEGORY -->

                            <td class="book-category">
                                <?= htmlspecialchars($book["category"]) ?>
                            </td>


                            <!-- PRICE -->

                            <td>
                                Rs. <?= number_format($book["price"], 2) ?>
                            </td>


                            <!-- STOCK -->

                            <td>
                                <?= $book["stock"] ?>
                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
                                    href="edit_book.php?id=<?= $book['id'] ?>"
                                    class="edit-btn"
                                >
                                    Edit
                                </a>

                                <a
                                    href="delete_book.php?id=<?= $book['id'] ?>"
                                    class="delete-btn"
                                    onclick="return confirm('Are you sure you want to delete this book?');"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="no-data">

                            📚 No books available yet.

                            <br><br>

                            <a href="add_book.php">
                                Add your first book
                            </a>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ================= JAVASCRIPT ================= -->

<script>

function filterBooks() {

    let filter = document
        .getElementById("categoryFilter")
        .value
        .toLowerCase();

    let rows = document.querySelectorAll(
        "#booksTable tbody tr"
    );

    rows.forEach(function(row) {

        let categoryCell = row.querySelector(".book-category");

        if (!categoryCell) {
            return;
        }

        let category = categoryCell.textContent
            .trim()
            .toLowerCase();

        if (filter === "" || category === filter) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }

    });

}

</script>

</body>
</html>