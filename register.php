<?php
session_start();
include "includes/db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    if (empty($username) || empty($password) || empty($confirm)) {

        $error = "Заповніть усі поля.";

    } elseif ($password != $confirm) {

        $error = "Паролі не співпадають.";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE username=?");
        $check->bind_param("s", $username);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {

            $error = "Такий користувач вже існує.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users(username,password)
                VALUES(?,?)
            ");

            $stmt->bind_param("ss", $username, $hash);

            if ($stmt->execute()) {

                header("Location: login.php?registered=1");
                exit;

            } else {

                $error = "Помилка реєстрації.";

            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="uk">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Реєстрація</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{

height:100vh;
display:flex;
justify-content:center;
align-items:center;

background:linear-gradient(135deg,#0088cc,#4facfe);

font-family:'Segoe UI',sans-serif;

}

.card{

width:420px;

padding:35px;

border:none;

border-radius:25px;

box-shadow:0 15px 45px rgba(0,0,0,.25);

animation:show .5s;

}

.logo{

font-size:70px;

text-align:center;

margin-bottom:10px;

}

h2{

text-align:center;

margin-bottom:25px;

font-weight:bold;

}

.btn-primary{

background:#0088cc;

border:none;

border-radius:12px;

padding:12px;

}

.form-control{

border-radius:12px;

padding:12px;

}

@keyframes show{

from{

opacity:0;

transform:translateY(-30px);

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

<h2>Створити акаунт</h2>

<?php if($error!=""){ ?>

<div class="alert alert-danger">

<?= $error ?>

</div>

<?php } ?>

<form method="POST">

<div class="mb-3">

<input
type="text"
name="username"
class="form-control"
placeholder="Ім'я користувача"
required>

</div>

<div class="mb-3">

<input
type="password"
name="password"
class="form-control"
placeholder="Пароль"
required>

</div>

<div class="mb-4">

<input
type="password"
name="confirm"
class="form-control"
placeholder="Підтвердіть пароль"
required>

</div>

<button
class="btn btn-primary w-100">

Зареєструватися

</button>

</form>

<div class="text-center mt-4">

Вже є акаунт?

<a href="login.php">

Увійти

</a>

</div>

</div>

</body>
</html>