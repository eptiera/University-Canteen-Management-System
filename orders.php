<?php
require_once "db.php";
require_role("student");

$studentId = (int)$_SESSION["user_id"];

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reorder_id"])) {
    $orderId = (int)$_POST["reorder_id"];
    $itemsQ = mysqli_query($conn, "SELECT food_id, quantity FROM order_items WHERE order_id = $orderId");
    while ($it = mysqli_fetch_assoc($itemsQ)) {
        $fId = (int)$it["food_id"];
        $qty = (int)$it["quantity"];
        if (!isset($_SESSION["cart"][$fId])) {
            $_SESSION["cart"][$fId] = 0;
        }
        $_SESSION["cart"][$fId] += $qty;
    }
    header("Location: cart.php");
    exit;
}

$activeQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status != 'Completed'");
$activeOrders = (int)(mysqli_fetch_assoc($activeQuery)["total"] ?? 0);
$crowd = crowd_level($activeOrders);
$estimate = $activeOrders * 5;

$orders = mysqli_query($conn, "SELECT * FROM orders WHERE student_id = $studentId ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        setInterval(function () {
            location.reload();
        }, 60000);
    </script>
</head>
<body class="bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto p-4">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-blue-700">My Orders</h1>
            <div class="space-x-2">
                <a href="dashboard.php" class="bg-gray-700 text-white px-3 py-2 rounded">Dashboard</a>
                <a href="menu.php" class="bg-blue-600 text-white px-3 py-2 rounded">Menu</a>
            </div>
        </div>

        <?php if (isset($_GET["placed"])): ?>
            <div class="mt-4 p-3 rounded bg-green-100 text-green-700">Order placed successfully.</div>
        <?php endif; ?>

        <div class="grid md:grid-cols-3 gap-4 mt-4">
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-sm text-gray-500">Live Queue Orders</p>
                <p class="font-bold text-2xl"><?= $activeOrders ?></p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-sm text-gray-500">Estimated Wait</p>
                <p class="font-bold text-2xl"><?= $estimate ?> mins</p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-sm text-gray-500">Crowd</p>
                <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold <?= $crowd["class"] ?>"><?= $crowd["label"] ?></span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow mt-5 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="p-3">Order</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Total</th>
                        <th class="p-3">Estimated</th>
                        <th class="p-3">QR Code</th>
                        <th class="p-3">Time Slot</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                        <tr class="border-b align-top">
                            <td class="p-3">#<?= (int)$order["id"] ?><br><span class="text-xs text-gray-500"><?= $order["created_at"] ?></span></td>
                            <td class="p-3"><?= htmlspecialchars($order["status"]) ?></td>
                            <td class="p-3">Rs <?= number_format((float)$order["total_price"], 2) ?></td>
                            <td class="p-3"><?= (int)$order["estimated_time"] ?> mins</td>
                            <td class="p-3">
                                <div class="bg-slate-100 p-2 rounded text-xs font-mono">
                                    <?= htmlspecialchars($order["qr_code"]) ?>
                                </div>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($order["timeslot"] ?? "-") ?></td>
                            <td class="p-3">
                                <form method="POST">
                                    <input type="hidden" name="reorder_id" value="<?= (int)$order["id"] ?>">
                                    <button class="bg-indigo-600 text-white px-2 py-1 rounded text-xs">Reorder</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
