<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$error = "";
$cart = $_SESSION['cart'] ?? [];

// Calculate cart summary for display
$cart_total = 0;
if (!empty($cart)) {
    $placeholders = implode(',', array_fill(0, count($cart), '?'));
    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute(array_keys($cart));
    foreach ($stmt->fetchAll() as $p) {
        $cart_total += $p['price'] * (int)$cart[$p['id']];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';

    if (empty($shipping_address) || empty($phone)) {
        $error = "Please fill in all shipping details.";
        } elseif (empty($cart)) {
        $error = "Your cart is empty.";
    } else {
        try {
            $pdo->beginTransaction();

            $total_amount = 0;
            $products = [];
            $stock_stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? FOR UPDATE");
            $decrement_stmt = $pdo->prepare("UPDATE products SET `count` = `count` - ? WHERE id = ? AND `count` >= ?");

            foreach ($cart as $product_id => $requested_qty) {
                $product_id = (int)$product_id;
                $qty = (int)$requested_qty;
                if ($product_id < 1 || $qty < 1) {
                    throw new RuntimeException('Your cart contains an invalid quantity. Please review it and try again.');
                }

                $stock_stmt->execute([$product_id]);
                $product = $stock_stmt->fetch();
                if (!$product) {
                    throw new RuntimeException('A product in your cart is no longer available. Please return to your cart.');
                }
                if ((int)$product['count'] < $qty) {
                    throw new RuntimeException('Not enough stock for ' . $product['title'] . '. Only ' . (int)$product['count'] . ' item(s) remain. Please update your cart.');
                }

                $decrement_stmt->execute([$qty, $product_id, $qty]);
                if ($decrement_stmt->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed while you were checking out. Please review your cart and try again.');
                }

                $products[] = $product;
                $total_amount += $product['price'] * $qty;
            }

            // Insert order including payment_method
            $order_stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, phone, payment_method, status, inventory_deducted, created_at) VALUES (?, ?, ?, ?, ?, 'Pending', 1, NOW())");
            $order_stmt->execute([$user_id, $total_amount, $shipping_address, $phone, $payment_method]);
            $order_id = $pdo->lastInsertId();

            // Insert order items
            $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($products as $product) {
                $qty = (int)$cart[$product['id']];
                $item_stmt->execute([$order_id, $product['id'], $qty, $product['price']]);
            }

            $pdo->commit();
            unset($_SESSION['cart']);

            header("Location: customer_dashboard.php?order=success");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e instanceof PDOException ? 'Checkout failed. Please try again.' : $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-lg w-full bg-slate-900 border border-slate-800 p-8 rounded-2xl shadow-2xl">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-amber-400">Complete Your Order</h2>
            <p class="text-xs text-slate-400 mt-1">Order Total: <strong class="text-emerald-400 text-sm">LKR <?php echo number_format($cart_total, 2); ?></strong></p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-xs p-3 rounded-xl mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="checkout.php" method="POST" class="space-y-5">
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Shipping Address</label>
                <textarea name="shipping_address" required rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-amber-500" placeholder="Enter full delivery address..."></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Phone Number</label>
                <input type="text" name="phone" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-amber-500" placeholder="+94 7X XXX XXXX">
            </div>

            <!-- Payment Method Selection -->
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-2">Select Payment Method</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="Cash on Delivery" checked onchange="toggleBankInfo(false)" class="peer hidden">
                        <div class="bg-slate-950 border border-slate-800 peer-checked:border-amber-500 peer-checked:bg-amber-500/10 p-3.5 rounded-xl flex items-center gap-3 transition">
                            <i class="fa-solid fa-hand-holding-dollar text-amber-400 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-white">Cash on Delivery</p>
                                <p class="text-[10px] text-slate-400">Pay when delivered</p>
                            </div>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="Bank Transfer" onchange="toggleBankInfo(true)" class="peer hidden">
                        <div class="bg-slate-950 border border-slate-800 peer-checked:border-amber-500 peer-checked:bg-amber-500/10 p-3.5 rounded-xl flex items-center gap-3 transition">
                            <i class="fa-solid fa-building-columns text-amber-400 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-white">Bank Transfer</p>
                                <p class="text-[10px] text-slate-400">Direct bank deposit</p>
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Bank Details Box (Shows only when Bank Transfer is selected) -->
                <div id="bankInfoBox" class="hidden mt-3 bg-slate-950/90 border border-amber-500/30 rounded-xl p-4 text-xs text-slate-300 space-y-1">
                    <p class="text-amber-400 font-bold mb-1"><i class="fa-solid fa-circle-info mr-1"></i> Bank Deposit Details:</p>
                    <p><strong>Bank:</strong> Commercial Bank - Giriulla Branch</p>
                    <p><strong>Account Name:</strong> LuxeLiving Furniture (Pvt) Ltd</p>
                    <p><strong>Account No:</strong> 1002345678</p>
                    <p class="text-[11px] text-slate-400 pt-1">Please share the transfer slip via WhatsApp (+94 77 123 4567) with your Order ID.</p>
                </div>
            </div>

            <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-3.5 rounded-xl transition shadow-lg shadow-amber-500/20 cursor-pointer">
                Confirm & Place Order
            </button>
            
            <a href="cart.php" class="block text-center text-xs text-slate-400 hover:text-white mt-2 transition">
                &larr; Back to Cart
            </a>
        </form>
    </div>

    <script>
        function toggleBankInfo(show) {
            const box = document.getElementById('bankInfoBox');
            if (show) {
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }
    </script>

</body>
</html>
