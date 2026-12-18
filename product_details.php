<?php
session_start();
require_once 'config/db.php';

$default_image = 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=800&q=80';

// Check product ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int)$_GET['id'];

// Fetch product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: index.php");
    exit;
}

// Image path resolution
$img_path = !empty($product['image_url']) ? $product['image_url'] : '';
if (empty($img_path)) {
    $img_src = $default_image;
} elseif (filter_var($img_path, FILTER_VALIDATE_URL)) {
    $img_src = $img_path;
} else {
    $img_src = 'uploads/' . $img_path;
}

// Fetch related products in the same category
$rel_stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? ORDER BY id DESC LIMIT 3");
$rel_stmt->execute([$product['category'], $product_id]);
$related_products = $rel_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between font-sans">

    <!-- Top Bar -->
    <div class="bg-slate-900 text-slate-400 text-xs py-2.5 px-6 border-b border-slate-800">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-2">
            <div class="flex items-center gap-6">
                <span class="flex items-center gap-2">
                    <i class="fa-solid fa-phone text-amber-400"></i> +94 77 123 4567
                </span>
                <span class="flex items-center gap-2">
                    <i class="fa-solid fa-envelope text-amber-400"></i> info@luxeliving.lk
                </span>
            </div>
            <div class="flex items-center gap-2 text-slate-400">
                <i class="fa-solid fa-location-dot text-amber-400"></i>
                <span>Colombo 05 Road, Dambadeniya, Giriulla</span>
            </div>
        </div>
    </div>

    <!-- Navigation Bar -->
    <nav class="px-8 py-5 bg-slate-950/90 backdrop-blur-md border-b border-slate-800 flex justify-between items-center sticky top-0 z-50">
        <a href="index.php" class="text-2xl font-bold tracking-tight bg-gradient-to-r from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">
            LuxeLiving
        </a>

        <div class="flex items-center gap-6 text-sm font-medium">
            <a href="index.php" class="text-slate-300 hover:text-amber-400 transition">Home</a>
            <a href="index.php#catalog" class="text-amber-400 transition">Catalog</a>
            
            <a href="cart.php" class="text-slate-300 hover:text-amber-400 transition flex items-center gap-1.5 relative">
                <i class="fa-solid fa-cart-shopping"></i> Cart
                <?php if(!empty($_SESSION['cart'])): ?>
                    <span class="bg-amber-500 text-slate-950 text-[10px] px-1.5 py-0.2 rounded-full font-bold"><?php echo array_sum($_SESSION['cart']); ?></span>
                <?php endif; ?>
            </a>

            <?php if(isset($_SESSION['user_name']) || isset($_SESSION['user_id'])): ?>
                <a href="customer_dashboard.php" class="text-slate-300 hover:text-amber-400 transition">My Orders</a>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" class="bg-amber-500/10 text-amber-400 px-3 py-1.5 rounded-lg border border-amber-500/20 hover:bg-amber-500 hover:text-slate-950 transition text-xs">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php" class="bg-red-500/20 hover:bg-red-500 text-red-300 hover:text-white px-4 py-2 rounded-xl transition border border-red-500/30">Logout</a>
            <?php else: ?>
                <a href="login.php" class="text-slate-300 hover:text-white transition">Login</a>
                <a href="register.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-4 py-2 rounded-xl transition">Register</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Product Details Section -->
    <main class="max-w-7xl mx-auto px-6 py-12 w-full">
        <!-- Breadcrumb -->
        <div class="mb-8 flex items-center gap-2 text-xs text-slate-400">
            <a href="index.php" class="hover:text-amber-400 transition">Home</a>
            <span>/</span>
            <a href="index.php?category=<?php echo urlencode($product['category']); ?>#catalog" class="hover:text-amber-400 transition">
                <?php echo htmlspecialchars($product['category']); ?>
            </a>
            <span>/</span>
            <span class="text-amber-400 font-semibold"><?php echo htmlspecialchars($product['title']); ?></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-10 shadow-2xl">
            <!-- Left: Large Product Image -->
            <div class="rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 relative group h-[350px] sm:h-[460px]">
                <img src="<?php echo htmlspecialchars($img_src); ?>" 
                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                     onerror="this.onerror=null; this.src='<?php echo $default_image; ?>';">
                <span class="absolute top-4 left-4 bg-slate-950/85 backdrop-blur-md text-amber-400 text-xs px-3.5 py-1.5 rounded-lg border border-amber-500/30 font-semibold">
                    <?php echo htmlspecialchars($product['category']); ?>
                </span>
            </div>

            <!-- Right: Full Product Info & Add to Cart -->
            <div class="flex flex-col justify-between space-y-6">
                <div>
                    <?php $stock_count = max(0, (int)($product['count'] ?? 0)); ?>
                    <div class="flex items-center gap-2 text-xs font-semibold mb-2 <?php echo $stock_count > 0 ? 'text-emerald-400' : 'text-red-400'; ?>">
                        <?php if ($stock_count > 0): ?>
                            <i class="fa-solid fa-circle-check"></i>
                            <span>In Stock — <?php echo $stock_count; ?> available for Islandwide Delivery</span>
                        <?php else: ?>
                            <i class="fa-solid fa-circle-xmark"></i>
                            <span>Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-white leading-tight">
                        <?php echo htmlspecialchars($product['title']); ?>
                    </h1>
                    <p class="text-3xl font-extrabold text-amber-400 mt-4">
                        LKR <?php echo number_format($product['price'], 2); ?>
                    </p>

                    <div class="border-t border-slate-800 my-6 pt-6">
                        <h3 class="text-xs uppercase tracking-wider text-slate-400 font-semibold mb-2">Product Description & Specifications</h3>
                        <p class="text-slate-300 text-sm leading-relaxed whitespace-pre-line">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </p>
                    </div>

                    <!-- Trust Badges -->
                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <div class="bg-slate-950/70 border border-slate-800 p-3 rounded-xl flex items-center gap-3 text-xs">
                            <i class="fa-solid fa-shield-halved text-amber-400 text-base"></i>
                            <span class="text-slate-300">5-Year Structural Warranty</span>
                        </div>
                        <div class="bg-slate-950/70 border border-slate-800 p-3 rounded-xl flex items-center gap-3 text-xs">
                            <i class="fa-solid fa-truck-fast text-amber-400 text-base"></i>
                            <span class="text-slate-300">Safe Doorstep Delivery</span>
                        </div>
                    </div>
                </div>

                <!-- Quantity Selector & Add to Cart Form -->
                <form action="cart_action.php?action=add" method="POST" class="pt-6 border-t border-slate-800 space-y-4">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    
                    <div class="flex items-center gap-4">
                        <label for="qty" class="text-xs font-semibold text-slate-400 uppercase">Quantity:</label>
                        <input type="number" id="qty" name="quantity" value="1" min="1" max="<?php echo max(1, min(20, $stock_count)); ?>" <?php echo $stock_count < 1 ? 'disabled' : ''; ?> class="w-24 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-center text-white font-bold focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                        <button type="submit" <?php echo $stock_count < 1 ? 'disabled' : ''; ?> class="flex-1 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 font-bold py-3.5 px-6 rounded-xl transition shadow-lg shadow-amber-500/20 cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-cart-plus"></i> <?php echo $stock_count > 0 ? 'Add to Cart' : 'Out of Stock'; ?>
                        </button>
                        <a href="index.php#catalog" class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold py-3.5 px-6 rounded-xl transition text-center text-sm">
                            &larr; Back to Catalog
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Related Products Section -->
        <?php if (!empty($related_products)): ?>
            <section class="mt-16">
                <h2 class="text-2xl font-bold text-white mb-6">More in <?php echo htmlspecialchars($product['category']); ?></h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <?php foreach ($related_products as $rel): ?>
                        <?php
                            $r_img = !empty($rel['image_url']) ? $rel['image_url'] : '';
                            if (empty($r_img)) $r_src = $default_image;
                            elseif (filter_var($r_img, FILTER_VALIDATE_URL)) $r_src = $r_img;
                            else $r_src = 'uploads/' . $r_img;
                        ?>
                        <a href="product_details.php?id=<?php echo $rel['id']; ?>" class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden hover:border-amber-500/40 transition group">
                            <div class="h-48 overflow-hidden bg-slate-800">
                                <img src="<?php echo htmlspecialchars($r_src); ?>" alt="<?php echo htmlspecialchars($rel['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" onerror="this.onerror=null; this.src='<?php echo $default_image; ?>';">
                            </div>
                            <div class="p-5">
                                <h3 class="text-base font-bold text-white group-hover:text-amber-400 transition"><?php echo htmlspecialchars($rel['title']); ?></h3>
                                <p class="text-sm font-bold text-amber-300 mt-2">LKR <?php echo number_format($rel['price'], 2); ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 text-slate-500 text-xs py-8 mt-12">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-center sm:text-left">
            <div>
                <span class="text-lg font-bold bg-gradient-to-r from-amber-200 to-amber-500 bg-clip-text text-transparent">LuxeLiving</span>
                <p class="mt-1">&copy; <?php echo date('Y'); ?> LuxeLiving Furniture Shop. All rights reserved.</p>
            </div>
            <div class="flex gap-6 text-slate-400">
                <a href="index.php" class="hover:text-amber-400 transition">Home</a>
                <a href="index.php#about" class="hover:text-amber-400 transition">About Us</a>
                <a href="index.php#contact" class="hover:text-amber-400 transition">Contact Us</a>
            </div>
        </div>
    </footer>

</body>
</html>
