<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? '';

if ($action === 'add') {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
    $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;

    if ($product_id > 0 && $qty > 0) {
        $stmt = $pdo->prepare("SELECT `count` FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $stock = $stmt->fetchColumn();

        if ($stock === false) {
            $_SESSION['cart_message'] = 'This product is no longer available.';
        } else {
            $stock = max(0, (int)$stock);
            $already_in_cart = (int)($_SESSION['cart'][$product_id] ?? 0);
            if ($stock < 1) {
                $_SESSION['cart_message'] = 'This product is out of stock.';
            } elseif ($already_in_cart + $qty > $stock) {
                $_SESSION['cart'][$product_id] = $stock;
                $_SESSION['cart_message'] = "Only {$stock} item(s) are available. Cart quantity was adjusted.";
            } else {
                $_SESSION['cart'][$product_id] = $already_in_cart + $qty;
                $_SESSION['cart_message'] = 'Product added to your cart.';
            }
        }
    }
    header('Location: cart.php');
    exit;
}

if ($action === 'remove') {
    $product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    unset($_SESSION['cart'][$product_id]);
    header('Location: cart.php');
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

header('Location: cart.php');
exit;
