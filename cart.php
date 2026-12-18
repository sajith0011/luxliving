<?php
session_start();
require_once 'config/db.php';

$cart_items = [];
$total_price = 0;
$cart_message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);
$has_stock_issue = false;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = (int)$_SESSION['cart'][$p['id']];
        $stock = max(0, (int)($p['count'] ?? 0));
        $available = $qty <= $stock;
        if (!$available) {
            $has_stock_issue = true;
        }
        $subtotal = $p['price'] * $qty;
        $total_price += $subtotal;
        $cart_items[] = [
            'product' => $p,
            'quantity' => $qty,
            'subtotal' => $subtotal,
            'stock' => $stock,
            'available' => $available
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shopping Cart - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
    <nav class="px-8 py-5 bg-slate-950/90 border-b border-slate-800 flex justify-between items-center">
        <a href="index.php" class="text-2xl font-bold bg-gradient-to-r from-amber-200 to-amber-600 bg-clip-text text-transparent">LuxeLiving</a>
        <a href="index.php" class="text-slate-300 hover:text-amber-400">Continue Shopping</a>
    </nav>

    <main class="max-w-5xl mx-auto px-6 py-12">
        <h1 class="text-3xl font-bold text-white mb-8">Your Cart</h1>

        <?php if ($cart_message !== ''): ?>
            <div class="mb-5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-300">
                <?php echo htmlspecialchars($cart_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cart_items)): ?>
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden mb-8">
                <table class="w-full text-left text-sm text-slate-300">
                    <thead class="bg-slate-800/50 text-amber-400 uppercase text-xs">
                        <tr>
                            <th class="p-4">Product</th>
                            <th class="p-4">Price</th>
                            <th class="p-4">Quantity</th>
                            <th class="p-4">Available</th>
                            <th class="p-4">Subtotal</th>
                            <th class="p-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr class="border-b border-slate-800">
                                <td class="p-4 font-semibold text-white"><?php echo htmlspecialchars($item['product']['title']); ?></td>
                                <td class="p-4">LKR <?php echo number_format($item['product']['price'], 2); ?></td>
                                <td class="p-4"><?php echo $item['quantity']; ?></td>
                                <td class="p-4 <?php echo $item['available'] ? 'text-emerald-400' : 'text-red-400'; ?>">
                                    <?php echo $item['stock']; ?>
                                    <?php if (!$item['available']): ?><span class="block text-xs">Please remove or reduce this item.</span><?php endif; ?>
                                </td>
                                <td class="p-4 font-bold text-amber-300">LKR <?php echo number_format($item['subtotal'], 2); ?></td>
                                <td class="p-4">
                                    <a href="cart_action.php?action=remove&id=<?php echo $item['product']['id']; ?>" class="text-red-400 hover:underline">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-center bg-slate-900 p-6 rounded-2xl border border-slate-800">
                <div>
                    <span class="text-slate-400 text-sm">Total Amount:</span>
                    <h2 class="text-3xl font-bold text-amber-400">LKR <?php echo number_format($total_price, 2); ?></h2>
                </div>
                <div class="mt-4 sm:mt-0 flex gap-4">
                    <a href="cart_action.php?action=clear" class="px-6 py-3 bg-red-500/20 text-red-300 rounded-xl hover:bg-red-500 hover:text-white transition">Clear Cart</a>
                    <?php if ($has_stock_issue): ?>
                        <span class="px-6 py-3 bg-slate-800 text-slate-500 font-bold rounded-xl cursor-not-allowed">Stock unavailable</span>
                    <?php else: ?>
                        <a href="checkout.php" class="px-6 py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold rounded-xl hover:from-amber-600 hover:to-amber-700 transition">Proceed to Checkout</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-16 bg-slate-900 border border-slate-800 rounded-2xl">
                <p class="text-slate-400 mb-4">Your cart is currently empty.</p>
                <a href="index.php" class="bg-amber-500 text-slate-950 font-bold px-6 py-3 rounded-xl hover:bg-amber-600">Shop Products</a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
