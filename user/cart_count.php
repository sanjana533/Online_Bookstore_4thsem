<?php
// ==========================================
// CART HELPERS
// Shared by the user pages so the navbar
// cart icon always shows the right count.
// ==========================================

if (!function_exists("get_cart_item_count")) {

    // Total number of books in the cart (sum of quantities)
    function get_cart_item_count()
    {
        $count = 0;

        foreach ($_SESSION["cart"] ?? [] as $cart_item) {
            $count += (int)($cart_item["quantity"] ?? 0);
        }

        return $count;
    }
}

if (!function_exists("render_cart_link")) {

    // Navbar cart link with icon and item count badge
    function render_cart_link($active = false)
    {
        $count = get_cart_item_count();

        echo '<a href="cart.php"' . ($active ? ' class="active"' : '') . '>';

        echo '🛒 Cart';

        if ($count > 0) {
            echo ' <span class="cart-count" style="display:inline-block;min-width:20px;padding:1px 6px;margin-left:4px;border-radius:999px;background:#dc2626;color:#fff;font-size:12px;font-weight:700;line-height:18px;text-align:center;vertical-align:middle;">'
                . $count . '</span>';
        }

        echo '</a>';
    }
}
