<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/components.inc.php";

$message = htmlspecialchars($_GET["message"] ?? "Une erreur est survenue");

$html = <<<HTML
<div class="container mt-2">
    <h1>Erreur</h1>
    <p>$message</p>
    <a href="artists.php">Retour aux artistes</a>
</div>
HTML;

echo (new HTMLPage("Lowify - Erreur"))
    ->addHead('<meta charset="utf-8">')
    ->addHead('<meta name="viewport" content="width=device-width, initial-scale=1">')
    ->setupNavigationTransition()
    ->addStylesheet("/deezer.css")
    ->addContent(renderNav())
    ->addContent($html)
    ->render();