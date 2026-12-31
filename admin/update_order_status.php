<?php
session_start();

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

include("../config/db.php");

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit();
}

$order_id = filter_input(INPUT_POST, "order_id", FILTER_VALIDATE_INT);
$status = trim($_POST["status"] ?? "");

$allowed_status = [
    "Pending",
    "Approved",
    "Cancelled"
];

// Validate input
if (!$order_id || !in_array($status, $allowed_status, true)) {
    header("Location: orders.php?error=" . urlencode("Invalid order request."));
    exit();
}

try {

    // Start transaction
    $conn->begin_transaction();

    // Lock the order
    $stmt = $conn->prepare("
        SELECT id, status
        FROM orders
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    $stmt->close();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    $current_status = trim($order["status"]);

    // Prevent changing an already cancelled order
    if ($current_status === "Cancelled") {
        throw new Exception(
            "This order is already cancelled. Its stock has already been restored."
        );
    }

    // Restore stock only when changing status to Cancelled
    if ($status === "Cancelled") {

        // Get ordered books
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
                "No order items found. Stock was not restored."
            );
        }

        // Prepare stock restoration query
        $stock_stmt = $conn->prepare("
            UPDATE books
            SET stock = stock + ?
            WHERE id = ?
        ");

        // Restore stock for each book
        while ($item = $items->fetch_assoc()) {

            $book_id = (int)$item["book_id"];
            $quantity = (int)$item["quantity"];

            if ($book_id <= 0 || $quantity <= 0) {
                throw new Exception("Invalid book or quantity.");
            }

            $stock_stmt->bind_param(
                "ii",
                $quantity,
                $book_id
            );

            $stock_stmt->execute();

            if ($stock_stmt->affected_rows !== 1) {
                throw new Exception(
                    "Could not restore stock for a book."
                );
            }
        }

        $stmt->close();
        $stock_stmt->close();
    }

    // Update order status
    $stmt = $conn->prepare("
        UPDATE orders
        SET status = ?
        WHERE id = ?
    ");

    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
    $stmt->close();

    // Save all changes
    $conn->commit();

    header(
        "Location: orders.php?success=" .
        urlencode("Order status updated successfully.")
    );
    exit();

} catch (Throwable $e) {

    // Undo all changes if an error occurs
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