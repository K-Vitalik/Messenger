<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    exit;
}

$userId = $_SESSION["user_id"];
$typing = isset($_POST["typing"]) ? (int)$_POST["typing"] : 0;

$stmt = $conn->prepare("UPDATE users SET typing=? WHERE id=?");
$stmt->bind_param("ii", $typing, $userId);
$stmt->execute();