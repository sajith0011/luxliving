<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch customer orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Cart count for navbar
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders & Tracking - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen font-sans">

    <!-- Navbar -->
    <nav class="px-8 py-4 bg-slate-900 border-b border-slate-800 flex justify-between items-center sticky top-0 z-40">
        <a href="index.php" class="text-2xl font-bold bg-gradient-to-r from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">
            LuxeLiving
        </a>
        <div class="flex items-center gap-5 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-amber-400 transition">Shop Furniture</a>
            <a href="cart.php" class="relative text-slate-300 hover:text-amber-400 transition">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="ml-1 bg-amber-500 text-slate-950 text-xs font-bold px-1.5 py-0.5 rounded-full"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="bg-red-500/20 hover:bg-red-500 text-red-300 hover:text-white px-4 py-2 rounded-xl transition border border-red-500/30">
                Logout
            </a>
        </div>
    </nav>

    <div class="max-w-5xl mx-auto px-6 py-10">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl font-bold text-white">My Orders & Live Tracking</h1>
                <p class="text-xs text-slate-400 mt-1">Track your furniture delivery status in real time.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="feedback.php" class="bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold text-xs px-4 py-2.5 rounded-xl transition border border-slate-700"><i class="fa-solid fa-star mr-1"></i> Share Feedback</a>
                <a href="index.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs px-4 py-2.5 rounded-xl transition">
                    + Continue Shopping
                </a>
            </div>
        </div>

        <?php if (isset($_GET['order']) && $_GET['order'] === 'success'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm p-4 rounded-xl mb-6 flex justify-between items-center">
                <span><i class="fa-solid fa-circle-check mr-2"></i>Your order has been placed successfully! Track your delivery progress below.</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($orders)): ?>
            <div class="space-y-6">
                <?php foreach ($orders as $order): ?>
                    <?php
                        // Fetch ordered items
                        $oi_stmt = $pdo->prepare("
                            SELECT oi.quantity, oi.price, p.title, p.image_url 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = ?
                        ");
                        $oi_stmt->execute([$order['id']]);
                        $items = $oi_stmt->fetchAll();

                        $status = $order['status'];
                        
                        // Progress Bar Step Calculation
                        $step = 1;
                        if ($status === 'Processing') $step = 2;
                        elseif ($status === 'Shipped') $step = 3;
                        elseif ($status === 'Delivered') $step = 4;
                        elseif ($status === 'Cancelled') $step = 0;
                    ?>
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
                        <!-- Order Header -->
                        <div class="flex flex-wrap justify-between items-center border-b border-slate-800 pb-4 gap-4">
                            <div>
                                <span class="text-xs text-slate-400">Order ID</span>
                                <h3 class="text-lg font-bold text-amber-400">#<?php echo $order['id']; ?></h3>
                            </div>
                            <div>
                                <span class="text-xs text-slate-400 block">Order Date</span>
                                <span class="text-sm text-slate-200"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div>
                                <span class="text-xs text-slate-400 block">Total Amount</span>
                                <span class="text-sm font-bold text-emerald-400">LKR <?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div>
                                <?php if ($status === 'Cancelled'): ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-400 border border-red-500/30">
                                        <i class="fa-solid fa-ban mr-1"></i> Cancelled
                                    </span>
                                <?php elseif ($status === 'Delivered'): ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        <i class="fa-solid fa-check-double mr-1"></i> Delivered
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        <i class="fa-solid fa-truck-fast mr-1"></i> <?php echo htmlspecialchars($status); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Live Visual Order Tracking Stepper -->
                        <?php if ($status !== 'Cancelled'): ?>
                            <div class="my-6 px-2">
                                <div class="grid grid-cols-4 gap-2 text-center relative">
                                    <!-- Step 1: Pending -->
                                    <div class="flex flex-col items-center">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 1 ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/30' : 'bg-slate-800 text-slate-500'; ?>">
                                            <i class="fa-solid fa-clipboard-check"></i>
                                        </div>
                                        <span class="text-xs font-semibold mt-2 <?php echo $step >= 1 ? 'text-amber-400' : 'text-slate-500'; ?>">Order Placed</span>
                                        <span class="text-[10px] text-slate-500">Pending</span>
                                    </div>

                                    <!-- Step 2: Processing -->
                                    <div class="flex flex-col items-center">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 2 ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/30' : 'bg-slate-800 text-slate-500'; ?>">
                                            <i class="fa-solid fa-box-open"></i>
                                        </div>
                                        <span class="text-xs font-semibold mt-2 <?php echo $step >= 2 ? 'text-amber-400' : 'text-slate-500'; ?>">Processing</span>
                                        <span class="text-[10px] text-slate-500">Preparing</span>
                                    </div>

                                    <!-- Step 3: Shipped -->
                                    <div class="flex flex-col items-center">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 3 ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/30' : 'bg-slate-800 text-slate-500'; ?>">
                                            <i class="fa-solid fa-truck"></i>
                                        </div>
                                        <span class="text-xs font-semibold mt-2 <?php echo $step >= 3 ? 'text-amber-400' : 'text-slate-500'; ?>">Shipped</span>
                                        <span class="text-[10px] text-slate-500">On the way</span>
                                    </div>

                                    <!-- Step 4: Delivered -->
                                    <div class="flex flex-col items-center">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 4 ? 'bg-emerald-500 text-slate-950 shadow-lg shadow-emerald-500/30' : 'bg-slate-800 text-slate-500'; ?>">
                                            <i class="fa-solid fa-house-circle-check"></i>
                                        </div>
                                        <span class="text-xs font-semibold mt-2 <?php echo $step >= 4 ? 'text-emerald-400' : 'text-slate-500'; ?>">Delivered</span>
                                        <span class="text-[10px] text-slate-500">Completed</span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Items & Delivery Address -->
                        <div class="bg-slate-950/70 rounded-xl p-4 border border-slate-800/80 flex flex-col sm:flex-row justify-between gap-4 text-xs">
                            <div class="space-y-1.5">
                                <span class="text-slate-400 font-semibold uppercase tracking-wider">Ordered Items:</span>
                                <?php foreach ($items as $item): ?>
                                    <div class="text-slate-200">
                                        • <?php echo htmlspecialchars($item['title'] ?? 'Furniture Item'); ?> 
                                        <span class="text-amber-400 font-bold">x<?php echo $item['quantity']; ?></span>
                                        <span class="text-slate-500">(LKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?>)</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="sm:text-right">
                                <span class="text-slate-400 font-semibold uppercase tracking-wider block">Delivery Details:</span>
                                <p class="text-slate-300 mt-1"><i class="fa-solid fa-location-dot text-amber-400 mr-1"></i><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                                <p class="text-slate-400 mt-0.5"><i class="fa-solid fa-phone text-amber-400 mr-1"></i><?php echo htmlspecialchars($order['phone'] ?? ''); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-12 text-center">
                <i class="fa-solid fa-box-open text-4xl text-slate-600 mb-3"></i>
                <h3 class="text-lg font-bold text-slate-300">No Orders Yet</h3>
                <p class="text-xs text-slate-500 mt-1 mb-5">You haven't placed any furniture orders yet.</p>
                <a href="index.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs px-5 py-2.5 rounded-xl transition">
                    Explore Collection
                </a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>


