<?php
require_once "db.php";
require_role("student");

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["food_id"])) {
    $foodId = (int)$_POST["food_id"];
    $qty = max(1, (int)($_POST["quantity"] ?? 1));

    $foodResult = mysqli_query($conn, "SELECT id, name, price, stock, is_available FROM food_items WHERE id = $foodId LIMIT 1");
    $food = mysqli_fetch_assoc($foodResult);
    if ($food && (int)$food["is_available"] === 1 && (int)$food["stock"] >= $qty) {
        if (!isset($_SESSION["cart"][$foodId])) {
            $_SESSION["cart"][$foodId] = 0;
        }
        $_SESSION["cart"][$foodId] += $qty;
        $msg = "Item added to cart.";
    } else {
        $msg = "Item unavailable or insufficient stock.";
    }
}

$foods = mysqli_query($conn, "SELECT * FROM food_items ORDER BY category, name");
$reco = mysqli_query($conn, "SELECT oi.food_id, COUNT(*) as total, f.name FROM order_items oi JOIN food_items f ON f.id=oi.food_id GROUP BY oi.food_id ORDER BY total DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <nav class="bg-white shadow-sm p-4">
        <div class="max-w-7xl mx-auto flex justify-between">
            <h1 class="font-bold text-xl text-blue-700">Canteen Menu</h1>
            <div class="space-x-2">
                <a href="dashboard.php" class="bg-gray-700 text-white px-3 py-2 rounded">Dashboard</a>
                <a href="cart.php" class="bg-blue-600 text-white px-3 py-2 rounded">Cart</a>
                <a href="logout.php" class="bg-red-600 text-white px-3 py-2 rounded">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto p-4">
        <?php if ($msg !== ""): ?>
            <div class="mb-4 p-3 bg-blue-100 text-blue-700 rounded"><?= $msg ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow p-4 mb-5">
            <h3 class="font-semibold text-lg mb-2">Popular Recommendations</h3>
            <div class="flex flex-wrap gap-2">
                <?php while ($r = mysqli_fetch_assoc($reco)): ?>
                    <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-700 text-sm"><?= htmlspecialchars($r["name"]) ?> (<?= (int)$r["total"] ?> orders)</span>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php while ($food = mysqli_fetch_assoc($foods)): ?>
                <div class="bg-white rounded-xl shadow p-3">
                    <img src="<?= htmlspecialchars($food["image"] ?: "https://via.placeholder.com/300x180") ?>" alt="food" class="w-full h-40 object-cover rounded-lg">
                    <h3 class="font-semibold mt-3"><?= htmlspecialchars($food["name"]) ?></h3>
                    <p class="text-sm text-gray-500"><?= htmlspecialchars($food["category"]) ?></p>
                    <p class="font-bold text-blue-700 mt-1">Rs <?= number_format((float)$food["price"], 2) ?></p>
                    <p class="text-sm mt-1">Stock: <?= (int)$food["stock"] ?></p>
                    <p class="text-xs mt-1 <?= (int)$food["is_available"] ? "text-green-600" : "text-red-600" ?>">
                        <?= (int)$food["is_available"] ? "Available" : "Not Available" ?>
                    </p>

                    <form method="POST" class="mt-3 flex gap-2">
                        <input type="hidden" name="food_id" value="<?= (int)$food["id"] ?>">
                        <input type="number" name="quantity" value="1" min="1" class="w-16 border rounded p-1">
                        <button class="flex-1 bg-blue-600 text-white rounded px-2 py-1 text-sm" <?= ((int)$food["is_available"] === 0 || (int)$food["stock"] <= 0) ? "disabled" : "" ?>>
                            Add
                        </button>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
