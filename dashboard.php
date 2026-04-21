<?php
require_once "db.php";
require_login();

$role = $_SESSION["role"];
if ($role === "admin") {
    header("Location: admin.php");
    exit;
}
if ($role === "staff") {
    header("Location: staff.php");
    exit;
}

$activeQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status != 'Completed'");
$activeOrders = (int)(mysqli_fetch_assoc($activeQuery)["total"] ?? 0);
$estimatedTime = $activeOrders * 5;
$crowd = crowd_level($activeOrders);

$myOrders = mysqli_query($conn, "SELECT * FROM orders WHERE student_id = " . (int)$_SESSION["user_id"] . " ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <nav class="bg-white shadow-sm p-4">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="font-bold text-xl text-blue-700">Student Dashboard</h1>
            <div class="space-x-2">
                <a href="menu.php" class="bg-blue-600 text-white px-3 py-2 rounded">Menu</a>
                <a href="cart.php" class="bg-gray-700 text-white px-3 py-2 rounded">Cart</a>
                <a href="orders.php" class="bg-emerald-600 text-white px-3 py-2 rounded">Orders</a>
                <a href="feedback.php" class="bg-indigo-600 text-white px-3 py-2 rounded">Feedback</a>
                <a href="logout.php" class="bg-red-600 text-white px-3 py-2 rounded">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-4">
        <h2 class="text-lg text-gray-700">Welcome, <b><?= htmlspecialchars($_SESSION["name"]) ?></b></h2>
        <div class="grid md:grid-cols-3 gap-4 mt-4">
            <div class="bg-white rounded-xl p-4 shadow">
                <p class="text-sm text-gray-500">Active Orders</p>
                <p class="text-2xl font-bold"><?= $activeOrders ?></p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow">
                <p class="text-sm text-gray-500">Estimated Queue Time</p>
                <p class="text-2xl font-bold"><?= $estimatedTime ?> mins</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow">
                <p class="text-sm text-gray-500">Crowd Level</p>
                <span class="inline-block mt-1 px-3 py-1 rounded-full text-sm font-semibold <?= $crowd["class"] ?>"><?= $crowd["label"] ?></span>
            </div>
        </div>

        <div class="mt-6 bg-white rounded-xl shadow p-4">
            <h3 class="font-semibold text-lg">Recent Orders</h3>
            <div class="overflow-x-auto mt-3">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left border-b">
                            <th class="p-2">Order ID</th>
                            <th class="p-2">Status</th>
                            <th class="p-2">Total</th>
                            <th class="p-2">QR</th>
                            <th class="p-2">Time Slot</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($o = mysqli_fetch_assoc($myOrders)): ?>
                            <tr class="border-b">
                                <td class="p-2">#<?= $o["id"] ?></td>
                                <td class="p-2"><?= $o["status"] ?></td>
                                <td class="p-2">Rs <?= number_format((float)$o["total_price"], 2) ?></td>
                                <td class="p-2 text-xs"><?= htmlspecialchars($o["qr_code"]) ?></td>
                                <td class="p-2"><?= htmlspecialchars($o["timeslot"] ?? "-") ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
