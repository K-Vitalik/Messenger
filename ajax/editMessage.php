<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    echo "ERROR";
    exit;
}

$id = isset($_POST["id"]) ? (int)$_POST["id"] : 0;
$message = isset($_POST["message"]) ? trim($_POST["message"]) : "";
$user = $_SESSION["user_id"];

if ($id <= 0 || $message === "") {
    echo "ERROR";
    exit;
}

$stmt = $conn->prepare("
    UPDATE messages
    SET message = ?, edited = 1
    WHERE id = ? AND sender_id = ?
");

$stmt->bind_param("sii", $message, $id, $user);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERROR";
}