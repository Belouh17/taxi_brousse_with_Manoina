<?php
$e = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$cspNonce = \Flight::get('csp_nonce');
\app\utils\AuthSession::start();
$user = \app\utils\AuthSession::user();
$csrfToken = \app\utils\AuthSession::csrfToken();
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
<?php if (empty($dashboard)) { ?>
<nav aria-label="Navigation principale">
	<a class="brand" href="/accueil" aria-label="Taxi-Brousse, accueil">
		<span class="brand-mark" aria-hidden="true">TB</span>
		<span>Taxi-Brousse</span>
	</a>
	<div class="nav-links">
		<a href="/calendrier">Calendrier</a>
		<?php if ($user !== null) { ?>
			<a href="/passagers">Passagers</a>
			<a href="/reservations">Réservations</a>
			<?php if ($user['role'] === 'gestionnaire' || $user['role'] === 'administrateur') { ?>
				<a href="/chauffeurs">Chauffeurs</a>
				<a href="/voitures">Véhicules</a>
				<a href="/types-vehicules">Catégories</a>
				<a href="/frais">Frais</a>
			<?php } ?>
			<?php if ($user['role'] === 'administrateur') { ?>
				<a href="/admin/journal">Journal</a>
				<a href="/admin/utilisateurs">Utilisateurs</a>
			<?php } ?>
			<a href="/profil">Mon profil</a>
			<form class="nav-form" method="post" action="/deconnexion">
				<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
				<button type="submit">Déconnexion</button>
			</form>
		<?php } else { ?>
			<a href="/connexion">Connexion</a>
			<a class="nav-cta" href="/inscription">Inscription</a>
		<?php } ?>
	</div>
</nav>
<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$segments = array_values(array_filter(explode('/', trim(is_string($currentPath) ? $currentPath : '/', '/'))));
$sectionLabels = [
	'passagers' => 'Passagers',
	'chauffeurs' => 'Chauffeurs',
	'voitures' => 'Véhicules',
	'reservations' => 'Réservations',
	'frais' => 'Frais',
	'types-vehicules' => 'Catégories',
	'profil' => 'Mon profil',
	'calendrier' => 'Calendrier',
	'inscription' => 'Inscription',
	'connexion' => 'Connexion',
	'admin' => 'Administration',
	'journal' => 'Journal',
];
$actionLabels = [
	'create' => 'Nouveau',
	'edit' => 'Modifier',
	'delete' => 'Supprimer',
	'update' => 'Enregistrer',
];
if (count($segments) > 1 && isset($sectionLabels[$segments[0]])) {
	$breadcrumbPath = '';
?>
	<nav class="breadcrumbs" aria-label="Fil d’Ariane">
		<a href="/accueil">Accueil</a>
		<?php foreach ($segments as $index => $segment) {
			$breadcrumbPath .= '/' . rawurlencode($segment);
			$isCurrent = $index === count($segments) - 1;
			$label = isset($sectionLabels[$segment])
				? $sectionLabels[$segment]
				: (isset($actionLabels[$segment]) ? $actionLabels[$segment] : (ctype_digit($segment) ? '#' . $segment : $segment));
		?>
			<span aria-hidden="true">/</span>
			<?php if ($isCurrent) { ?>
				<span aria-current="page"><?= $e($label) ?></span>
			<?php } else { ?>
				<a href="<?= $e($breadcrumbPath) ?>"><?= $e($label) ?></a>
			<?php } ?>
		<?php } ?>
	</nav>
<?php } ?>
<?php } ?>
