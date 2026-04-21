<?php
require_once "db.php";
require_role("admin");

$msg = "";
$tab = clean_input($_GET["tab"] ?? "dashboard");
$allowedTabs = ["dashboard", "orders", "history", "students", "staffs"];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = "dashboard";
}
$orderFilter = clean_input($_GET["status"] ?? "Pending");
if (!in_array($orderFilter, ["Pending", "Preparing"], true)) {
    $orderFilter = "Pending";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "add_staff") {
        $name = clean_input($_POST["staff_name"] ?? "");
        $email = clean_input($_POST["staff_email"] ?? "");
        $department = clean_input($_POST["staff_department"] ?? "");
        $password = $_POST["staff_password"] ?? "";
        if ($name === "" || $email === "" || $department === "" || $password === "") {
            $msg = "Please fill all staff fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = "Invalid staff email.";
        } else {
            $checkAdmin = mysqli_prepare($conn, "SELECT id FROM admins WHERE email = ?");
            mysqli_stmt_bind_param($checkAdmin, "s", $email);
            mysqli_stmt_execute($checkAdmin);
            mysqli_stmt_store_result($checkAdmin);

            $checkStaff = mysqli_prepare($conn, "SELECT id FROM staff WHERE email = ?");
            mysqli_stmt_bind_param($checkStaff, "s", $email);
            mysqli_stmt_execute($checkStaff);
            mysqli_stmt_store_result($checkStaff);

            $checkStudent = mysqli_prepare($conn, "SELECT id FROM students WHERE email = ?");
            mysqli_stmt_bind_param($checkStudent, "s", $email);
            mysqli_stmt_execute($checkStudent);
            mysqli_stmt_store_result($checkStudent);

            if (
                mysqli_stmt_num_rows($checkAdmin) > 0 ||
                mysqli_stmt_num_rows($checkStaff) > 0 ||
                mysqli_stmt_num_rows($checkStudent) > 0
            ) {
                $msg = "Staff email already exists.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $staffInsert = mysqli_prepare($conn, "INSERT INTO staff (name, email, password, department) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($staffInsert, "ssss", $name, $email, $hash, $department);
                if (mysqli_stmt_execute($staffInsert)) {
                    $msg = "Staff account created.";
                } else {
                    $msg = "Staff creation failed.";
                }
            }
        }
    }

    if ($action === "add_menu") {
        $name = clean_input($_POST["name"] ?? "");
        $price = (float)($_POST["price"] ?? 0);
        $category = clean_input($_POST["category"] ?? "");
        $stock = (int)($_POST["stock"] ?? 0);
        $image = clean_input($_POST["image"] ?? "");
        $avail = isset($_POST["is_available"]) ? 1 : 0;
        if ($name !== "" && $price > 0 && $category !== "") {
            $stmt = mysqli_prepare($conn, "INSERT INTO food_items (name, price, category, stock, image, is_available) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sdsisi", $name, $price, $category, $stock, $image, $avail);
            mysqli_stmt_execute($stmt);
            $foodId = mysqli_insert_id($conn);
            mysqli_query($conn, "INSERT INTO inventory (food_id, quantity) VALUES ($foodId, $stock)");
            $msg = "Menu item added.";
        }
    }

    if ($action === "update_menu") {
        $id = (int)$_POST["id"];
        $name = clean_input($_POST["name"] ?? "");
        $price = (float)($_POST["price"] ?? 0);
        $category = clean_input($_POST["category"] ?? "");
        $stock = (int)($_POST["stock"] ?? 0);
        $image = clean_input($_POST["image"] ?? "");
        $avail = isset($_POST["is_available"]) ? 1 : 0;
        $stmt = mysqli_prepare($conn, "UPDATE food_items SET name=?, price=?, category=?, stock=?, image=?, is_available=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sdsisii", $name, $price, $category, $stock, $image, $avail, $id);
        mysqli_stmt_execute($stmt);
        mysqli_query($conn, "UPDATE inventory SET quantity = $stock WHERE food_id = $id");
        $msg = "Menu item updated.";
    }

    if ($action === "delete_menu") {
        $id = (int)$_POST["id"];
        mysqli_query($conn, "DELETE FROM food_items WHERE id = $id");
        $msg = "Menu item deleted.";
    }
}

$stats = [
    "orders" => (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders"))["t"] ?? 0),
    "revenue" => (float)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) AS t FROM payments WHERE status='Paid'"))["t"] ?? 0),
    "users" => (int)(
        (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM admins"))["t"] ?? 0) +
        (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM staff"))["t"] ?? 0) +
        (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM students"))["t"] ?? 0)
    ),
];

$pendingCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Pending'"))["t"] ?? 0);
$preparingCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Preparing'"))["t"] ?? 0);
$completedCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status='Completed'"))["t"] ?? 0);

$ordersByStatus = mysqli_query($conn, "SELECT o.id, o.total_price, o.status, o.timeslot, o.created_at, s.name FROM orders o JOIN students s ON o.student_id=s.id WHERE o.status='" . mysqli_real_escape_string($conn, $orderFilter) . "' ORDER BY o.id DESC");
$orderHistory = mysqli_query($conn, "SELECT o.id, o.total_price, o.status, o.created_at, s.name FROM orders o JOIN students s ON o.student_id=s.id WHERE o.status='Completed' ORDER BY o.id DESC");
$studentsList = mysqli_query($conn, "SELECT id, student_id, name, email, department FROM students ORDER BY id DESC");
$staffList = mysqli_query($conn, "SELECT id, name, email, department, created_at FROM staff ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">
    <div class="min-h-screen grid md:grid-cols-[260px_1fr]">
        <aside class="bg-slate-900 text-white p-5">
            <h1 class="text-xl font-bold">Admin Portal</h1>
            <p class="text-xs text-slate-300 mt-1"><?= htmlspecialchars($_SESSION["name"]) ?></p>
            <nav class="mt-6 space-y-2 text-sm">
                <a href="admin.php?tab=dashboard" class="block px-3 py-2 rounded <?= $tab === "dashboard" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Dashboard</a>
                <a href="admin.php?tab=orders&status=Pending" class="block px-3 py-2 rounded <?= $tab === "orders" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Orders (Pending/Preparing)</a>
                <a href="admin.php?tab=history" class="block px-3 py-2 rounded <?= $tab === "history" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">History</a>
                <a href="admin.php?tab=students" class="block px-3 py-2 rounded <?= $tab === "students" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Students</a>
                <a href="admin.php?tab=staffs" class="block px-3 py-2 rounded <?= $tab === "staffs" ? "bg-blue-600" : "bg-slate-800 hover:bg-slate-700" ?>">Staffs (Create Staffs)</a>
            </nav>
            <div class="mt-6 space-y-2 text-sm">
                <a href="report.php" class="block px-3 py-2 rounded bg-emerald-600 hover:bg-emerald-700">Daily Report</a>
                <a href="logout.php" class="block px-3 py-2 rounded bg-red-600 hover:bg-red-700">Logout</a>
            </div>
        </aside>

        <main class="p-4 md:p-6">
            <?php if ($msg !== ""): ?>
                <div class="mb-4 p-3 rounded bg-blue-100 text-blue-700"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if ($tab === "dashboard"): ?>
                <h2 class="text-2xl font-bold text-blue-700">Dashboard</h2>
                <div class="grid md:grid-cols-3 gap-4 mt-4">
                    <div class="bg-white p-4 rounded-xl shadow"><p class="text-sm text-gray-500">Total Orders</p><p class="text-2xl font-bold"><?= $stats["orders"] ?></p></div>
                    <div class="bg-white p-4 rounded-xl shadow"><p class="text-sm text-gray-500">Revenue</p><p class="text-2xl font-bold">Rs <?= number_format($stats["revenue"], 2) ?></p></div>
                    <div class="bg-white p-4 rounded-xl shadow"><p class="text-sm text-gray-500">Users</p><p class="text-2xl font-bold"><?= $stats["users"] ?></p></div>
                </div>
                <div class="grid md:grid-cols-3 gap-4 mt-4">
                    <div class="bg-yellow-50 p-4 rounded-xl border border-yellow-200"><p>Pending Orders</p><p class="text-2xl font-bold"><?= $pendingCount ?></p></div>
                    <div class="bg-orange-50 p-4 rounded-xl border border-orange-200"><p>Preparing Orders</p><p class="text-2xl font-bold"><?= $preparingCount ?></p></div>
                    <div class="bg-green-50 p-4 rounded-xl border border-green-200"><p>Completed Orders</p><p class="text-2xl font-bold"><?= $completedCount ?></p></div>
                </div>
            <?php endif; ?>

            <?php if ($tab === "orders"): ?>
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold text-blue-700">Orders</h2>
                    <div class="space-x-2">
                        <a href="admin.php?tab=orders&status=Pending" class="px-3 py-1 rounded <?= $orderFilter === "Pending" ? "bg-yellow-500 text-white" : "bg-white border" ?>">Pending</a>
                        <a href="admin.php?tab=orders&status=Preparing" class="px-3 py-1 rounded <?= $orderFilter === "Preparing" ? "bg-orange-500 text-white" : "bg-white border" ?>">Preparing</a>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left"><th class="p-3">Order</th><th class="p-3">Student</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Slot</th><th class="p-3">Time</th></tr></thead>
                        <tbody>
                        <?php while ($o = mysqli_fetch_assoc($ordersByStatus)): ?>
                            <tr class="border-b">
                                <td class="p-3">#<?= (int)$o["id"] ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["name"]) ?></td>
                                <td class="p-3">Rs <?= number_format((float)$o["total_price"], 2) ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["status"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["timeslot"] ?? "-") ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["created_at"]) ?></td>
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
                        <thead><tr class="border-b text-left"><th class="p-3">Order</th><th class="p-3">Student</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Completed At</th></tr></thead>
                        <tbody>
                        <?php while ($o = mysqli_fetch_assoc($orderHistory)): ?>
                            <tr class="border-b">
                                <td class="p-3">#<?= (int)$o["id"] ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["name"]) ?></td>
                                <td class="p-3">Rs <?= number_format((float)$o["total_price"], 2) ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["status"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($o["created_at"]) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($tab === "students"): ?>
                <h2 class="text-2xl font-bold text-blue-700">Students</h2>
                <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left"><th class="p-3">ID</th><th class="p-3">Student ID</th><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Department</th></tr></thead>
                        <tbody>
                        <?php while ($s = mysqli_fetch_assoc($studentsList)): ?>
                            <tr class="border-b">
                                <td class="p-3"><?= (int)$s["id"] ?></td>
                                <td class="p-3"><?= htmlspecialchars($s["student_id"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($s["name"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($s["email"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($s["department"]) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($tab === "staffs"): ?>
                <h2 class="text-2xl font-bold text-blue-700">Staffs (Create Staffs)</h2>
                <div class="bg-white rounded-xl shadow p-4 mt-4">
                    <form method="POST" class="grid md:grid-cols-4 gap-2">
                        <input type="hidden" name="action" value="add_staff">
                        <input name="staff_name" placeholder="Staff Name" class="border rounded p-2" required>
                        <input name="staff_email" type="email" placeholder="Staff Email" class="border rounded p-2" required>
                        <input name="staff_department" placeholder="Department" class="border rounded p-2" required>
                        <input name="staff_password" type="password" placeholder="Password" class="border rounded p-2" required>
                        <button class="bg-purple-600 text-white rounded p-2 md:col-span-4">Create Staff</button>
                    </form>
                </div>
                <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left"><th class="p-3">ID</th><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Department</th><th class="p-3">Created</th></tr></thead>
                        <tbody>
                        <?php while ($st = mysqli_fetch_assoc($staffList)): ?>
                            <tr class="border-b">
                                <td class="p-3"><?= (int)$st["id"] ?></td>
                                <td class="p-3"><?= htmlspecialchars($st["name"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($st["email"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($st["department"]) ?></td>
                                <td class="p-3"><?= htmlspecialchars($st["created_at"]) ?></td>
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
