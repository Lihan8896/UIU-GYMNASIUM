<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "gym_schema";

// Create connection
$conn = new mysqli($host, $user, $pass);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist and select it
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// CHANGED: Look for 'users' instead of 'client' so it doesn't trigger a false re-import
$check = $conn->query("SHOW TABLES LIKE 'users'");
if ($check->num_rows == 0) {
    $sql_file = file_get_contents(__DIR__ . '/gym_schema.sql');
    if ($sql_file !== false) {
        $conn->multi_query($sql_file);
        while ($conn->next_result()) {;} // flush multi_queries
    }
}
?>