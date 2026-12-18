<?php
session_start();
require_once 'config/db.php';

// Admin Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$msg = "";
$error = "";

// 1. Order Status Update (Pending -> Processing -> Shipped -> Delivered -> Cancelled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];

    $allowed_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    if ($order_id < 1 || !in_array($new_status, $allowed_statuses, true)) {
        $error = 'Invalid order status.';
    } else {
        try {
            $pdo->beginTransaction();
            $order_stmt = $pdo->prepare("SELECT status, inventory_deducted FROM orders WHERE id = ? FOR UPDATE");
            $order_stmt->execute([$order_id]);
            $order = $order_stmt->fetch();

            if (!$order) {
                throw new RuntimeException('Order not found.');
            }
            $old_status = $order['status'];
            if ($old_status === 'Cancelled' && $new_status !== 'Cancelled') {
                throw new RuntimeException('A cancelled order cannot be reopened.');
            }

            // Restore inventory only for orders whose stock was deducted at checkout.
            if ($new_status === 'Cancelled' && $old_status !== 'Cancelled' && (int)$order['inventory_deducted'] === 1) {
                $restore_stmt = $pdo->prepare("UPDATE products p JOIN (SELECT product_id, SUM(quantity) AS quantity FROM order_items WHERE order_id = ? GROUP BY product_id) oi ON oi.product_id = p.id SET p.`count` = p.`count` + oi.quantity");
                $restore_stmt->execute([$order_id]);
                $mark_restored = $pdo->prepare("UPDATE orders SET inventory_deducted = 0 WHERE id = ?");
                $mark_restored->execute([$order_id]);
            }

            $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $update_stmt->execute([$new_status, $order_id]);
            $pdo->commit();
            $msg = "Order #$order_id status updated to $new_status!";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to update order status.';
        }
    }
}

// 2. Add New Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $count = max(0, (int)($_POST['count'] ?? 0));

    // Image file upload (if a local file was selected)
    if (
        isset($_FILES['image_file']) &&
        $_FILES['image_file']['error'] === UPLOAD_ERR_OK
    ) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        $original_name = basename($_FILES['image_file']['name']);
        $file_name = time() . '_' . $original_name;
        $target_path = 'uploads/' . $file_name;

        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
            $image_url = $file_name;
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO products
            (title, category, price, description, image_url, `count`)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    if ($stmt->execute([$title, $category, $price, $description, $image_url, $count])) {
        $msg = "New product '$title' added successfully!";
    } else {
        $error = "Failed to add product.";
    }
}

// 3. Edit / Update Existing Product (Price, Title, Category, Description, Image)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $id = (int)$_POST['product_id'];
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']);
    $count = max(0, (int)($_POST['count'] ?? 0));

    // If new local image uploaded during edit
    if (!empty($_FILES['image_file']['name'])) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['image_file']['name']);
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], 'uploads/' . $file_name)) {
            $image_url = $file_name;
        }
    }

    $stmt = $pdo->prepare("UPDATE products SET title = ?, category = ?, price = ?, description = ?, image_url = ?, `count` = ? WHERE id = ?");
    if ($stmt->execute([$title, $category, $price, $description, $image_url, $count, $id])) {
        $msg = "Product #$id updated successfully!";
    } else {
        $error = "Failed to update product.";
    }
}

// 4. Delete Product
if (isset($_GET['delete_product'])) {
    $id = (int)$_GET['delete_product'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: admin_dashboard.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $error = "Cannot delete this product because it is linked to existing customer orders.";
    }
}

if (isset($_GET['deleted'])) {
    $msg = "Product deleted successfully!";
}

// --- Fetch Order Summary Stats ---
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$delivered_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Delivered'")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'Cancelled'")->fetchColumn();

// --- Fetch All Orders (Column name eka mokak unath error nowenna simple query eka) ---
$orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();

// --- Fetch All Products ---
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen font-sans">

    <!-- Navbar -->
    <nav class="px-8 py-4 bg-slate-900 border-b border-slate-800 flex justify-between items-center sticky top-0 z-40">
        <div class="flex items-center gap-3">
            <a href="index.php" class="text-2xl font-bold bg-gradient-to-r from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">
                LuxeLiving
            </a>
            <span class="text-xs bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-md font-semibold">
                Admin Control Panel
            </span>
        </div>
        <div class="flex items-center gap-4 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-amber-400 transition"><i class="fa-solid fa-store mr-1"></i> View Shop</a>
            <a href="logout.php" class="bg-red-500/20 hover:bg-red-500 text-red-300 hover:text-white px-4 py-2 rounded-xl transition border border-red-500/30">
                Logout
            </a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-6 py-8 space-y-10">

        <!-- Alerts -->
        <?php if (!empty($msg)): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm p-4 rounded-xl flex justify-between items-center">
                <span><i class="fa-solid fa-circle-check mr-2"></i><?php echo htmlspecialchars($msg); ?></span>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm p-4 rounded-xl flex justify-between items-center">
                <span><i class="fa-solid fa-triangle-exclamation mr-2"></i><?php echo htmlspecialchars($error); ?></span>
                <button onclick="this.parentElement.remove()" class="text-red-400 hover:text-white">&times;</button>
            </div>
        <?php endif; ?>

        <!-- 1. ORDER SUMMARY CARDS -->
        <section>
            <h2 class="text-xl font-bold text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-amber-400"></i> Business & Order Summary
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl shadow-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-400 uppercase font-semibold">Total Orders</span>
                        <i class="fa-solid fa-bag-shopping text-amber-400 text-lg"></i>
                    </div>
                    <p class="text-3xl font-extrabold text-white mt-3"><?php echo $total_orders; ?></p>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl shadow-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-400 uppercase font-semibold">Pending Orders</span>
                        <i class="fa-solid fa-clock text-yellow-400 text-lg"></i>
                    </div>
                    <p class="text-3xl font-extrabold text-yellow-400 mt-3"><?php echo $pending_orders; ?></p>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl shadow-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-400 uppercase font-semibold">Delivered Orders</span>
                        <i class="fa-solid fa-truck-ramp-box text-emerald-400 text-lg"></i>
                    </div>
                    <p class="text-3xl font-extrabold text-emerald-400 mt-3"><?php echo $delivered_orders; ?></p>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl shadow-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-400 uppercase font-semibold">Total Revenue</span>
                        <i class="fa-solid fa-coins text-amber-400 text-lg"></i>
                    </div>
                    <p class="text-2xl font-extrabold text-amber-300 mt-3">LKR <?php echo number_format($total_revenue, 2); ?></p>
                </div>
            </div>
        </section>

        <!-- 2. MANAGE CUSTOMER ORDERS -->
        <section class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-amber-400"></i> Customer Orders & Delivery Status
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-slate-400 text-xs uppercase">
                            <th class="py-3 px-4">Order ID</th>
                            <th class="py-3 px-4">Customer & Contact</th>
                            <th class="py-3 px-4">Items Ordered</th>
                            <th class="py-3 px-4">Total Amount</th>
                            <th class="py-3 px-4">Current Status</th>
                            <th class="py-3 px-4">Update Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                    // Customer details fetch safely
                                    $u_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                                    $u_stmt->execute([$order['user_id']]);
                                    $user_info = $u_stmt->fetch();
                                    $cust_display = $user_info['name'] ?? ($user_info['username'] ?? ($user_info['full_name'] ?? ($user_info['email'] ?? 'User #' . $order['user_id'])));

                                    // Fetch items for this specific order
                                    $oi_stmt = $pdo->prepare("
                                        SELECT oi.quantity, p.title 
                                        FROM order_items oi 
                                        LEFT JOIN products p ON oi.product_id = p.id 
                                        WHERE oi.order_id = ?
                                    ");
                                    $oi_stmt->execute([$order['id']]);
                                    $items = $oi_stmt->fetchAll();

                                    // Status badge color
                                    $status = $order['status'];
                                    $badge_class = "bg-yellow-500/10 text-yellow-400 border-yellow-500/30";
                                    if ($status === 'Delivered') {
                                        $badge_class = "bg-emerald-500/10 text-emerald-400 border-emerald-500/30";
                                    } elseif ($status === 'Shipped' || $status === 'Processing') {
                                        $badge_class = "bg-blue-500/10 text-blue-400 border-blue-500/30";
                                    } elseif ($status === 'Cancelled') {
                                        $badge_class = "bg-red-500/10 text-red-400 border-red-500/30";
                                    }
                                ?>
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-4 px-4 font-bold text-amber-400">#<?php echo $order['id']; ?>
                                        <span class="block text-[11px] font-normal text-slate-500"><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <p class="font-semibold text-white"><?php echo htmlspecialchars($cust_display); ?></p>
                                        <p class="text-xs text-slate-400"><i class="fa-solid fa-phone text-[10px] mr-1"></i><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></p>
                                        <p class="text-xs text-slate-500 mt-0.5 max-w-xs"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                                    </td>
                                    <td class="py-4 px-4 text-xs text-slate-300">
                                        <ul class="space-y-1">
                                            <?php foreach ($items as $it): ?>
                                                <li>• <?php echo htmlspecialchars($it['title'] ?? 'Product'); ?> <span class="text-amber-400 font-bold">(x<?php echo $it['quantity']; ?>)</span></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                    <td class="py-4 px-4 font-bold text-white">
                                        LKR <?php echo number_format($order['total_amount'], 2); ?>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold border <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($status); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <form action="admin_dashboard.php" method="POST" class="flex items-center gap-2">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" class="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-amber-500">
                                                <option value="Pending" <?php if($status=='Pending') echo 'selected'; ?>>Pending</option>
                                                <option value="Processing" <?php if($status=='Processing') echo 'selected'; ?>>Processing</option>
                                                <option value="Shipped" <?php if($status=='Shipped') echo 'selected'; ?>>Shipped</option>
                                                <option value="Delivered" <?php if($status=='Delivered') echo 'selected'; ?>>Delivered</option>
                                                <option value="Cancelled" <?php if($status=='Cancelled') echo 'selected'; ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_order_status" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                                                Save
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-500">No orders placed yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 3. ADD NEW PRODUCT & MANAGE EXISTING PRODUCTS -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Add New Product Form -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl h-fit">
                <h2 class="text-lg font-bold text-white mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-amber-400"></i> Add New Furniture
                </h2>
                <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Product Title</label>
                        <input type="text" name="title" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="e.g., Royal Teak Sofa">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Category</label>
                            <input type="text" name="category" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="Sofas / Beds">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Price (LKR)</label>
                            <input type="number" step="0.01" name="price" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="45000">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Description</label>
                        <textarea name="description" required rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="Product details..."></textarea>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Product Count</label>
                        <input type="number" name="count" min="0" step="1" value="0" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="Available quantity">
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Image URL (Optional)</label>
                        <input type="text" name="image_url" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none" placeholder="https://...">
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Or Upload Image File</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-amber-400 hover:file:bg-slate-700">
                    </div>

                    <button type="submit" name="add_product" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-3 rounded-xl transition shadow-lg shadow-amber-500/20 cursor-pointer">
                        + Add Product
                    </button>
                </form>
            </div>

            <!-- Manage Products Table (Edit Price/Details & Delete) -->
            <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
                <h2 class="text-lg font-bold text-white mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-couch text-amber-400"></i> Manage Catalog Products (Edit & Delete)
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-400 text-xs uppercase">
                                <th class="py-3 px-3">ID</th>
                                <th class="py-3 px-3">Product</th>
                                <th class="py-3 px-3">Category</th>
                                <th class="py-3 px-3">Price (LKR)</th>
                                <th class="py-3 px-3">Stock</th>
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            <?php foreach ($products as $prod): ?>
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-3 px-3 text-slate-400">#<?php echo $prod['id']; ?></td>
                                    <td class="py-3 px-3 font-semibold text-white"><?php echo htmlspecialchars($prod['title']); ?></td>
                                    <td class="py-3 px-3 text-xs text-amber-400"><?php echo htmlspecialchars($prod['category']); ?></td>
                                    <td class="py-3 px-3 font-bold text-emerald-400"><?php echo number_format($prod['price'], 2); ?></td>
                                    <td class="py-3 px-3 text-slate-300"><?php echo (int)($prod['count'] ?? 0); ?></td>
                                    <td class="py-3 px-3 text-right space-x-2">
                                        <!-- Edit Button -->
                                        <button type="button" 
                                                onclick='openEditModal(<?php echo json_encode($prod); ?>)'
                                                class="bg-blue-500/10 hover:bg-blue-500 text-blue-400 hover:text-white border border-blue-500/30 px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </button>

                                        <!-- Delete Button -->
                                        <a href="admin_dashboard.php?delete_product=<?php echo $prod['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this product?');"
                                           class="inline-block bg-red-500/10 hover:bg-red-500 text-red-400 hover:text-white border border-red-500/30 px-3 py-1.5 rounded-lg text-xs transition">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- EDIT PRODUCT MODAL -->
    <div id="editModal" class="fixed inset-0 bg-black/75 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-slate-900 border border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex justify-between items-center mb-4 border-b border-slate-800 pb-3">
                <h3 class="text-lg font-bold text-amber-400">Edit Product Details</h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-white text-xl">&times;</button>
            </div>

            <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                <input type="hidden" name="product_id" id="edit_id">

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Product Title</label>
                    <input type="text" name="title" id="edit_title" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Category</label>
                        <input type="text" name="category" id="edit_category" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Price (LKR)</label>
                        <input type="number" step="0.01" name="price" id="edit_price" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Description</label>
                    <textarea name="description" id="edit_description" required rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Product Count</label>
                    <input type="number" name="count" id="edit_count" min="0" step="1" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Image URL / Filename</label>
                    <input type="text" name="image_url" id="edit_image_url" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Replace Image (Optional)</label>
                    <input type="file" name="image_file" accept="image/*" class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-amber-400">
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:bg-slate-700 text-xs">Cancel</button>
                    <button type="submit" name="edit_product" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs cursor-pointer">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(product) {
            document.getElementById('edit_id').value = product.id;
            document.getElementById('edit_title').value = product.title;
            document.getElementById('edit_category').value = product.category;
            document.getElementById('edit_price').value = product.price;
            document.getElementById('edit_count').value = product.count ?? 0;
            document.getElementById('edit_description').value = product.description;
            document.getElementById('edit_image_url').value = product.image_url || '';
            
            const modal = document.getElementById('editModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>

</body>
</html>
