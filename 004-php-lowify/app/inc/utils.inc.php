<?php

function handleError(string $message):string {
    echo $message;
    exit;
}

function validateintInput(mixed $input): null|int {
    $sanitized = htmlspecialchars($input ?? "");

    $validateInt = filter_var($sanitized, FILTER_VALIDATE_INT);

    return $validateInt !== false ?
    (int) $validateInt : 
    null;
}

function formatListeners(int $count): string {

    $thousands = round($count / 1000, 1);
    if ($thousands >= 1000) {
        return round($count / 1000000, 1) . 'M';
    }
    if ($count > 1000) {
        return $thousands . 'K';
    }
    return (string) $count;
}

function formatDuration(int $seconds): string {
    $minutes = intdiv($seconds, 60);
    $rest = $seconds % 60;
    return sprintf("%02d:%02d", $minutes, $rest);
}

function afficherAlbum(array $albumData): string {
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