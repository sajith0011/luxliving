<?php
session_start();
require_once 'config/db.php';
// Latest customer feedback (the page remains available before the feedback table is installed).
try {
    $feedback_stmt = $pdo->query("SELECT f.rating, f.feedback, f.created_at, u.full_name FROM customer_feedback f INNER JOIN users u ON u.id = f.user_id ORDER BY f.created_at DESC LIMIT 6");
    $customer_feedback = $feedback_stmt->fetchAll();
} catch (PDOException $e) {
    $customer_feedback = [];
}

$default_image = 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=800&q=80';

// 1. Fetch distinct categories automatically from database
try {
    $cat_stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

// 2. Filter products by Category & Search query
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : 'All';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];

    if ($selected_category !== 'All' && $selected_category !== '') {
        $sql .= " AND category = ?";
        $params[] = $selected_category;
    }

    if (!empty($search_query)) {
        $sql .= " AND (title LIKE ? OR description LIKE ? OR category LIKE ?)";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
    }

    $sql .= " ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LuxeLiving - Luxury Furniture Shop</title>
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
            <a href="index.php" class="text-amber-400 hover:text-amber-300 transition">Home</a>
            <a href="#catalog" class="text-slate-300 hover:text-amber-400 transition">Catalog</a>
            
            <a href="cart.php" class="text-slate-300 hover:text-amber-400 transition flex items-center gap-1.5 relative">
                <i class="fa-solid fa-cart-shopping"></i> Cart
                <?php if(!empty($_SESSION['cart'])): ?>
                    <span class="bg-amber-500 text-slate-950 text-[10px] px-1.5 py-0.2 rounded-full font-bold"><?php echo array_sum($_SESSION['cart']); ?></span>
                <?php endif; ?>
            </a>

            <a href="#feedback" class="text-slate-300 hover:text-amber-400 transition">Reviews</a>
            <a href="#about" class="text-slate-300 hover:text-amber-400 transition">About Us</a>
            <a href="#contact" class="text-slate-300 hover:text-amber-400 transition">Contact</a>
            
            <?php if(isset($_SESSION['user_name']) || isset($_SESSION['user_id'])): ?>
                <a href="customer_dashboard.php" class="text-slate-300 hover:text-amber-400 transition">My Orders</a>

                <?php if(isset($_SESSION['user_name'])): ?>
                    <span class="text-slate-400 hidden sm:inline">Hi, <strong class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" class="bg-amber-500/10 text-amber-400 px-3 py-1.5 rounded-lg border border-amber-500/20 hover:bg-amber-500 hover:text-slate-950 transition text-xs">Admin Panel</a>
                <?php endif; ?>

                <a href="logout.php" class="bg-red-500/20 hover:bg-red-500 text-red-300 hover:text-white px-4 py-2 rounded-xl transition border border-red-500/30">Logout</a>
            <?php else: ?>
                <a href="login.php" class="text-slate-300 hover:text-white transition">Login</a>
                <a href="register.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-4 py-2 rounded-xl transition shadow-lg shadow-amber-500/20">Register</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Header Section -->
    <header class="text-center py-20 px-4 max-w-4xl mx-auto">
        <span class="px-3.5 py-1.5 bg-amber-500/10 text-amber-400 text-xs tracking-wider uppercase rounded-full border border-amber-500/20 font-semibold">
            ✨ Premium Furniture & Luxury Decor
        </span>
        <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight mt-6 text-white leading-tight">
            Elevate Your Living Experience
        </h1>
        <p class="text-slate-400 mt-4 text-base sm:text-lg max-w-2xl mx-auto leading-relaxed">
            Discover modern, handcrafted furniture designed for luxury, comfort, and longevity. Crafted to transform every corner of your home.
        </p>
        <div class="mt-8 flex justify-center gap-4">
            <a href="#catalog" class="bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 font-semibold px-6 py-3 rounded-xl transition shadow-lg shadow-amber-500/20">Explore Catalog</a>
            <a href="#contact" class="bg-slate-900 border border-slate-700 hover:border-slate-500 text-slate-300 px-6 py-3 rounded-xl transition">Visit Showroom</a>
        </div>
    </header>

    <!-- Catalog Main Section -->
    <main id="catalog" class="max-w-7xl mx-auto px-6 py-12 w-full">
        
        <!-- Category Filter Tabs & Search Bar -->
        <div class="bg-slate-900/70 border border-slate-800 rounded-2xl p-5 mb-8 flex flex-col lg:flex-row justify-between items-center gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="index.php#catalog" 
                   class="px-4 py-2 rounded-xl text-xs font-semibold transition border <?php echo ($selected_category === 'All') ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-md shadow-amber-500/20' : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-amber-500/40'; ?>">
                    All Categories
                </a>

                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?php echo urlencode($cat); ?>#catalog" 
                       class="px-4 py-2 rounded-xl text-xs font-semibold transition border <?php echo (strcasecmp($selected_category, $cat) === 0) ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-md shadow-amber-500/20' : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-amber-500/40'; ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form action="index.php#catalog" method="GET" class="flex w-full lg:w-auto gap-2">
                <?php if ($selected_category !== 'All'): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_category); ?>">
                <?php endif; ?>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search furniture..." class="w-full lg:w-64 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-xs text-white focus:outline-none focus:border-amber-500">
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold px-4 py-2 rounded-xl text-xs transition cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if ($selected_category !== 'All' || !empty($search_query)): ?>
                    <a href="index.php#catalog" class="bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-2 rounded-xl text-xs flex items-center transition" title="Clear Filters">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="flex justify-between items-center mb-10 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-3xl font-bold text-white">
                    <?php echo ($selected_category === 'All') ? 'Our Exclusive Collection' : htmlspecialchars($selected_category) . ' Collection'; ?>
                </h2>
                <p class="text-sm text-slate-400 mt-1">Click any item to view full details, or add directly to your cart.</p>
            </div>
            <span class="text-xs font-semibold text-amber-400 bg-slate-900 border border-slate-800 px-4 py-2 rounded-xl">
                Showing <?php echo count($products); ?> Items
            </span>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if(!empty($products)): ?>
                <?php foreach($products as $product): ?>
                    <?php 
                        $img_path = !empty($product['image_url']) ? $product['image_url'] : '';
                        
                        if (empty($img_path)) {
                            $img_src = $default_image;
                        } elseif (filter_var($img_path, FILTER_VALIDATE_URL)) {
                            $img_src = $img_path; 
                        } else {
                            $img_src = 'uploads/' . $img_path;
                        }
                    ?>
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden hover:border-amber-500/40 transition duration-300 group shadow-xl flex flex-col justify-between">
                        <div>
                            <!-- Clickable Product Image -> Goes to product_details.php -->
                            <a href="product_details.php?id=<?php echo $product['id']; ?>" class="block h-60 overflow-hidden bg-slate-800 relative">
                                <img src="<?php echo htmlspecialchars($img_src); ?>" 
                                     alt="<?php echo htmlspecialchars($product['title'] ?? 'Furniture Product'); ?>" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                     onerror="this.onerror=null; this.src='<?php echo $default_image; ?>';">
                                <span class="absolute top-3 left-3 bg-slate-950/80 backdrop-blur-md text-amber-400 text-xs px-3 py-1 rounded-md border border-amber-500/20 font-medium">
                                    <?php echo htmlspecialchars($product['category'] ?? 'Luxury'); ?>
                                </span>
                                <span class="absolute bottom-3 right-3 bg-slate-950/80 backdrop-blur-md text-slate-200 text-[11px] px-2.5 py-1 rounded-md opacity-0 group-hover:opacity-100 transition">
                                    View Details &rarr;
                                </span>
                            </a>

                            <!-- Product Info -->
                            <div class="p-6">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>">
                                    <h3 class="text-xl font-bold text-white group-hover:text-amber-400 transition">
                                        <?php echo htmlspecialchars($product['title']); ?>
                                    </h3>
                                </a>
                                <p class="text-slate-400 text-xs mt-2 line-clamp-2 leading-relaxed">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Add to Cart Form Section -->
                        <div class="p-6 pt-0">
                            <form action="cart_action.php?action=add" method="POST" class="mt-2 flex justify-between items-center pt-4 border-t border-slate-800 w-full">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <div>
                                    <span class="text-xs text-slate-500 block">Price</span>
                                    <span class="text-lg font-bold text-amber-300">
                                        LKR <?php echo number_format($product['price'], 2); ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="product_details.php?id=<?php echo $product['id']; ?>" class="bg-slate-950 hover:bg-slate-800 text-slate-300 px-3 py-2 rounded-xl text-xs font-semibold transition border border-slate-800" title="View Full Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <button type="submit" <?php echo (int)($product['count'] ?? 0) < 1 ? 'disabled' : ''; ?> class="bg-slate-800 hover:bg-amber-500 hover:text-slate-950 disabled:opacity-50 disabled:cursor-not-allowed text-slate-200 px-4 py-2 rounded-xl text-xs font-semibold transition border border-slate-700 shadow-sm cursor-pointer">
                                        <?php echo (int)($product['count'] ?? 0) > 0 ? '+ Add to Cart' : 'Out of Stock'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-16 text-slate-500 bg-slate-900/50 rounded-2xl border border-slate-800">
                    <p>No furniture products found matching your selection.</p>
                    <a href="index.php#catalog" class="inline-block mt-4 bg-amber-500 text-slate-950 font-semibold text-xs px-4 py-2 rounded-xl">View All Furniture</a>
                </div>
            <?php endif; ?>
        </div>
    </main>


    <!-- Customer Feedback -->
    <section id="feedback" class="max-w-7xl mx-auto px-6 py-16 w-full border-t border-slate-900">
        <div class="flex flex-wrap justify-between items-end gap-4 mb-8">
            <div>
                <span class="text-amber-400 text-xs font-semibold uppercase tracking-widest">Customer stories</span>
                <h2 class="text-3xl font-bold text-white mt-2">What our customers say</h2>
                <p class="text-sm text-slate-400 mt-2">Recent feedback from the LuxeLiving community.</p>
            </div>
            <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                <a href="feedback.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm px-5 py-3 rounded-xl transition"><i class="fa-solid fa-pen mr-2"></i>Share your feedback</a>
            <?php elseif (!isset($_SESSION['user_id'])): ?>
                <a href="Login.php" class="bg-slate-900 border border-slate-700 hover:border-amber-500 text-slate-200 font-semibold text-sm px-5 py-3 rounded-xl transition">Sign in to leave feedback</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($customer_feedback)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($customer_feedback as $review): ?>
                    <article class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                        <div class="flex gap-1 text-amber-400 mb-4" aria-label="Rated <?php echo (int)$review['rating']; ?> out of 5">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <i class="fa-solid fa-star <?php echo $star <= (int)$review['rating'] ? '' : 'text-slate-700'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-slate-300 text-sm leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($review['feedback'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="mt-5 pt-4 border-t border-slate-800 flex justify-between items-center gap-3">
                            <span class="text-white font-semibold text-sm"><?php echo htmlspecialchars($review['full_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <time class="text-xs text-slate-500" datetime="<?php echo htmlspecialchars(date('c', strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(date('M j, Y', strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8'); ?></time>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center">
                <i class="fa-regular fa-comment-dots text-3xl text-slate-600 mb-3"></i>
                <p class="text-slate-300 font-semibold">No feedback yet</p>
                <p class="text-sm text-slate-500 mt-1">Customer reviews will appear here after they are submitted.</p>
            </div>
        <?php endif; ?>
    </section>
    <!-- About Section -->
    <section id="about" class="max-w-7xl mx-auto px-6 py-20 w-full border-t border-slate-900">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
                <span class="text-amber-400 font-semibold text-xs tracking-wider uppercase bg-amber-500/10 px-3 py-1 rounded-full border border-amber-500/20">
                    Craftsmanship & Passion
                </span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-4 leading-tight">
                    Redefining Comfort & Elegance For Your Home
                </h2>
                <p class="text-slate-400 text-sm mt-4 leading-relaxed">
                    At <strong class="text-amber-400">LuxeLiving</strong>, we believe that furniture is not just functional—it's an expression of your lifestyle. Based in Giriulla, Sri Lanka, we combine traditional craftsmanship with modern aesthetic designs to craft furniture that lasts for generations.
                </p>
                <p class="text-slate-400 text-sm mt-3 leading-relaxed">
                    Every piece in our catalog is built using ethically sourced solid timber, premium fabrics, and high-grade finishes, ensuring your home feels as luxurious as it looks.
                </p>

                <div class="grid grid-cols-2 gap-6 mt-8">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
                            <i class="fa-solid fa-gem text-xs"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-semibold text-sm">Premium Quality</h4>
                            <p class="text-slate-500 text-xs mt-0.5">Handpicked materials</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
                            <i class="fa-solid fa-tree text-xs"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-semibold text-sm">Solid Teak Timber</h4>
                            <p class="text-slate-500 text-xs mt-0.5">Durable wood construction</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
                            <i class="fa-solid fa-truck-fast text-xs"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-semibold text-sm">Islandwide Delivery</h4>
                            <p class="text-slate-500 text-xs mt-0.5">Safe & timely shipping</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
                            <i class="fa-solid fa-headset text-xs"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-semibold text-sm">Dedicated Support</h4>
                            <p class="text-slate-500 text-xs mt-0.5">Always here to assist</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative">
                <div class="relative rounded-2xl overflow-hidden border border-slate-800 shadow-2xl">
                    <img src="https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1000&q=80" alt="LuxeLiving Showroom Interior" class="w-full h-[420px] object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent"></div>
                </div>
                <div class="absolute -bottom-6 -left-6 bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-xl hidden sm:flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-500 text-slate-950 font-extrabold text-xl flex items-center justify-center">
                        10+
                    </div>
                    <div>
                        <h5 class="text-white font-bold text-sm">Years of Excellence</h5>
                        <p class="text-slate-400 text-xs">Crafting luxury homes</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact & Map Section -->
    <section id="contact" class="max-w-7xl mx-auto px-6 py-16 w-full border-t border-slate-900">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-white">Visit Our Flagship Store</h2>
            <p class="text-slate-400 text-sm mt-2">Experience luxury furniture in person at our Giriulla showroom.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-stretch">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 flex flex-col justify-between shadow-xl">
                <div>
                    <h3 class="text-2xl font-bold text-amber-400 mb-6">Store Details</h3>
                    
                    <div class="space-y-6 text-slate-300">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0 mt-1">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-white">Showroom Address</h4>
                                <p class="text-slate-400 text-sm mt-1">Colombo 05 Road, Dambadeniya, Giriulla</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0 mt-1">
                                <i class="fa-solid fa-phone"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-white">Phone & Mobile</h4>
                                <p class="text-slate-400 text-sm mt-1">+94 77 123 4567</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0 mt-1">
                                <i class="fa-solid fa-envelope"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-white">Email Address</h4>
                                <p class="text-slate-400 text-sm mt-1">info@luxeliving.lk</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0 mt-1">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-white">Opening Hours</h4>
                                <p class="text-slate-400 text-sm mt-1">Mon - Sat: 9:00 AM - 7:00 PM | Sunday: Closed</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-800 flex gap-4 text-slate-400">
                    <span class="text-xs text-slate-500 flex items-center">Follow Us:</span>
                    <a href="#" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-amber-500 hover:text-slate-950 transition"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-amber-500 hover:text-slate-950 transition"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center hover:bg-amber-500 hover:text-slate-950 transition"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden min-h-[350px] shadow-xl">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15827.380306884199!2d80.13934130926911!3d7.371255362666704!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae321a9930a354d%3A0x1554279b367f171e!2sDambadeniya!5e0!3m2!1sen!2slk!4v1785536536076!5m2!1sen!2slk"
                     width="100%" 
                     height="100%" 
                     style="border:0; min-height: 400px;" 
                     allowfullscreen=""     
                     loading="lazy" 
                     referrerpolicy="strict-origin-when-cross-origin">
                </iframe>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 text-slate-500 text-xs py-8 mt-12">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-center sm:text-left">
            <div>
                <span class="text-lg font-bold bg-gradient-to-r from-amber-200 to-amber-500 bg-clip-text text-transparent">LuxeLiving</span>
                <p class="mt-1">&copy; <?php echo date('Y'); ?> LuxeLiving Furniture Shop. All rights reserved.</p>
            </div>
            <div class="flex gap-6 text-slate-400">
                <a href="#" class="hover:text-amber-400 transition">Privacy Policy</a>
                <a href="#" class="hover:text-amber-400 transition">Terms of Service</a>
                <a href="#contact" class="hover:text-amber-400 transition">Contact Us</a>
            </div>
        </div>
    </footer>

</body>
</html>


