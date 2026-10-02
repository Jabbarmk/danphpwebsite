<?php
/**
 * Shared storefront helpers. Lives here (and not in config.php) because
 * config.php is gitignored - helpers in it would never reach the server
 * through a git deploy.
 */

if (!function_exists('product_in_stock')) {
    /**
     * Stock semantics: products.stock NULL = not tracked (always purchasable),
     * otherwise the remaining quantity - 0 or less means out of stock.
     */
    function product_in_stock(array $product): bool {
        if (!array_key_exists('stock', $product) || $product['stock'] === null || $product['stock'] === '') {
            return true;
        }
        return (int)$product['stock'] > 0;
    }
}
