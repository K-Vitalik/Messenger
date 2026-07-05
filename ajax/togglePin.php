<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    echo "ERROR";
    exit;
}

$userId = $_SESSION["user_id"];
$pinnedUserId = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;

if ($pinnedUserId <= 0) {
    echo "ERROR";
    exit;
}

$check = $conn->prepare("
    SELECT id
    FROM pinned_chats
    WHERE user_id = ?
    AND pinned_user_id = ?
");

$check->bind_param("ii", $userId, $pinnedUserId);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {

    $delete = $conn->prepare("
        DELETE FROM pinned_chats
        WHERE user_id = ?
        AND pinned_user_id = ?
    ");

    $delete->bind_param("ii", $userId, $pinnedUserId);

    if ($delete->execute()) {
        echo "UNPINNED";
    } else {
        echo "ERROR";
    }

} else {

    $insert = $conn->prepare("
        INSERT INTO pinned_chats (user_id, pinned_user_id)
        VALUES (?, ?)
    ");

    $insert->bind_param("ii", $userId, $pinnedUserId);

    if ($insert->execute()) {
        echo "PINNED";
    } else {
        echo "ERROR";
    }

}