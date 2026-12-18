<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: Login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = isset($_GET['submitted']);
$rating = '';
$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $feedback = trim($_POST['feedback'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    }
    if ($rating === false || $rating === null || $rating < 1 || $rating > 5) {
        $errors[] = 'Please choose a rating from 1 to 5.';
    }
    if ($feedback === '' || mb_strlen($feedback) < 10 || mb_strlen($feedback) > 2000) {
        $errors[] = 'Feedback must be between 10 and 2,000 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO customer_feedback (user_id, rating, feedback) VALUES (?, ?, ?)');
        $stmt->execute([(int)$_SESSION['user_id'], $rating, $feedback]);
        header('Location: feedback.php?submitted=1');
        exit;
    }
}

$display_name = $_SESSION['user_name'] ?? 'Customer';
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Feedback - LuxeLiving</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen font-sans">
    <nav class="px-6 sm:px-8 py-4 bg-slate-900 border-b border-slate-800 flex justify-between items-center sticky top-0 z-40">
        <a href="index.php" class="text-2xl font-bold bg-gradient-to-r from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">LuxeLiving</a>
        <div class="flex items-center gap-4 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-amber-400">Shop</a>
            <a href="customer_dashboard.php" class="text-slate-300 hover:text-amber-400">My Orders</a>
            <a href="cart.php" class="text-slate-300 hover:text-amber-400"><i class="fa-solid fa-cart-shopping"></i><?php if ($cart_count): ?><span class="ml-1"><?php echo $cart_count; ?></span><?php endif; ?></a>
        </div>
    </nav>

    <main class="max-w-3xl mx-auto px-5 py-12">
        <a href="customer_dashboard.php" class="text-sm text-slate-400 hover:text-amber-400"><i class="fa-solid fa-arrow-left mr-2"></i>Back to My Orders</a>
        <section class="mt-6 bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-9 shadow-xl">
            <div class="mb-7">
                <span class="text-amber-400 text-sm font-semibold uppercase tracking-wider">We value your opinion</span>
                <h1 class="text-3xl font-bold text-white mt-2">Share your feedback</h1>
                <p class="text-slate-400 mt-2">Tell us how we can make your LuxeLiving experience better, <?php echo htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>

            <?php if ($success): ?>
                <div role="status" class="mb-6 bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 p-4 rounded-xl"><i class="fa-solid fa-circle-check mr-2"></i>Thank you! Your feedback has been received.</div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div role="alert" class="mb-6 bg-red-500/10 border border-red-500/30 text-red-300 p-4 rounded-xl">
                    <?php foreach ($errors as $error): ?><p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="feedback.php" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <fieldset>
                    <legend class="block text-sm font-semibold text-slate-200 mb-3">How would you rate your experience?</legend>
                    <div class="flex flex-wrap gap-3">
                        <?php for ($score = 1; $score <= 5; $score++): ?>
                            <label class="cursor-pointer">
                                <input class="peer sr-only" type="radio" name="rating" value="<?php echo $score; ?>" required <?php echo (string)$rating === (string)$score ? 'checked' : ''; ?>>
                                <span class="inline-flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-300 transition peer-checked:border-amber-400 peer-checked:bg-amber-500/10 peer-checked:text-amber-300 hover:border-amber-500/60">
                                    <i class="fa-solid fa-star"></i><?php echo $score; ?>
                                </span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
                <div>
                    <label for="feedback" class="block text-sm font-semibold text-slate-200 mb-2">Your feedback</label>
                    <textarea id="feedback" name="feedback" rows="6" minlength="10" maxlength="2000" required placeholder="What did you enjoy? What could we improve?" class="w-full rounded-xl bg-slate-950 border border-slate-700 px-4 py-3 text-white placeholder-slate-500 focus:outline-none focus:border-amber-500"><?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <p class="text-xs text-slate-500 mt-2">Please write between 10 and 2,000 characters.</p>
                </div>
                <button type="submit" class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold px-6 py-3 rounded-xl transition"><i class="fa-solid fa-paper-plane mr-2"></i>Send Feedback</button>
            </form>
        </section>
    </main>
</body>
</html>

