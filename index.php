<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="uk">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Messenger</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="app">

    <aside class="sidebar">

        <div class="sidebar-header">

            <h3>Messenger</h3>

            <div class="profile">
                <?= htmlspecialchars($_SESSION["username"]) ?>
            </div>

        </div>

        <div class="search-box">

            <i class="bi bi-search"></i>

            <input
                    type="text"
                    id="searchUser"
                    placeholder="Пошук користувача...">

        </div>

        <div id="usersList" class="users-list"></div>

    </aside>

    <main class="chat">

        <div class="chat-header">

            <div class="chat-info">

                <div id="chatName">
                    Оберіть користувача
                </div>

                <small id="status">
                    Offline
                </small>

            </div>

            <div class="chat-search">

                <input
                        type="text"
                        id="messageSearch"
                        placeholder="Пошук у чаті...">

                <button id="searchPrev" class="icon-btn" title="Попереднє">
                    <i class="bi bi-chevron-up"></i>
                </button>

                <button id="searchNext" class="icon-btn" title="Наступне">
                    <i class="bi bi-chevron-down"></i>
                </button>

            </div>

            <div class="chat-buttons">

                <button id="themeBtn" class="icon-btn" title="Тема">
                    <i class="bi bi-moon"></i>
                </button>

                <a href="logout.php" class="logout-btn" title="Вийти">
                    <i class="bi bi-box-arrow-right"></i>
                </a>

            </div>

        </div>

        <div id="messages" class="messages"></div>

        <div class="typing" id="typing"></div>

        <div class="send-box">

            <input
                    type="file"
                    id="fileInput"
                    accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar"
                    hidden>

            <button id="fileBtn" class="icon-btn" title="Прикріпити файл">
                <i class="bi bi-paperclip"></i>
            </button>

            <button id="emojiBtn" class="icon-btn" title="Емодзі">
                <i class="bi bi-emoji-smile"></i>
            </button>

            <input
                    id="message"
                    type="text"
                    placeholder="Напишіть повідомлення...">

            <button id="sendBtn" class="send-btn" title="Надіслати">
                <i class="bi bi-send-fill"></i>
            </button>

        </div>

    </main>

</div>

<script src="js/script.js"></script>

</body>

</html>