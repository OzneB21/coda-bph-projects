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

$playlistId = validateIntInput($_GET["id"] ?? null);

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

$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, album.cover
        FROM playlist_song
        INNER JOIN song ON song.id = playlist_song.song_id
        INNER JOIN album ON album.id = song.album_id
        WHERE playlist_song.playlist_id = :id
        ORDER BY playlist_song.added_at
        SQL, ["id" => $playlistId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les titres.");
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
$total = 0;
foreach ($songs as $song) {
    $songId = (int) $song["id"];
    $total += $song["duration"];
    $actions = renderSongActions($songId, in_array($songId, $likedIds));
    $actions .= <<<HTML
    <form action="remove_from_playlist.php" method="post">
        <input type="hidden" name="playlist_id" value="$playlistId">
        <input type="hidden" name="song_id" value="$songId">
        <button>Retirer</button>
    </form>
    HTML;
    $songList .= renderSongCard($song, $actions);
}

$name = htmlspecialchars($playlists[0]["name"]);
$count = count($songs);
$duration = formatLongDuration($total);

$html = <<<HTML
<div class="container mt-2">
    <h1>$name</h1>
    <p>$count titre(s), $duration</p>
    $songList
    <form action="delete_playlist.php" method="post">
        <input type="hidden" name="playlist_id" value="$playlistId">
        <button>Supprimer la playlist</button>
    </form>
</div>
HTML;

echo (new HTMLPage("Lowify - Playlist"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();