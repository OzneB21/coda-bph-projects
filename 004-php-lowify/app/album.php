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

$albumId = validateIntInput($_GET["id"] ?? null);
if ($albumId === null) {
    handleError("ID d'album invalide.");
}

$albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT *
        FROM album
        WHERE id = :id
        SQL, ["id" => $albumId]);
} catch (PDOException $e) {
    handleError("Impossible de lire l'album.");
}

if (count($albums) === 0) {
    handleError("Album non trouvé");
}
$album = $albums[0];

$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT id, name
        FROM artist
        WHERE id = :id
        SQL, ["id" => $album["artist_id"]]);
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
        SELECT song.id, song.name, song.duration, song.note, album.cover
        FROM song
        INNER JOIN album ON album.id = song.album_id
        WHERE song.album_id = :id
        ORDER BY song.id
        SQL, ["id" => $albumId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les titres de l'album.");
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

$name = htmlspecialchars($album["name"]);
$cover = htmlspecialchars($album["cover"]);
$date = date("d/m/Y", strtotime($album["release_date"]));
$artistId = (int) $artist["id"];
$artistName = htmlspecialchars($artist["name"]);

$html = <<<HTML
<div class="container mt-2">
    <h1>$name</h1>
    <p><a href="artist.php?id=$artistId">$artistName</a></p>
    <img src="$cover" alt="$name">
    <p>Date de sortie : $date</p>
    <h2>Titres</h2>
    $songList
</div>
HTML;

echo (new HTMLPage("Lowify - Album"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();