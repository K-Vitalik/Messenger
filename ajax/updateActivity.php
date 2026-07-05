<?php

session_start();

include "../includes/db.php";

$id = $_SESSION["user_id"];

$stmt = $conn->prepare("
UPDATE users
SET last_activity = NOW()
WHERE id=?
");

$stmt->bind_param("i",$id);

$stmt->execute();