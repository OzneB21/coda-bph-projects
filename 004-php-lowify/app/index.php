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

$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
        ORDER BY monthly_listeners DESC
        LIMIT 5
        SQL);
} catch (PDOException $e) {
    handleError("Impossible de lire les artistes.");
}

$newAlbums = [];
try {
    $newAlbums = $db->executeQuery(<<<SQL
        SELECT *
        FROM album
        ORDER BY release_date DESC
        LIMIT 5
        SQL);
} catch (PDOException $e) {
    handleError("Impossible de lire les sorties.");
}

$topAlbums = [];
try {
    $topAlbums = $db->executeQuery(<<<SQL
        SELECT album.id, album.name, album.cover, album.release_date
        FROM album
        INNER JOIN song ON song.album_id = album.id
        GROUP BY album.id, album.name, album.cover, album.release_date
        ORDER BY AVG(song.note) DESC
        LIMIT 5
        SQL);
} catch (PDOException $e) {
    handleError("Impossible de lire les albums.");
}

$artistList = "";
foreach ($artists as $artist) {
    $artistList .= renderArtistCard($artist);
}

$newList = "";
foreach ($newAlbums as $album) {
    $newList .= renderAlbumCard($album);
}

$topList = "";
foreach ($topAlbums as $album) {
    $topList .= renderAlbumCard($album);
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Lowify</h1>
    <form action="search.php" method="get">
        <input type="search" name="query" placeholder="Artiste, album, chanson" required>
        <button>Rechercher</button>
    </form>
    <h2>Top trending</h2>
    $artistList
    <h2>Top sorties</h2>
    $newList
    <h2>Top albums</h2>
    $topList
    <a href="artists.php">Voir tous les artistes</a>
</div>
HTML;

echo (new HTMLPage("Lowify - Accueil"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();