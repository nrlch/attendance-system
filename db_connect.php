<?php
require_once 'config.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Connection successful"; 
} catch(PDOException $e) {
    file_put_contents('error_log.txt', $e->getMessage(), FILE_APPEND);
    die("Connection failed: " . $e->getMessage());
}
?>
