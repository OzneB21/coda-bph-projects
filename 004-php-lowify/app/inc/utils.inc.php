<?php

function handleError(string $message) {
    header("Location: error.php?message=" . urlencode($message));
    exit;
}

function validateIntInput($input) {
    $result = filter_var($input, FILTER_VALIDATE_INT);

    if ($result === false) {
        return null;
    }
    return $result;
}

function formatListeners(int $count): string {
    if ($count < 1000) {
        return (string) $count;
    }
    if ($count < 999950) {
        return round($count / 1000, 1) . "k";
    }
    return round($count / 1000000, 1) . "M";
}

function formatDuration(int $seconds): string {
    $minutes = intdiv($seconds, 60);
    $rest = $seconds % 60;
    return sprintf("%02d:%02d", $minutes, $rest);
}

function formatLongDuration(int $seconds): string {
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $rest = $seconds % 60;
    return sprintf("%02d:%02d:%02d", $hours, $minutes, $rest);
}

function requireLogin(): int {
    if (!array_key_exists("user_id", $_SESSION)) {
        header("Location: login.php");
        exit;
    }
    return $_SESSION["user_id"];
}

function validatePassword(string $password): array {
    $errors = [];
    if (strlen($password) < 12) {
        $errors[] = "Le mot de passe doit contenir au moins 12 caractères";
    }
    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Il faut au moins une majuscule";
    }
    if (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Il faut au moins une minuscule";
    }
    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Il faut au moins un chiffre";
    }
    if (!preg_match("/[^A-Za-z0-9]/", $password)) {
        $errors[] = "Il faut au moins un caractère spécial";
    }
    return $errors;
}