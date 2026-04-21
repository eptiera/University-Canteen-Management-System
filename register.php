<?php
require_once "db.php";

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentId = clean_input($_POST["student_id"] ?? "");
    $name = clean_input($_POST["name"] ?? "");
    $email = clean_input($_POST["email"] ?? "");
    $department = clean_input($_POST["department"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($studentId === "" || $name === "" || $email === "" || $department === "" || $password === "") {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $checkAdmin = mysqli_prepare($conn, "SELECT id FROM admins WHERE email = ?");
        mysqli_stmt_bind_param($checkAdmin, "s", $email);
        mysqli_stmt_execute($checkAdmin);
        mysqli_stmt_store_result($checkAdmin);

        $checkStaff = mysqli_prepare($conn, "SELECT id FROM staff WHERE email = ?");
        mysqli_stmt_bind_param($checkStaff, "s", $email);
        mysqli_stmt_execute($checkStaff);
        mysqli_stmt_store_result($checkStaff);

        $checkStudentEmail = mysqli_prepare($conn, "SELECT id FROM students WHERE email = ?");
        mysqli_stmt_bind_param($checkStudentEmail, "s", $email);
        mysqli_stmt_execute($checkStudentEmail);
        mysqli_stmt_store_result($checkStudentEmail);

        $check2 = mysqli_prepare($conn, "SELECT id FROM students WHERE student_id = ?");
        mysqli_stmt_bind_param($check2, "s", $studentId);
        mysqli_stmt_execute($check2);
        mysqli_stmt_store_result($check2);

        if (
            mysqli_stmt_num_rows($checkAdmin) > 0 ||
            mysqli_stmt_num_rows($checkStaff) > 0 ||
            mysqli_stmt_num_rows($checkStudentEmail) > 0 ||
            mysqli_stmt_num_rows($check2) > 0
        ) {
            $error = "Student ID or email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO students (student_id, name, email, department, password) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "sssss", $studentId, $name, $email, $department, $hash);
            if (mysqli_stmt_execute($insert)) {
                $message = "Student registration successful. Please login.";
            } else {
                $error = "Registration failed. Try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-white rounded-xl shadow p-6">
        <h1 class="text-2xl font-bold text-emerald-700">Student Registration</h1>
        <p class="text-sm text-gray-500 mt-1">Staff accounts are created by Admin only.</p>

        <?php if ($error !== ""): ?>
            <div class="mt-4 p-3 rounded bg-red-100 text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($message !== ""): ?>
            <div class="mt-4 p-3 rounded bg-green-100 text-green-700"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" class="mt-4 grid gap-3">
            <div>
                <label class="text-sm">Student ID</label>
                <input name="student_id" class="w-full border rounded p-2 mt-1" required>
            </div>
            <div>
                <label class="text-sm">Name</label>
                <input name="name" class="w-full border rounded p-2 mt-1" required>
            </div>
            <div>
                <label class="text-sm">Email</label>
                <input name="email" type="email" class="w-full border rounded p-2 mt-1" required>
            </div>
            <div>
                <label class="text-sm">Department</label>
                <input name="department" class="w-full border rounded p-2 mt-1" required>
            </div>
            <div>
                <label class="text-sm">Password</label>
                <input name="password" type="password" minlength="6" class="w-full border rounded p-2 mt-1" required>
            </div>
            <button class="bg-emerald-600 text-white py-2 rounded">Register</button>
        </form>

        <p class="text-sm mt-4">Already have account? <a href="login.php" class="text-blue-600 underline">Login here</a></p>
    </div>
</body>
</html>
