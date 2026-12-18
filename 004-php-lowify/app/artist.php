<?php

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
    handleError("Impossible de se connecter à la base de données");
}

$artists = [];
try {
    $artists = $db->executeQuery(
        <<<SQL
            SELECT *
            FROM artist
        SQL);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des artistes");
}

$artistList = "";
foreach ($artists as $artist) {
    $artistList .= renderArtistCard($artist);
}

$html = <<<HTML
<div class="">
    <h1>Artistes</h1>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        $artistList
    </div>
</div>
HTML;

echo new HTMLPage("Lowify - Artistes")
    -> setupNavigationTransition()
    -> setupTailwind()
    -> addContent($html)
    -> render();