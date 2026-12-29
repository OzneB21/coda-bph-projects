<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/components.inc.php";

$db = null;
try {
    $db = new DatabaseManager(
        "mysql:host=mysql;dbname=lowify;charset=utf8mb4",
        "lowify",
        "lowifypassword"
    );
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données.");
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
$users = [];
try {
    $users = $db->executeQuery(<<<SQL
        SELECT *
        FROM user
        WHERE email = :email
        SQL, ["email" => $email]);
} catch (PDOException $e) {
    handleError("La connexion au compte a échoué.");
}

    if (count($users) === 1 && password_verify($password, $users[0]["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $users[0]["id"];
        $_SESSION["user_email"] = $users[0]["email"];
        header("Location: index.php");
        exit;
    }
    $message = "<p>E-mail ou mot de passe incorrect</p>";
}

$safeEmail = htmlspecialchars($email);

$html = <<<HTML
<div class="container mt-2">
    <h1>Connexion</h1>
    $message
    <form action="login.php" method="post">
        <label>E-mail <input type="email" name="email" value="$safeEmail" required></label>
        <label>Mot de passe <input type="password" name="password" required></label>
        <button>Se connecter</button>
    </form>
</div>
HTML;

echo (new HTMLPage("Lowify - Connexion"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();