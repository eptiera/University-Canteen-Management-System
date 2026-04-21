<?php
require_once "db.php";
require_role(["staff", "admin"]);

$message = "";
$tab = clean_input($_GET["tab"] ?? "dashboard");
$allowedTabs = ["dashboard", "orders", "history"];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = "dashboard";
}
$orderFilter = clean_input($_GET["status"] ?? "Pending");
if (!in_array($orderFilter, ["Pending", "Preparing"], true)) {
    $orderFilter = "Pending";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["order_id"], $_POST["new_status"])) {
        $orderId = (int)$_POST["order_id"];
        $status = clean_input($_POST["new_status"]);
        if (in_array($status, ["Pending", "Preparing", "Completed"], true)) {
            $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $orderId);
            mysqli_stmt_execute($stmt);
            $message = "Order status updated.";
        }
    }
    if (isset($_POST["verify_qr"])) {
        $qr = clean_input($_POST["verify_qr"]);
        $res = mysqli_query($conn, "SELECT id, status FROM orders WHERE qr_code = '" . mysqli_real_escape_string($conn, $qr) . "' LIMIT 1");
        $found = mysqli_fetch_assoc($res);
        if ($found) {
            $message = "QR verified for Order #" . $found["id"] . " (Status: " . $found["status"] . ")";
        } else {
            $message = "QR not found.";
        }
    }
}

$pendingCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Pending'"))["t"] ?? 0);
$preparingCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Preparing'"))["t"] ?? 0);
$completedCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Completed'"))["t"] ?? 0);
$orders = mysqli_query($conn, "SELECT o.*, s.name AS student_name FROM orders o JOIN students s ON o.student_id = s.id WHERE o.status='" . mysqli_real_escape_string($conn, $orderFilter) . "' ORDER BY o.id DESC");
$history = mysqli_query($conn, "SELECT o.*, s.name AS student_name FROM orders o JOIN students s ON o.student_id = s.id WHERE o.status='Completed' ORDER BY o.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">
    <div class="min-h-screen grid md:grid-cols-[250px_1fr]">
        <aside class="bg-slate-900 text-white p-5">
            <h1 class="text-xl font-bold">Staff Portal</h1>
            <p class="text-xs text-slate-300 mt-1"><?= htmlspecialchars($_SESSION["name"]) ?></p>
            <nav class="mt-6 space-y-2 text-sm">
                <a href="staff.php?tab=dashboard" class="block px-3 py-2 rounded <?= $tab === "dashboard" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Dashboard</a>
                <a href="staff.php?tab=orders&status=Pending" class="block px-3 py-2 rounded <?= $tab === "orders" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Orders (Pending/Preparing)</a>
                <a href="staff.php?tab=history" class="block px-3 py-2 rounded <?= $tab === "history" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">History</a>
            </nav>
            <a href="logout.php" class="block mt-6 px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-sm">Logout</a>
        </aside>

        <main class="p-4 md:p-6">
            <?php if ($message !== ""): ?>
                <div class="mb-4 p-3 rounded bg-blue-100 text-blue-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($tab === "dashboard"): ?>
                <h2 class="text-2xl font-bold text-blue-700">Dashboard</h2>
                <div class="grid md:grid-cols-3 gap-4 mt-4">
                    <div class="bg-yellow-50 p-4 rounded-xl border border-yellow-200"><p>Pending Orders</p><p class="text-2xl font-bold"><?= $pendingCount ?></p></div>
                    <div class="bg-orange-50 p-4 rounded-xl border border-orange-200"><p>Preparing Orders</p><p class="text-2xl font-bold"><?= $preparingCount ?></p></div>
                    <div class="bg-green-50 p-4 rounded-xl border border-green-200"><p>Completed Orders</p><p class="text-2xl font-bold"><?= $completedCount ?></p></div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow mt-5">
                    <h3 class="font-semibold text-lg">Verify QR Pickup</h3>
                    <form method="POST" class="mt-3 flex gap-2">
                        <input name="verify_qr" placeholder="Paste QR code string" class="border rounded p-2 flex-1" required>
                        <button class="bg-emerald-600 text-white px-4 rounded">Verify</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($tab === "orders"): ?>
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold text-blue-700">Orders</h2>
                    <div class="space-x-2">
                        <a href="staff.php?tab=orders&status=Pending" class="px-3 py-1 rounded <?= $orderFilter === "Pending" ? "bg-yellow-500 text-white" : "bg-white border" ?>">Pending</a>
                        <a href="staff.php?tab=orders&status=Preparing" class="px-3 py-1 rounded <?= $orderFilter === "Preparing" ? "bg-orange-500 text-white" : "bg-white border" ?>">Preparing</a>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="p-3">Order</th>
                                <th class="p-3">Student</th>
                                <th class="p-3">Total</th>
                                <th class="p-3">QR</th>
                                <th class="p-3">Time Slot</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                                <tr class="border-b">
                                    <td class="p-3">#<?= (int)$o["id"] ?></td>
                                    <td class="p-3"><?= htmlspecialchars($o["student_name"]) ?></td>
                                    <td class="p-3">Rs <?= number_format((float)$o["total_price"], 2) ?></td>
                                    <td class="p-3 text-xs font-mono"><?= htmlspecialchars($o["qr_code"]) ?></td>
                                    <td class="p-3"><?= htmlspecialchars($o["timeslot"] ?? "-") ?></td>
                                    <td class="p-3"><?= htmlspecialchars($o["status"]) ?></td>
                                    <td class="p-3">
                                        <form method="POST" class="flex gap-2">
                                            <input type="hidden" name="order_id" value="<?= (int)$o["id"] ?>">
                                            <select name="new_status" class="border rounded p-1">
                                                <option <?= $o["status"] === "Pending" ? "selected" : "" ?>>Pending</option>
                                                <option <?= $o["status"] === "Preparing" ? "selected" : "" ?>>Preparing</option>
                                                <option <?= $o["status"] === "Completed" ? "selected" : "" ?>>Completed</option>
                                            </select>
                                            <button class="bg-blue-600 text-white px-2 rounded">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($tab === "history"): ?>
                <h2 class="text-2xl font-bold text-blue-700">Order History (Completed)</h2>
                <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="p-3">Order</th>
                                <th class="p-3">Student</th>
                                <th class="p-3">Total</th>
                                <th class="p-3">QR</th>
                                <th class="p-3">Completed Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($h = mysqli_fetch_assoc($history)): ?>
                                <tr class="border-b">
                                    <td class="p-3">#<?= (int)$h["id"] ?></td>
                                    <td class="p-3"><?= htmlspecialchars($h["student_name"]) ?></td>
                                    <td class="p-3">Rs <?= number_format((float)$h["total_price"], 2) ?></td>
                                    <td class="p-3 text-xs font-mono"><?= htmlspecialchars($h["qr_code"]) ?></td>
                                    <td class="p-3"><?= htmlspecialchars($h["created_at"]) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
</body>
</html>
