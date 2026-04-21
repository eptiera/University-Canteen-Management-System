<?php
require_once "db.php";
require_role("student");

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $foodId = (int)($_POST["food_id"] ?? 0);
    $rating = (int)($_POST["rating"] ?? 0);
    $comment = clean_input($_POST["comment"] ?? "");
    if ($foodId > 0 && $rating >= 1 && $rating <= 5) {
        $studentId = (int)$_SESSION["user_id"];
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (student_id, food_id, rating, comment) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiis", $studentId, $foodId, $rating, $comment);
        mysqli_stmt_execute($stmt);
        $msg = "Feedback submitted successfully.";
    } else {
        $msg = "Please provide valid feedback.";
    }
}

$foods = mysqli_query($conn, "SELECT id, name FROM food_items ORDER BY name");
$myFeedback = mysqli_query($conn, "SELECT f.*, fi.name AS food_name FROM feedback f JOIN food_items fi ON fi.id=f.food_id WHERE f.student_id=" . (int)$_SESSION["user_id"] . " ORDER BY f.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <div class="max-w-4xl mx-auto p-4">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-blue-700">Feedback & Ratings</h1>
            <a href="dashboard.php" class="bg-gray-700 text-white px-3 py-2 rounded">Dashboard</a>
        </div>

        <?php if ($msg !== ""): ?>
            <div class="mt-4 p-3 rounded bg-blue-100 text-blue-700"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow p-4 mt-4">
            <h2 class="font-semibold">Submit Feedback</h2>
            <form method="POST" class="grid gap-3 mt-3">
                <select name="food_id" class="border rounded p-2" required>
                    <option value="">Select food item</option>
                    <?php while ($food = mysqli_fetch_assoc($foods)): ?>
                        <option value="<?= (int)$food["id"] ?>"><?= htmlspecialchars($food["name"]) ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="rating" class="border rounded p-2" required>
                    <option value="">Rating</option>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Average</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Bad</option>
                </select>
                <textarea name="comment" class="border rounded p-2" rows="4" placeholder="Write your feedback"></textarea>
                <button class="bg-blue-600 text-white px-3 py-2 rounded">Submit</button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow p-4 mt-4">
            <h2 class="font-semibold">Your Feedback History</h2>
            <ul class="mt-3 space-y-2">
                <?php while ($f = mysqli_fetch_assoc($myFeedback)): ?>
                    <li class="border-b pb-2 text-sm">
                        <b><?= htmlspecialchars($f["food_name"]) ?></b> - <?= (int)$f["rating"] ?>/5 <br>
                        <?= htmlspecialchars($f["comment"]) ?>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>
</body>
</html>
