<?php
require_once "db.php";
require_role("student");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php");
    exit;
}

if (!isset($_SESSION["cart"]) || empty($_SESSION["cart"])) {
    header("Location: cart.php");
    exit;
}

$timeslot = clean_input($_POST["timeslot"] ?? "");
$paymentMethod = clean_input($_POST["payment_method"] ?? "UPI");
if ($timeslot === "") {
    header("Location: cart.php");
    exit;
}

$studentId = (int)$_SESSION["user_id"];
$cart = $_SESSION["cart"];
$ids = implode(",", array_map("intval", array_keys($cart)));
$foods = mysqli_query($conn, "SELECT id, price, stock FROM food_items WHERE id IN ($ids)");

$validRows = [];
$total = 0;
while ($food = mysqli_fetch_assoc($foods)) {
    $id = (int)$food["id"];
    $qty = (int)$cart[$id];
    if ((int)$food["stock"] < $qty) {
        die("Stock not enough for one or more items. Please update cart.");
    }
    $price = (float)$food["price"];
    $total += $qty * $price;
    $validRows[] = ["food_id" => $id, "qty" => $qty, "price" => $price];
}

$activeResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status != 'Completed'");
$activeOrders = (int)(mysqli_fetch_assoc($activeResult)["total"] ?? 0);
$estimatedTime = $activeOrders * 5;
$qrCode = "QR-ORD-" . time() . "-" . strtoupper(substr(md5(uniqid((string)$studentId, true)), 0, 6));

mysqli_begin_transaction($conn);
try {
    $orderStmt = mysqli_prepare($conn, "INSERT INTO orders (student_id, total_price, status, qr_code, estimated_time, timeslot) VALUES (?, ?, 'Pending', ?, ?, ?)");
    mysqli_stmt_bind_param($orderStmt, "idsis", $studentId, $total, $qrCode, $estimatedTime, $timeslot);
    mysqli_stmt_execute($orderStmt);
    $orderId = mysqli_insert_id($conn);

    foreach ($validRows as $r) {
        $oi = mysqli_prepare($conn, "INSERT INTO order_items (order_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($oi, "iiid", $orderId, $r["food_id"], $r["qty"], $r["price"]);
        mysqli_stmt_execute($oi);

        $upStock = mysqli_prepare($conn, "UPDATE food_items SET stock = stock - ? WHERE id = ?");
        mysqli_stmt_bind_param($upStock, "ii", $r["qty"], $r["food_id"]);
        mysqli_stmt_execute($upStock);

        $upInv = mysqli_prepare($conn, "UPDATE inventory SET quantity = quantity - ? WHERE food_id = ?");
        mysqli_stmt_bind_param($upInv, "ii", $r["qty"], $r["food_id"]);
        mysqli_stmt_execute($upInv);
    }

    $pay = mysqli_prepare($conn, "INSERT INTO payments (order_id, amount, payment_method, status) VALUES (?, ?, ?, 'Paid')");
    mysqli_stmt_bind_param($pay, "ids", $orderId, $total, $paymentMethod);
    mysqli_stmt_execute($pay);

    mysqli_commit($conn);
    $_SESSION["cart"] = [];
    header("Location: orders.php?placed=1");
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Order failed: " . $e->getMessage());
}
?>
