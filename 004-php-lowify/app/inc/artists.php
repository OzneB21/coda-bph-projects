<?php

require_once  "inc/page.inc.php";
require_once  "inc/database.inc.php";
require_once  "inc/utils.inc.php";
require_once  "inc/components.inc.php";

$db = null;
try {
    $db = new DatabaseManager(
        "mysql:host=mysql;dbname=lowify;charset=utf8",
        "lowify",
        "lowifypassword"
    );
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données: ");
}

$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
    SQL);
} catch (PDOException $e) {
    handleError("Impossible de récupérer les artistes: ");
}

$artistsList = "";
foreach ($artists as $artist) {
    $name = ($artist["name"]);
    $artistsList .= "<li>$name</li>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Artistes</h1>
    <ul>
        $artistsList
    </ul>
</div>
HTML;

echo (new HTMLPage("Lowify - Artistes"))
    ->setupBootstrap()
    ->setupNavigationTransition()
    ->addStylesheet("/css/style.css")
    ->addContent($html)
    ->render();