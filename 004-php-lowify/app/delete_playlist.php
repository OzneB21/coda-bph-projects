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

$playlistId = validateIntInput($_POST["playlist_id"] ?? null);

$playlists = [];
try {
    $playlists = $db->executeQuery(<<<SQL
        SELECT id, name
        FROM playlist
        WHERE id = :id AND user_id = :user_id
        SQL, ["id" => $playlistId, "user_id" => $userId]);
} catch (PDOException $e) {
    handleError("Impossible de lire la playlist.");
}
if (count($playlists) === 0) {
    handleError("Playlist non trouvée");
}

try {
    $db->executeUpdate(<<<SQL
        DELETE FROM playlist_song
        WHERE playlist_id = :id
        SQL, ["id" => $playlistId]);
} catch (PDOException $e) {
    handleError("Impossible de vider la playlist.");
}

try {
    $db->executeUpdate(<<<SQL
        DELETE FROM playlist
        WHERE id = :id
        SQL, ["id" => $playlistId]);
} catch (PDOException $e) {
    handleError("Impossible de supprimer la playlist.");
}

header("Location: playlists.php");
exit;