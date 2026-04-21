<?php
require_once "db.php";
require_role("student");

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["remove_id"])) {
        $removeId = (int)$_POST["remove_id"];
        unset($_SESSION["cart"][$removeId]);
    }
    if (isset($_POST["update_id"])) {
        $updateId = (int)$_POST["update_id"];
        $newQty = max(1, (int)$_POST["new_qty"]);
        $_SESSION["cart"][$updateId] = $newQty;
    }
}

$items = [];
$total = 0;
if (!empty($_SESSION["cart"])) {
    $ids = implode(",", array_map("intval", array_keys($_SESSION["cart"])));
    $q = mysqli_query($conn, "SELECT * FROM food_items WHERE id IN ($ids)");
    while ($row = mysqli_fetch_assoc($q)) {
        $qty = (int)$_SESSION["cart"][$row["id"]];
        $sub = $qty * (float)$row["price"];
        $total += $sub;
        $items[] = ["data" => $row, "qty" => $qty, "subtotal" => $sub];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <div class="max-w-5xl mx-auto p-4">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-blue-700">Your Cart</h1>
            <a href="menu.php" class="bg-gray-700 text-white px-3 py-2 rounded">Back to Menu</a>
        </div>

        <?php if (empty($items)): ?>
            <div class="bg-white p-6 rounded-xl shadow mt-4">
                Cart is empty. <a class="text-blue-600 underline" href="menu.php">Add items</a>.
            </div>
        <?php else: ?>
            <div class="bg-white rounded-xl shadow mt-4 overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="p-3">Item</th>
                            <th class="p-3">Price</th>
                            <th class="p-3">Qty</th>
                            <th class="p-3">Subtotal</th>
                            <th class="p-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr class="border-b">
                                <td class="p-3"><?= htmlspecialchars($item["data"]["name"]) ?></td>
                                <td class="p-3">Rs <?= number_format((float)$item["data"]["price"], 2) ?></td>
                                <td class="p-3">
                                    <form method="POST" class="flex gap-2">
                                        <input type="hidden" name="update_id" value="<?= (int)$item["data"]["id"] ?>">
                                        <input type="number" name="new_qty" min="1" value="<?= $item["qty"] ?>" class="w-20 border rounded p-1">
                                        <button class="bg-blue-600 text-white px-2 rounded">Update</button>
                                    </form>
                                </td>
                                <td class="p-3">Rs <?= number_format((float)$item["subtotal"], 2) ?></td>
                                <td class="p-3">
                                    <form method="POST">
                                        <input type="hidden" name="remove_id" value="<?= (int)$item["data"]["id"] ?>">
                                        <button class="bg-red-600 text-white px-2 py-1 rounded">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 bg-white rounded-xl shadow p-4 flex flex-col md:flex-row md:justify-between md:items-center gap-3">
                <p class="text-lg font-bold">Total: Rs <?= number_format($total, 2) ?></p>
                <form action="place_order.php" method="POST" class="flex gap-2 items-end">
                    <div>
                        <label class="text-sm block">Pre-order Time Slot</label>
                        <input type="time" name="timeslot" class="border rounded p-2" required>
                    </div>
                    <div>
                        <label class="text-sm block">Payment Method</label>
                        <select name="payment_method" class="border rounded p-2">
                            <option>UPI</option>
                            <option>Card</option>
                            <option>Cash</option>
                        </select>
                    </div>
                    <button class="bg-emerald-600 text-white px-4 py-2 rounded">Place Order</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
