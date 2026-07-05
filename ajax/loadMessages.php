<?php

session_start();
include "../includes/db.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([]);
    exit;
}

$me = $_SESSION["user_id"];
$friend = isset($_GET["receiver"]) ? (int)$_GET["receiver"] : 0;

if ($friend <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT
        m.*,
        r.message AS reply_message,
        r.sender_id AS reply_sender_id,
        u.username AS reply_username
    FROM messages m
    LEFT JOIN messages r
        ON r.id = m.reply_to
    LEFT JOIN users u
        ON u.id = r.sender_id
    WHERE
    (
        (m.sender_id = ? AND m.receiver_id = ?)
        OR
        (m.sender_id = ? AND m.receiver_id = ?)
    )
    ORDER BY m.id ASC
");

$stmt->bind_param(
    "iiii",
    $me,
    $friend,
    $friend,
    $me
);

$stmt->execute();

$result = $stmt->get_result();

$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = [
        "id" => (int)$row["id"],
        "sender_id" => (int)$row["sender_id"],
        "receiver_id" => (int)$row["receiver_id"],
        "message" => $row["message"],
        "image_path" => $row["image_path"] ?? null,
        "file_path" => $row["file_path"] ?? null,
        "file_name" => $row["file_name"] ?? null,
        "time" => date("H:i", strtotime($row["created_at"])),
        "edited" => !empty($row["edited"]),
        "mine" => ((int)$row["sender_id"] === (int)$me),
        "reply_to" => !empty($row["reply_to"]) ? (int)$row["reply_to"] : null,
        "reply_message" => $row["reply_message"] ?? null,
        "reply_mine" => isset($row["reply_sender_id"])
            ? ((int)$row["reply_sender_id"] === (int)$me)
            : false,
        "reply_username" => $row["reply_username"] ?? null,
        "reaction" => $row["reaction"] ?? null
    ];
}

echo json_encode($messages, JSON_UNESCAPED_UNICODE);