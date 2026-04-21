<?php
require_once "db.php";
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Canteen</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #eff6ff, #f0fdfa); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-3xl bg-white rounded-2xl shadow-lg p-8 text-center">
        <h1 class="text-3xl font-bold text-blue-700">University Canteen Management System</h1>
        <p class="text-gray-600 mt-3">Fast food ordering, queue tracking, and QR pickup.</p>
        <div class="mt-8 flex flex-col md:flex-row gap-3 justify-center">
            <a href="login.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">Login</a>
            <a href="register.php" class="bg-emerald-600 text-white px-6 py-3 rounded-lg hover:bg-emerald-700">Student Register</a>
        </div>
        <p class="text-xs text-gray-500 mt-6">Admin and Staff accounts are managed by the system/admin only.</p>
    </div>
</body>
</html>
