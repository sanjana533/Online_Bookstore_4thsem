<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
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

    <title>Order Successful - BookStore</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f6fa;
        }

        .success-container {
            width: 90%;
            max-width: 550px;
            margin: 100px auto;
            background: white;
            padding: 50px 30px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .success-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .book-icon {
            width: 100px;
            height: 120px;
            margin: 0 auto 25px;
            background: #f1f1f1;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 55px;
        }

        h1 {
            margin-bottom: 12px;
            font-size: 28px;
        }

        p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            margin: 5px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }

        .books-btn {
            background: #007bff;
            color: white;
        }

        .orders-btn {
            background: #28a745;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

    </style>

</head>

<body>

    <div class="success-container">

        <div class="success-icon">
            ✅
        </div>

        <div class="book-icon">
            📖
        </div>

        <h1>
            Order Placed Successfully!
        </h1>

        <p>
            Thank you for your order.
            Your order has been received and is currently pending.
        </p>

        <a
            href="orders.php"
            class="btn orders-btn"
        >
            View My Orders
        </a>

        <a
            href="books.php"
            class="btn books-btn"
        >
            Continue Shopping
        </a>

    </div>

</body>

</html>