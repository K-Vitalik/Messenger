<?php
session_start();
include "includes/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];

            header("Location: index.php");
            exit;

        } else {

            $error = "Неправильний пароль.";

        }

    } else {

        $error = "Користувача не знайдено.";

    }

}
?>

<!DOCTYPE html>
<html lang="uk">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Вхід</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{

height:100vh;

display:flex;

justify-content:center;

align-items:center;

background:linear-gradient(135deg,#0088cc,#4facfe);

font-family:Segoe UI;

}

.card{

width:420px;

padding:35px;

border:none;

border-radius:25px;

box-shadow:0 15px 40px rgba(0,0,0,.25);

animation:show .5s;

}

.logo{

font-size:70px;

text-align:center;

}

h2{

text-align:center;

margin:15px 0 25px;

font-weight:bold;

}

.form-control{

padding:12px;

border-radius:12px;

}

.btn-primary{

padding:12px;

border-radius:12px;

background:#0088cc;

border:none;

}

@keyframes show{

from{

opacity:0;

transform:translateY(-20px);

}

to{

opacity:1;

transform:translateY(0);

}

}

</style>

</head>

<body>

<div class="card">

<div class="logo">💬</div>

<h2>Messenger</h2>

<?php

if(isset($_GET["registered"])){

echo '<div class="alert alert-success">Реєстрація успішна. Тепер увійдіть.</div>';

}

if($error!=""){

echo '<div class="alert alert-danger">'.$error.'</div>';

}

?>

<form method="POST">

<div class="mb-3">

<input
type="text"
name="username"
class="form-control"
placeholder="Ім'я користувача"
required>

</div>

<div class="mb-4">

<input
type="password"
name="password"
class="form-control"
placeholder="Пароль"
required>

</div>

<button
class="btn btn-primary w-100">

Увійти

</button>

</form>

<div class="text-center mt-4">

Немає акаунта?

<a href="register.php">

Зареєструватися

</a>

</div>

</div>

</body>

</html>