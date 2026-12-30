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

$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, song.album_id, album.cover
        FROM song_like
        INNER JOIN song ON song.id = song_like.song_id
        INNER JOIN album ON album.id = song.album_id
        WHERE song_like.user_id = :user_id
        ORDER BY song_like.liked_at DESC
        SQL, ["user_id" => $userId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les titres likés.");
}

$songList = "";
foreach ($songs as $song) {
    $songList .= renderSongCard($song, renderSongActions($song["id"], true));
}
if ($songList === "") {
    $songList = "<p>Aucun titre liké.</p>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Titres likés</h1>
    $songList
</div>
HTML;

echo (new HTMLPage("Lowify - Titres likés"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();