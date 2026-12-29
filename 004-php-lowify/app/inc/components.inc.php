<?php

require_once __DIR__ . "/utils.inc.php";

function renderArtistCard(array $artistData): string {
    $id = (int) $artistData["id"];
    $name = htmlspecialchars($artistData["name"]);
    $cover = htmlspecialchars($artistData["cover"]);

    return <<<HTML
    <div>
        <img src="$cover" alt="$name">
        <div>
            <a href="artist.php?id=$id">$name</a>
        </div>
    </div>
    HTML;
}

function renderAlbumCard(array $albumData): string {
    $id = (int) $albumData["id"];
    $name = htmlspecialchars($albumData["name"]);
    $cover = htmlspecialchars($albumData["cover"]);
    $year = date("Y", strtotime($albumData["release_date"]));

    return <<<HTML
    <div>
        <img src="$cover" alt="$name">
        <div>
            <a href="album.php?id=$id">$name</a>
        </div>
        <div>$year</div>
    </div>
    HTML;
}

function renderSongCard(array $songData, string $actions = ""): string {
    $name = htmlspecialchars($songData["name"]);
    $cover = htmlspecialchars($songData["cover"]);
    $duration = formatDuration($songData["duration"]);
    $note = htmlspecialchars($songData["note"]);

    return <<<HTML
    <div>
        <img src="$cover" alt="$name">
        <div>Titre : $name</div>
        <div>Durée : $duration</div>
        <div>Note : $note</div>
        $actions
    </div>
    HTML;
}

function renderNav(): string {
    if (array_key_exists("user_id", $_SESSION)) {
        $email = htmlspecialchars($_SESSION["user_email"]);
        $links = <<<HTML
        <span>$email</span>
        <a href="liked_songs.php">Titres likés</a>
        <a href="playlists.php">Playlists</a>
        <a href="logout.php">Déconnexion</a>
        HTML;
    } else {
        $links = <<<HTML
        <a href="login.php">Connexion</a>
        <a href="register.php">Inscription</a>
        HTML;
    }
    return "<nav><a href=\"index.php\">Lowify</a> $links</nav>";
}

function renderSongActions(int $songId, bool $liked): string {
    if (!array_key_exists("user_id", $_SESSION)) {
        return "";
    }
    $label = $liked ? "Ne plus liker" : "Liker";
    return <<<HTML
    <form action="like_song.php" method="post">
        <input type="hidden" name="song_id" value="$songId">
        <button>$label</button>
    </form>
    <a href="add_to_playlist.php?id=$songId">Ajouter à une playlist</a>
    HTML;
}