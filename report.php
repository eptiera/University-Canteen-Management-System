<?php
require_once "db.php";
require_role("admin");

$today = date("Y-m-d");
$sales = mysqli_query($conn, "SELECT p.*, o.created_at FROM payments p JOIN orders o ON o.id = p.order_id WHERE DATE(o.created_at) = '$today' ORDER BY p.id DESC");
$summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS orders, COALESCE(SUM(amount),0) AS revenue FROM payments p JOIN orders o ON o.id=p.order_id WHERE DATE(o.created_at)='$today'"));
$popular = mysqli_query($conn, "SELECT fi.name, SUM(oi.quantity) AS qty FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN food_items fi ON fi.id=oi.food_id WHERE DATE(o.created_at)='$today' GROUP BY oi.food_id ORDER BY qty DESC LIMIT 5");
$inventory = mysqli_query($conn, "SELECT fi.name, i.quantity FROM inventory i JOIN food_items fi ON fi.id=i.food_id ORDER BY i.quantity ASC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Sales Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto p-4">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-blue-700">Daily Sales Report (<?= $today ?>)</h1>
            <a href="admin.php" class="bg-gray-700 text-white px-3 py-2 rounded">Back to Admin</a>
        </div>

        <div class="grid md:grid-cols-2 gap-4 mt-4">
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-sm text-gray-500">Total Orders Today</p>
                <p class="text-2xl font-bold"><?= (int)($summary["orders"] ?? 0) ?></p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-sm text-gray-500">Revenue Today</p>
                <p class="text-2xl font-bold">Rs <?= number_format((float)($summary["revenue"] ?? 0), 2) ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-4 mt-4">
            <div class="bg-white rounded-xl shadow p-4">
                <h2 class="font-semibold mb-3">Payments Today</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left"><th class="p-2">Order</th><th class="p-2">Amount</th><th class="p-2">Method</th><th class="p-2">Status</th></tr></thead>
                        <tbody>
                        <?php while ($s = mysqli_fetch_assoc($sales)): ?>
                            <tr class="border-b">
                                <td class="p-2">#<?= (int)$s["order_id"] ?></td>
                                <td class="p-2">Rs <?= number_format((float)$s["amount"], 2) ?></td>
                                <td class="p-2"><?= htmlspecialchars($s["payment_method"]) ?></td>
                                <td class="p-2"><?= htmlspecialchars($s["status"]) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-4">
                <h2 class="font-semibold mb-3">Top Items Today</h2>
                <ul class="space-y-2 text-sm">
                    <?php while ($p = mysqli_fetch_assoc($popular)): ?>
                        <li class="border-b pb-2"><?= htmlspecialchars($p["name"]) ?> - <b><?= (int)$p["qty"] ?> sold</b></li>
                    <?php endwhile; ?>
                </ul>

                <h2 class="font-semibold mt-6 mb-3">Low Inventory Alerts</h2>
                <ul class="space-y-2 text-sm">
                    <?php while ($i = mysqli_fetch_assoc($inventory)): ?>
                        <li class="border-b pb-2"><?= htmlspecialchars($i["name"]) ?> - Qty: <b><?= (int)$i["quantity"] ?></b></li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
