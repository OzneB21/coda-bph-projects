<?php
require_once "utils.inc.php";  

function renderArtistCard(array $artistData): string
{
    $id    = (int) $artistData["id"];
    $name  = htmlspecialchars($artistData["name"]);
    $cover = htmlspecialchars($artistData["cover"]);
        return <<<HTML
    <div>
            <img src="$cover" alt="$name">
        <div>
            $name
        </div>
    </div>
    HTML;
}

function renderAlbumCard(array $albumData): string
{
    $id    = (int) $albumData["id"];
    $name  = htmlspecialchars($albumData["name"]);
    $cover = htmlspecialchars($albumData["cover"]);

    return <<<HTML
    <div>
            <img src="$cover" alt="$name">
        <div>
            $name
        </div>
    </div>
    HTML;
}

function renderSongCard(array $songData): string
{
    $name     = htmlspecialchars($songData["name"]);
    $duration = htmlspecialchars(formatDuration($songData["duration"]));
    $note     = htmlspecialchars($songData["note"]);
    $cover    = htmlspecialchars($songData["cover"]);
    return <<<HTML
    <div>
            <img src="$cover" alt="$name">
        <div>
            Titre : $name
        </div>
        <div>
            Durée : $duration
        </div>
        <div>
            Note: $note
        </div>
    </div>
    HTML;
}

