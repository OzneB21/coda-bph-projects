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

$playlists = [];
try {
    $playlists = $db->executeQuery(<<<SQL
        SELECT playlist.id, playlist.name, COUNT(song.id) AS song_count, SUM(song.duration) AS total_duration
        FROM playlist
        LEFT JOIN playlist_song ON playlist_song.playlist_id = playlist.id
        LEFT JOIN song ON song.id = playlist_song.song_id
        WHERE playlist.user_id = :user_id
        GROUP BY playlist.id, playlist.name
        SQL, ["user_id" => $userId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les playlists.");
}

$playlistList = "";
foreach ($playlists as $playlist) {
    $id = (int) $playlist["id"];
    $name = htmlspecialchars($playlist["name"]);
    $count = (int) $playlist["song_count"];
    $duration = formatLongDuration((int) $playlist["total_duration"]);
    $playlistList .= "<p><a href=\"playlist.php?id=$id\">$name</a>, $count titre(s), $duration</p>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Mes playlists</h1>
    $playlistList
    <form action="create_playlist.php" method="post">
        <input type="text" name="name" maxlength="255" placeholder="Nom de la playlist" required>
        <button>Créer</button>
    </form>
</div>
HTML;

echo (new HTMLPage("Lowify - Playlists"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();