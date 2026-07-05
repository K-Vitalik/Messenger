<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    exit;
}

$receiver = (int)$_GET["receiver"];

$stmt = $conn->prepare("SELECT typing, username FROM users WHERE id=?");
$stmt->bind_param("i", $receiver);
$stmt->execute();

$result = $stmt->get_result()->fetch_assoc();

if ($result && $result["typing"] == 1) {
    echo $result["username"] . " друкує...";
}