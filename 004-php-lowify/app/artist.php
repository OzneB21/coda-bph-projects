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

$artistId = validateIntInput($_GET["id"] ?? null);
if ($artistId === null) {
    handleError("ID d'artiste invalide.");
}

$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
        WHERE id = :id
        SQL, ["id" => $artistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire l'artiste.");
}

if (count($artists) === 0) {
    handleError("Artiste non trouvé");
}
$artist = $artists[0];

$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, song.album_id, album.cover
        FROM song
        INNER JOIN album ON album.id = song.album_id
        WHERE song.artist_id = :id
        ORDER BY song.note DESC
        LIMIT 5
        SQL, ["id" => $artistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les titres de l'artiste.");
}

$albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT id, name, cover, release_date
        FROM album
        WHERE artist_id = :id
        ORDER BY release_date DESC
        SQL, ["id" => $artistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les albums de l'artiste.");
}

$likedIds = [];
if (array_key_exists("user_id", $_SESSION)) {
    try {
        $rows = $db->executeQuery(<<<SQL
            SELECT song_id
            FROM song_like
            WHERE user_id = :user_id
            SQL, ["user_id" => $_SESSION["user_id"]]);
        $likedIds = array_column($rows, "song_id");
    } catch (PDOException $e) {
        handleError("Impossible de lire les likes.");
    }
}

$songList = "";
foreach ($songs as $song) {
    $liked = in_array($song["id"], $likedIds);
    $songList .= renderSongCard($song, renderSongActions($song["id"], $liked));
}

$albumList = "";
foreach ($albums as $album) {
    $albumList .= renderAlbumCard($album);
}

$name = htmlspecialchars($artist["name"]);
$cover = htmlspecialchars($artist["cover"]);
$biography = htmlspecialchars($artist["biography"]);
$listenerCount = formatListeners($artist["monthly_listeners"]);

$html = <<<HTML
<div class="container mt-2">
    <a href="artists.php">Retour aux artistes</a>
    <h1>$name</h1>
    <img src="$cover" alt="$name">
    <p>$biography</p>
    <p>Nombre d'auditeurs mensuels : $listenerCount</p>
    <h2>Top titres</h2>
    $songList
    <h2>Albums</h2>
    $albumList
</div>
HTML;

echo (new HTMLPage("Lowify - Artiste"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();