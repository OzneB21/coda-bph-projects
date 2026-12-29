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
$confirmation = $_POST["confirmation"] ?? "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Adresse e-mail invalide";
    }
    if ($password !== $confirmation) {
        $errors[] = "Les mots de passe sont différents";
    }
    $errors = array_merge($errors, validatePassword($password));

$users = [];
try {
    $users = $db->executeQuery(<<<SQL
        SELECT id
        FROM user
        WHERE email = :email
        SQL, ["email" => $email]);
} catch (PDOException $e) {
    handleError("Impossible de vérifier l'e-mail.");
}

    if (count($users) > 0) {
        $errors[] = "Un compte est déjà existant";
    }

    if (count($errors) === 0) {
try {
    $db->executeUpdate(<<<SQL
        INSERT INTO user (email, password)
        VALUES (:email, :password)
        SQL, ["email" => $email, "password" => password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    handleError("La création du compte a échoué.");
}

        header("Location: login.php");
        exit;
    }
}

$errorList = "";
foreach ($errors as $error) {
    $errorList .= "<p>" . htmlspecialchars($error) . "</p>";
}
$safeEmail = htmlspecialchars($email);

$html = <<<HTML
<div class="container mt-2">
    <h1>Inscription</h1>
    $errorList
    <form action="register.php" method="post">
        <label>E-mail <input type="email" name="email" value="$safeEmail" required></label>
        <label>Mot de passe <input type="password" name="password" required></label>
        <label>Confirmation <input type="password" name="confirmation" required></label>
        <button>Créer mon compte</button>
    </form>
</div>
HTML;

echo (new HTMLPage("Lowify - Inscription"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();