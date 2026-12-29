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

$songId = validateIntInput($_POST["song_id"] ?? $_GET["id"] ?? null);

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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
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

    $already = [];
    try {
        $already = $db->executeQuery(<<<SQL
            SELECT song_id
            FROM playlist_song
            WHERE playlist_id = :playlist_id AND song_id = :song_id
            SQL, ["playlist_id" => $playlistId, "song_id" => $songId]);
    } catch (PDOException $e) {
        handleError("Impossible de lire la playlist.");
    }
    if (count($already) > 0) {
        handleError("Ce titre est déjà dans la playlist");
    }

    try {
        $db->executeUpdate(<<<SQL
            INSERT INTO playlist_song (playlist_id, song_id)
            VALUES (:playlist_id, :song_id)
            SQL, ["playlist_id" => $playlistId, "song_id" => $songId]);
    } catch (PDOException $e) {
        handleError("Impossible d'ajouter le titre.");
    }

    header("Location: playlist.php?id=$playlistId");
    exit;
}

$playlists = [];
try {
    $playlists = $db->executeQuery(<<<SQL
        SELECT id, name
        FROM playlist
        WHERE user_id = :user_id
        SQL, ["user_id" => $userId]);
} catch (PDOException $e) {
    handleError("Impossible de lire les playlists.");
}

$options = "";
foreach ($playlists as $playlist) {
    $id = (int) $playlist["id"];
    $name = htmlspecialchars($playlist["name"]);
    $options .= "<option value=\"$id\">$name</option>";
}

if ($options === "") {
    $form = "<p>Aucune playlist. <a href=\"playlists.php\">Créer une playlist</a></p>";
} else {
    $form = <<<HTML
    <form action="add_to_playlist.php" method="post">
        <input type="hidden" name="song_id" value="$songId">
        <select name="playlist_id">$options</select>
        <button>Ajouter</button>
    </form>
    HTML;
}

$songName = htmlspecialchars($found[0]["name"]);

$html = <<<HTML
<div class="container mt-2">
    <h1>Ajouter « $songName »</h1>
    $form
</div>
HTML;

echo (new HTMLPage("Lowify - Ajouter à une playlist"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();