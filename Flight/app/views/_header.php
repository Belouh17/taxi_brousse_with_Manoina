<?php
$e = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $e($title ?? 'Gestion des taxis') ?></title>
	<link rel="stylesheet" href="/css/chauffeurs.css">
</head>
<body>
<nav>
	<a href="/chauffeurs">Chauffeurs</a>
	<a href="/voitures">Voitures</a>
	<a href="/reservations">Réservations</a>
	<a href="/frais">Frais de placement</a>
</nav>
