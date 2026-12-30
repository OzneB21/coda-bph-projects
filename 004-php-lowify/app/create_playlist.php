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

$userId = requireLogin();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$name = trim($_POST["name"] ?? "");
if ($name === "" || iconv_strlen($name, "UTF-8") > 255) {
    handleError("Nom de playlist invalide");
}

try {
    $db->executeUpdate(<<<SQL
        INSERT INTO playlist (user_id, name)
        VALUES (:user_id, :name)
        SQL, ["user_id" => $userId, "name" => $name]);
} catch (PDOException $e) {
    handleError("Impossible de créer la playlist.");
}

header("Location: playlists.php");
exit;