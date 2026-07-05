<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "messenger";

$conn = new mysqli($host, $user, $password, $database);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Помилка підключення: " . $conn->connect_error);
}



?>