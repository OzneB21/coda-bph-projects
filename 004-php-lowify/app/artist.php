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

// artist ID
$artistId = validateIntInput($_GET["id"]?? null);

if (true === is_null($artistId)) {
    handleError("ID d'artiste invalide ou mal formatté passé en paramètre.");
}

// récupération de l'artiste
$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
        WHERE id = :id
        SQL, ['id' => $artistId]);
} catch (PDOException $e) {
    handleError($e->getMessage("Impossible de lire l'artiste"));
}

if (1 !== count($artists)) {
    handleError('Artiste non trouvé');
}
$artist = $artists[0];

// récupération des 5 titres les mieux notés, avec la cover de leur album
$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, album.cover
        FROM song
        INNER JOIN album ON album.id = song.album_id
        WHERE song.artist_id = :id
        ORDER BY song.note DESC
        LIMIT 5
        SQL, ['id' => $artistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les titres de l'artiste");
}

// récupération des albums de l'artiste
$albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT id, name, cover, release_date
        FROM album
        WHERE artist_id = :id
        ORDER BY release_date DESC
        SQL, ['id' => $artistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les albums de l'artiste");
}

$likedId = 
$artistList ="";
foreach ($artists as $artist) {
    $name = $artist["name"];
    $artistList .= renderArtistCard($artist);
}
$albumList = "";
foreach ($albums as $album) {
    $albumList .= renderAlbumCard($album);
}

$songList = "";
foreach ($songs as $song) {
    $songList .= renderSongCard($song);
}

$listenerCount = formatListeners($artist["monthly_listeners"]);

$html = <<<HTML
<div class="container mt-2">
    <h1> 
        Artistes
    </h1>
    $artistList
    <p>Nombre d'auditeurs mensuels : $listenerCount</p>
    $albumList
    $songList

</div>
HTML;

echo new HTMLPage("Lowify - Artiste")
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent($html)
    ->render();