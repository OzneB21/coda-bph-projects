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

$songId = validateIntInput($_POST["song_id"] ?? null);

$found = [];
try {
    $found = $db->executeQuery(<<<SQL
        SELECT id, name
        FROM song
        WHERE id = :id
        SQL, ["id" => $songId]);
} catch (PDOException $e) {
    handleError("Impossible de lire la chanson.");
}
if (count($found) === 0) {
    handleError("Chanson non trouvée");
}

$params = ["user_id" => $userId, "song_id" => $songId];

$likes = [];
try {
    $likes = $db->executeQuery(<<<SQL
        SELECT song_id
        FROM song_like
        WHERE user_id = :user_id AND song_id = :song_id
        SQL, ["user_id" => $userId, "song_id" => $songId]);
} catch (PDOException $e) {
    handleError("Impossible de lire le like.");
}

if (count($likes) > 0) {
    $sql = <<<SQL
        DELETE FROM song_like
        WHERE user_id = :user_id AND song_id = :song_id
        SQL;
} else {
    $sql = <<<SQL
        INSERT INTO song_like (user_id, song_id)
        VALUES (:user_id, :song_id)
        SQL;
}

try {
    $db->executeUpdate($sql, $params);
} catch (PDOException $e) {
    handleError("Impossible de modifier le like.");
}

$referer = $_SERVER["HTTP_REFERER"] ?? "index.php";
$page = basename(parse_url($referer, PHP_URL_PATH) ?? "");
$query = parse_url($referer, PHP_URL_QUERY);
if (!str_ends_with($page, ".php")) {
    $page = "index.php";
} elseif ($query) {
    $page .= "?" . $query;
}
header("Location: " . $page);
exit;