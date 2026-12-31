<?php
session_start();

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("../config/db.php");

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit();
}

$user_email = $_SESSION["user_email"] ?? "";
$order_id = filter_input(INPUT_POST, "order_id", FILTER_VALIDATE_INT);

// Validate request
if (!$order_id || $user_email === "") {
    header(
        "Location: orders.php?error=" .
        urlencode("Invalid order request.")
    );
    exit();
}

try {

    // Start transaction
    $conn->begin_transaction();

    // Lock and check the order
    $stmt = $conn->prepare("
        SELECT
            id,
            status,
            CASE
                WHEN created_at <= NOW()
                 AND created_at > DATE_SUB(NOW(), INTERVAL 2 HOUR)
                THEN 1
                ELSE 0
            END AS within_two_hours
        FROM orders
        WHERE id = ?
          AND customer_email = ?
        FOR UPDATE
    ");

    $stmt->bind_param("is", $order_id, $user_email);
    $stmt->execute();

    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    $stmt->close();

    // Check order exists
    if (!$order) {
        throw new Exception("Order not found.");
    }

    // Only Pending orders can be cancelled
    if (strtolower(trim($order["status"])) !== "pending") {
        throw new Exception(
            "Only Pending orders can be cancelled."
        );
    }

    // Check 2-hour limit
    if ((int)$order["within_two_hours"] !== 1) {
        throw new Exception(
            "The 2-hour cancellation period has expired."
        );
    }

    // Get ordered books and quantities
    $stmt = $conn->prepare("
        SELECT book_id, quantity
        FROM order_items
        WHERE order_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $items = $stmt->get_result();

    if ($items->num_rows === 0) {
        $stmt->close();

        throw new Exception(
            "No order items found. Stock was not changed."
        );
    }

    // Prepare stock restoration query
    $stock_stmt = $conn->prepare("
        UPDATE books
        SET stock = stock + ?
        WHERE id = ?
    ");

    // Restore stock for every ordered book
    while ($item = $items->fetch_assoc()) {

        $book_id = (int)$item["book_id"];
        $quantity = (int)$item["quantity"];

        if ($book_id <= 0 || $quantity <= 0) {
            throw new Exception(
                "Invalid book or quantity in this order."
            );
        }

        $stock_stmt->bind_param(
            "ii",
            $quantity,
            $book_id
        );

        $stock_stmt->execute();

        // Make sure the book exists
        if ($stock_stmt->affected_rows !== 1) {
            throw new Exception(
                "Could not restore stock for a book in this order."
            );
        }
    }

    $stmt->close();
    $stock_stmt->close();

    // Update order status after restoring stock
    $update_stmt = $conn->prepare("
        UPDATE orders
        SET status = 'Cancelled'
        WHERE id = ?
          AND customer_email = ?
          AND LOWER(TRIM(status)) = 'pending'
    ");

    $update_stmt->bind_param(
        "is",
        $order_id,
        $user_email
    );

    $update_stmt->execute();

    if ($update_stmt->affected_rows !== 1) {
        $update_stmt->close();

        throw new Exception(
            "Order could not be cancelled."
        );
    }

    $update_stmt->close();

    // Commit all changes together
    $conn->commit();

    // Redirect with success message
    header(
        "Location: orders.php?success=" .
        urlencode(
            "Order cancelled successfully and book stock restored."
        )
    );
    exit();

} catch (Throwable $e) {

    // Undo all changes if anything fails
    try {
        $conn->rollback();
    } catch (Throwable $rollback_error) {
        // Ignore rollback error
    }

    header(
        "Location: orders.php?error=" .
        urlencode($e->getMessage())
    );
    exit();
}
?>