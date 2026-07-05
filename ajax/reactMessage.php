<?php

session_start();
include "../includes/db.php";

header("Content-Type: text/plain; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    echo "ERROR";
    exit;
}

$user = (int)$_SESSION["user_id"];
$id = isset($_POST["id"]) ? (int)$_POST["id"] : 0;
$reaction = isset($_POST["reaction"]) ? trim($_POST["reaction"]) : "";

$allowed = ["❤️", "😂", "👍", "😮", "😢", "🔥"];

if ($id <= 0 || !in_array($reaction, $allowed, true)) {
    echo "ERROR";
    exit;
}

$check = $conn->prepare("
    SELECT reaction
    FROM messages
    WHERE id = ?
    AND receiver_id = ?
");

$check->bind_param("ii", $id, $user);
$check->execute();

$result = $check->get_result();

if ($result->num_rows === 0) {
    echo "ERROR";
    exit;
}

$row = $result->fetch_assoc();

if ($row["reaction"] === $reaction) {
    $stmt = $conn->prepare("
        UPDATE messages
        SET reaction = NULL
        WHERE id = ?
        AND receiver_id = ?
    ");

    $stmt->bind_param("ii", $id, $user);
} else {
    $stmt = $conn->prepare("
        UPDATE messages
        SET reaction = ?
        WHERE id = ?
        AND receiver_id = ?
    ");

    $stmt->bind_param("sii", $reaction, $id, $user);
}

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERROR";
}