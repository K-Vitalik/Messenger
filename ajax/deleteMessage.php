<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    echo "ERROR";
    exit;
}

$id = isset($_POST["id"]) ? (int)$_POST["id"] : 0;
$user = $_SESSION["user_id"];

if ($id <= 0) {
    echo "ERROR";
    exit;
}

$stmt = $conn->prepare("
    DELETE FROM messages
    WHERE id = ?
    AND sender_id = ?
");

$stmt->bind_param("ii", $id, $user);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERROR";
}