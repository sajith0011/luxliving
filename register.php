<?php
require_once 'config/db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $password  = $_POST['password'];

    if (!empty($full_name) && !empty($email) && !empty($password) && !empty($phone)) {
        // Password hashing for security
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $phone, $hashed_password])) {
                $message = "<div class='p-3 bg-emerald-500/20 text-emerald-300 rounded-lg mb-4 text-sm'>Account created successfully! <a href='login.php' class='underline font-bold'>Login here</a></div>";
            }
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "<div class='p-3 bg-red-500/20 text-red-300 rounded-lg mb-4 text-sm'>Email already exists!</div>";
            } else {
                $message = "<div class='p-3 bg-red-500/20 text-red-300 rounded-lg mb-4 text-sm'>Something went wrong. Try again!</div>";
            }
        }
    } else {
        $message = "<div class='p-3 bg-amber-500/20 text-amber-300 rounded-lg mb-4 text-sm'>Please fill all fields!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - LuxeLiving Furniture Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-8 shadow-2xl shadow-blue-900/10">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold bg-gradient-to-r from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">LuxeLiving</h1>
            <p class="text-sm text-slate-400 mt-1">Create your luxury shopping account</p>
        </div>

        <?php echo $message; ?>

        <form action="register.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs uppercase tracking-wider text-slate-400 mb-1">Full Name</label>
                <input type="text" name="full_name" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400 text-white placeholder-slate-500">
            </div>

            <div>
                <label class="block text-xs uppercase tracking-wider text-slate-400 mb-1">Email Address</label>
                <input type="email" name="email" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400 text-white placeholder-slate-500">
            </div>

            <div>
                <label class="block text-xs uppercase tracking-wider text-slate-400 mb-1">Phone Number</label>
                <input type="text" name="phone" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400 text-white placeholder-slate-500">
            </div>

            <div>
                <label class="block text-xs uppercase tracking-wider text-slate-400 mb-1">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400 text-white placeholder-slate-500">
            </div>

            <button type="submit" class="w-full py-3 mt-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 font-semibold text-slate-950 rounded-xl transition shadow-lg shadow-amber-500/20">
                Register
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 mt-6">
            Already have an account? <a href="login.php" class="text-amber-400 font-semibold hover:underline">Login here</a>
        </p>
    </div>

</body>
</html>