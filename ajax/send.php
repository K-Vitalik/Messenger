<?php

session_start();
include "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    exit;
}

$sender = $_SESSION["user_id"];
$receiver = isset($_POST["receiver"]) ? (int)$_POST["receiver"] : 0;
$message = isset($_POST["message"]) ? trim($_POST["message"]) : "";

$replyTo = isset($_POST["reply_to"]) && $_POST["reply_to"] !== ""
    ? (int)$_POST["reply_to"]
    : null;

$imagePath = null;
$filePath = null;
$fileNameOriginal = null;

if ($receiver <= 0) {
    exit;
}

if (isset($_FILES["file"]) && $_FILES["file"]["error"] === 0) {

    $imageExts = ["jpg", "jpeg", "png", "gif", "webp"];

    $fileExts = [
        "pdf", "doc", "docx",
        "xls", "xlsx",
        "ppt", "pptx",
        "txt", "zip", "rar"
    ];

    $originalName = $_FILES["file"]["name"];
    $tmpName = $_FILES["file"]["tmp_name"];
    $fileSize = $_FILES["file"]["size"];

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, array_merge($imageExts, $fileExts))) {
        exit;
    }

    if ($fileSize > 10 * 1024 * 1024) {
        exit;
    }

    $uploadDir = "../uploads/messages/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (in_array($ext, $imageExts)) {

        $newName = uniqid("img_", true) . "." . $ext;
        $savePath = $uploadDir . $newName;

        if (move_uploaded_file($tmpName, $savePath)) {
            $imagePath = "uploads/messages/" . $newName;
        }

    } else {

        $safeOriginalName = preg_replace(
            "/[^a-zA-Z0-9а-яА-ЯіІїЇєЄґҐ\.\-\_\s]/u",
            "",
            $originalName
        );

        if ($safeOriginalName === "") {
            $safeOriginalName = "file." . $ext;
        }

        $newName = uniqid("file_", true) . "." . $ext;
        $savePath = $uploadDir . $newName;

        if (move_uploaded_file($tmpName, $savePath)) {
            $filePath = "uploads/messages/" . $newName;
            $fileNameOriginal = $safeOriginalName;
        }

    }
}

if (
    $message === "" &&
    $imagePath === null &&
    $filePath === null
) {
    exit;
}

if ($replyTo !== null && $replyTo > 0) {
    $check = $conn->prepare("
        SELECT id
        FROM messages
        WHERE id = ?
        AND (
            (sender_id = ? AND receiver_id = ?)
            OR
            (sender_id = ? AND receiver_id = ?)
        )
    ");

    $check->bind_param(
        "iiiii",
        $replyTo,
        $sender,
        $receiver,
        $receiver,
        $sender
    );

    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $replyTo = null;
    }
}

if ($replyTo !== null && $replyTo > 0) {
    $stmt = $conn->prepare("
        INSERT INTO messages(
            sender_id,
            receiver_id,
            message,
            image_path,
            file_path,
            file_name,
            reply_to
        )
        VALUES(?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iissssi",
        $sender,
        $receiver,
        $message,
        $imagePath,
        $filePath,
        $fileNameOriginal,
        $replyTo
    );
} else {
    $stmt = $conn->prepare("
        INSERT INTO messages(
            sender_id,
            receiver_id,
            message,
            image_path,
            file_path,
            file_name
        )
        VALUES(?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iissss",
        $sender,
        $receiver,
        $message,
        $imagePath,
        $filePath,
        $fileNameOriginal
    );
}

$stmt->execute();

echo "OK";