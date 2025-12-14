<?php
$host = "localhost";
$user = "u141787613_arstore";
$pass = "AbdulRehman@2917";
$db   = "u141787613_arstore";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h2 style='color:green;'>✅ Database connection successful!</h2>";
} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ Database connection failed:</h2> " . $e->getMessage();
}
?>
