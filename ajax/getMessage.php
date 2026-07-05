<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    exit;
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$user = $_SESSION["user_id"];

if ($id <= 0) {
    exit;
}

$stmt = $conn->prepare("
    SELECT *
    FROM messages
    WHERE id = ?
    AND (sender_id = ? OR receiver_id = ?)
");

$stmt->bind_param("iii", $id, $user, $user);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    exit;
}

$class = ($row["sender_id"] == $user) ? "my" : "friend";

$message = htmlspecialchars($row["message"], ENT_QUOTES, "UTF-8");
$time = date("H:i", strtotime($row["created_at"]));

$edited = !empty($row["edited"])
    ? "<span class='edited'>(ред.)</span>"
    : "";

echo "<div class='message $class' data-id='{$row["id"]}'>";

if ($row["sender_id"] == $user) {
    echo "
        <div class='message-actions'>

            <button
                class='action-btn'
                onclick='editMessage({$row["id"]})'
                title='Редагувати'>
                <i class='bi bi-pencil'></i>
            </button>

            <button
                class='action-btn'
                onclick='deleteMessage({$row["id"]})'
                title='Видалити'>
                <i class='bi bi-trash'></i>
            </button>

        </div>
    ";
}

echo "
    <div class='message-text'>$message</div>

    <div class='message-time'>
        $time $edited
    </div>

</div>";