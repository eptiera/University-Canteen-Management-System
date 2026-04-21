<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$dbName = "canteen_db";

$conn = mysqli_connect($host, $user, $pass, $dbName);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

date_default_timezone_set("Asia/Kolkata");

function clean_input($value)
{
    return htmlspecialchars(trim($value), ENT_QUOTES, "UTF-8");
}

function password_matches($plainPassword, $storedPassword)
{
    if ($storedPassword === null || $storedPassword === "") {
        return false;
    }

    $info = password_get_info($storedPassword);
    if (!empty($info["algo"])) {
        return password_verify($plainPassword, $storedPassword);
    }

    return hash_equals((string)$storedPassword, (string)$plainPassword);
}

function is_logged_in()
{
    return isset($_SESSION["user_id"]);
}

function require_login()
{
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function require_role($roles)
{
    require_login();
    $roles = (array)$roles;
    if (!in_array($_SESSION["role"], $roles, true)) {
        header("Location: dashboard.php");
        exit;
    }
}

function crowd_level($activeOrders)
{
    if ($activeOrders < 5) {
        return ["label" => "Low", "class" => "bg-green-100 text-green-700"];
    }
    if ($activeOrders <= 15) {
        return ["label" => "Medium", "class" => "bg-yellow-100 text-yellow-700"];
    }
    return ["label" => "High", "class" => "bg-red-100 text-red-700"];
}
?>
