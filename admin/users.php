<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

// SEARCH
$search = "";

if (isset($_GET["search"])) {
    $search = trim($_GET["search"]);
}

// DELETE USER
if (isset($_GET["delete"])) {

    $user_id = intval($_GET["delete"]);

    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: users.php?deleted=1");
    exit();
}

// FETCH USERS
if ($search != "") {

    $stmt = $conn->prepare("
        SELECT user_id, name, email
        FROM users
        WHERE name LIKE ? OR email LIKE ?
        ORDER BY user_id DESC
    ");

    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();

    $users = $stmt->get_result();

} else {

    $users = $conn->query("
        SELECT user_id, name, email
        FROM users
        ORDER BY user_id DESC
    ");
}

// TOTAL USERS
$total_result = $conn->query("SELECT COUNT(*) AS total FROM users");
$total_users = $total_result->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Users Management - BookStore</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>
        .users-container {
            background: #fff;
            padding: 25px;
            margin: 0 30px 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .users-summary {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #fff;
            padding: 20px;
            margin: 0 30px 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 280px;
        }

        .users-summary-icon {
            width: 50px;
            height: 50px;
            background: #e8efff;
            color: #3157a4;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 10px;
            font-size: 24px;
        }

        .users-summary h3 {
            margin: 0;
            font-size: 24px;
            color: #202b3f;
        }

        .users-summary p {
            margin: 5px 0 0;
            color: #777;
            font-size: 13px;
        }

        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .users-header h2 {
            margin: 0;
            color: #202b3f;
            font-size: 20px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-form input {
            padding: 11px 14px;
            width: 260px;
            border: 1px solid #ddd;
            border-radius: 6px;
            outline: none;
            font-size: 14px;
        }

        .search-form input:focus {
            border-color: #3157a4;
        }

        .search-btn {
            padding: 11px 20px;
            background: #3157a4;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .search-btn:hover {
            background: #243f7c;
        }

        .clear-btn {
            padding: 11px 16px;
            background: #e9ecef;
            color: #333;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table th {
            background: #f5f7fb;
            color: #444;
            padding: 15px;
            text-align: left;
            font-size: 14px;
        }

        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            color: #555;
            font-size: 14px;
        }

        .users-table tr:hover {
            background: #fafbff;
        }

        .user-id {
            color: #3157a4;
            font-weight: 600;
        }

        .delete-btn {
            display: inline-block;
            padding: 8px 14px;
            background: #ffe8e8;
            color: #d62828;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
        }

        .delete-btn:hover {
            background: #d62828;
            color: white;
        }

        .success-message {
            margin: 0 30px 20px;
            padding: 13px 18px;
            background: #e7f8ed;
            color: #218348;
            border-left: 4px solid #28a745;
            border-radius: 5px;
        }

        .no-data {
            text-align: center;
            padding: 30px !important;
            color: #888 !important;
        }

        .table-container {
            overflow-x: auto;
        }

        @media (max-width: 700px) {

            .users-container {
                margin: 0 15px 20px;
                padding: 15px;
            }

            .users-summary {
                margin: 0 15px 20px;
            }

            .success-message {
                margin: 0 15px 20px;
            }

            .search-form {
                width: 100%;
            }

            .search-form input {
                width: 100%;
                box-sizing: border-box;
            }

            .users-header {
                align-items: flex-start;
            }
        }
    </style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="brand">
        <span class="book-icon">📚</span>
        BookStore
    </div>

    <ul class="menu">

        <li>
            <a href="dashboard.php">
                <span>📊</span>
                Dashboard
            </a>
        </li>

        <li>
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

        <li class="active">
            <a href="users.php">
                <span>👥</span>
                Users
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
                <span>📈</span>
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
            🚪 Logout
        </a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h2>Users Management</h2>
        </div>

        <div class="top-right">

            <div class="profile">
                <span class="profile-icon">👤</span>
                <span>Admin</span>
            </div>

        </div>

    </div>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h1>Users</h1>

        <p>Manage registered users in your bookstore.</p>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if (isset($_GET["deleted"])) { ?>

        <div class="success-message">
            User deleted successfully.
        </div>

    <?php } ?>


    <!-- TOTAL USERS -->

    <div class="users-summary">

        <div class="users-summary-icon">
            👥
        </div>

        <div>
            <h3><?php echo $total_users; ?></h3>
            <p>Total Registered Users</p>
        </div>

    </div>


    <!-- USERS TABLE -->

    <div class="users-container">

        <div class="users-header">

            <h2>User List</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search by name or email..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit" class="search-btn">
                    Search
                </button>

                <?php if ($search != "") { ?>

                    <a href="users.php" class="clear-btn">
                        Clear
                    </a>

                <?php } ?>

            </form>

        </div>


        <div class="table-container">

            <table class="users-table">

                <thead>

                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($users && $users->num_rows > 0) { ?>

                        <?php while ($user = $users->fetch_assoc()) { ?>

                            <tr>

                                <td class="user-id">
                                    #<?php echo $user["user_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user["name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user["email"]); ?>
                                </td>

                                <td>

                                    <a
                                        href="users.php?delete=<?php echo $user["user_id"]; ?>"
                                        class="delete-btn"
                                        onclick="return confirm('Are you sure you want to delete this user?');"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="4" class="no-data">
                                No users found.
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
