<?php

session_start();
include "../includes/db.php";

$myId = $_SESSION["user_id"];

$sql = "
SELECT
    u.id,
    u.username,
    u.last_activity,

    CASE
        WHEN pc.id IS NULL THEN 0
        ELSE 1
    END AS is_pinned,

    (
        SELECT message
        FROM messages
        WHERE
            (sender_id = u.id AND receiver_id = ?)
            OR
            (sender_id = ? AND receiver_id = u.id)
        ORDER BY id DESC
        LIMIT 1
    ) AS last_message,

    (
        SELECT created_at
        FROM messages
        WHERE
            (sender_id = u.id AND receiver_id = ?)
            OR
            (sender_id = ? AND receiver_id = u.id)
        ORDER BY id DESC
        LIMIT 1
    ) AS last_time

FROM users u

LEFT JOIN pinned_chats pc
    ON pc.user_id = ?
    AND pc.pinned_user_id = u.id

WHERE u.id <> ?

ORDER BY is_pinned DESC, last_time DESC, u.username ASC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "iiiiii",
    $myId,
    $myId,
    $myId,
    $myId,
    $myId,
    $myId
);

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {

    $avatar = strtoupper(mb_substr($row["username"], 0, 1));

    $seconds = time() - strtotime($row["last_activity"]);

    if ($seconds <= 60) {
        $statusDot = "<span class='online'></span>";
        $statusText = "Online";
    } elseif ($seconds < 3600) {
        $minutes = floor($seconds / 60);
        $statusDot = "<span class='offline'></span>";
        $statusText = "Був(-ла) {$minutes} хв тому";
    } elseif (date("Y-m-d", strtotime($row["last_activity"])) == date("Y-m-d")) {
        $statusDot = "<span class='offline'></span>";
        $statusText = "Був(-ла) сьогодні о " . date("H:i", strtotime($row["last_activity"]));
    } else {
        $statusDot = "<span class='offline'></span>";
        $statusText = "Був(-ла) " . date("d.m H:i", strtotime($row["last_activity"]));
    }

    $pinClass = $row["is_pinned"] ? "pinned" : "";
    $pinIcon = $row["is_pinned"] ? "bi-pin-fill" : "bi-pin";

    echo "

    <div class='user $pinClass' data-id='{$row["id"]}'>

        <div class='avatar'>$avatar</div>

        <div class='user-info'>

            <div class='user-top'>

                <span class='username'>
                    {$row["username"]}
                </span>

                <div class='user-actions'>

                    <button
                        class='pin-btn'
                        onclick='togglePin(event, {$row["id"]})'
                        title='Закріпити чат'>

                        <i class='bi $pinIcon'></i>

                    </button>

                </div>

            </div>

            <div class='last-message'>
                $statusDot
                $statusText
            </div>

        </div>

    </div>

    ";
}