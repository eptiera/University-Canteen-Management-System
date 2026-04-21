<?php
require_once "db.php";

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = clean_input($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Email and password are required.";
    } else {
        $isValid = false;
        $loginData = null;

        $adminStmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM admins WHERE email = ?");
        mysqli_stmt_bind_param($adminStmt, "s", $email);
        mysqli_stmt_execute($adminStmt);
        $adminResult = mysqli_stmt_get_result($adminStmt);
        $admin = mysqli_fetch_assoc($adminResult);
        if ($admin && password_matches($password, $admin["password"])) {
            $isValid = true;
            $loginData = ["id" => (int)$admin["id"], "name" => $admin["name"], "email" => $admin["email"], "role" => "admin"];
        }

        if (!$isValid) {
            $staffStmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM staff WHERE email = ?");
            mysqli_stmt_bind_param($staffStmt, "s", $email);
            mysqli_stmt_execute($staffStmt);
            $staffResult = mysqli_stmt_get_result($staffStmt);
            $staff = mysqli_fetch_assoc($staffResult);
            if ($staff && password_matches($password, $staff["password"])) {
                $isValid = true;
                $loginData = ["id" => (int)$staff["id"], "name" => $staff["name"], "email" => $staff["email"], "role" => "staff"];
            }
        }

        if (!$isValid) {
            $studentStmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM students WHERE email = ?");
            mysqli_stmt_bind_param($studentStmt, "s", $email);
            mysqli_stmt_execute($studentStmt);
            $studentResult = mysqli_stmt_get_result($studentStmt);
            $student = mysqli_fetch_assoc($studentResult);
            if ($student && password_matches($password, $student["password"])) {
                $isValid = true;
                $loginData = ["id" => (int)$student["id"], "name" => $student["name"], "email" => $student["email"], "role" => "student"];
            }
        }

        if ($isValid && $loginData !== null) {
            $_SESSION["user_id"] = $loginData["id"];
            $_SESSION["name"] = $loginData["name"];
            $_SESSION["email"] = $loginData["email"];
            $_SESSION["role"] = $loginData["role"];
            if (!isset($_SESSION["cart"])) {
                $_SESSION["cart"] = [];
            }
            header("Location: dashboard.php");
            exit;
        }
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-xl shadow p-6">
        <h1 class="text-2xl font-bold text-blue-700">Login</h1>
        <p class="text-sm text-gray-500 mt-1">Admin, Staff, Student</p>

        <?php if ($error !== ""): ?>
            <div class="mt-4 p-3 rounded bg-red-100 text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="mt-4 space-y-3">
            <div>
                <label class="text-sm">Email</label>
                <input type="email" name="email" class="w-full border rounded p-2 mt-1" required>
            </div>
            <div>
                <label class="text-sm">Password</label>
                <input type="password" name="password" class="w-full border rounded p-2 mt-1" required>
            </div>
            <button class="w-full bg-blue-600 text-white py-2 rounded">Login</button>
        </form>

        <p class="text-sm mt-4">Student? <a href="register.php" class="text-blue-600 underline">Register here</a></p>
        <p class="text-sm mt-1"><a href="index.php" class="text-gray-600 underline">Back to Home</a></p>
        <p class="text-xs text-gray-500 mt-4">All roles login using password stored in their own table.</p>
    </div>
</body>
</html>
