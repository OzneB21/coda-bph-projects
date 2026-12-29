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

$query = trim($_GET["query"] ?? "");
if ($query === "") {
    header("Location: index.php");
    exit;
}

$params = [
    "search" => $query,
    "like" => "%" . addcslashes($query, "%_\\") . "%"
];

$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
        WHERE MATCH(name) AGAINST(:search IN NATURAL LANGUAGE MODE)
            OR name LIKE :like
        SQL, $params);
} catch (PDOException $e) {
    handleError("La recherche des artistes a échoué.");
}

$albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT *
        FROM album
        WHERE MATCH(name) AGAINST(:search IN NATURAL LANGUAGE MODE)
            OR name LIKE :like
        SQL, $params);
} catch (PDOException $e) {
    handleError("La recherche des albums a échoué.");
}

$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, album.cover
        FROM song
        INNER JOIN album ON album.id = song.album_id
        WHERE MATCH(song.name) AGAINST(:search IN NATURAL LANGUAGE MODE)
            OR song.name LIKE :like
        SQL, $params);
} catch (PDOException $e) {
    handleError("La recherche des titres a échoué.");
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

$artistList = "";
foreach ($artists as $artist) {
    $artistList .= renderArtistCard($artist);
}

$albumList = "";
foreach ($albums as $album) {
    $albumList .= renderAlbumCard($album);
}

$songList = "";
foreach ($songs as $song) {
    $liked = in_array($song["id"], $likedIds);
    $songList .= renderSongCard($song, renderSongActions($song["id"], $liked));
}

if ($artistList === "") {
    $artistList = "<p>Aucun artiste trouvé.</p>";
}
if ($albumList === "") {
    $albumList = "<p>Aucun album trouvé.</p>";
}
if ($songList === "") {
    $songList = "<p>Aucun titre trouvé.</p>";
}

$safeQuery = htmlspecialchars($query);

$html = <<<HTML
<div class="container mt-2">
    <h1>Résultats pour « $safeQuery »</h1>
    <h2>Artistes</h2>
    $artistList
    <h2>Albums</h2>
    $albumList
    <h2>Titres</h2>
    $songList
</div>
HTML;

echo (new HTMLPage("Lowify - Recherche"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();