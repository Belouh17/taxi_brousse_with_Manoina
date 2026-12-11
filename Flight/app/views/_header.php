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
<html lang="<?= $user !== null && ($user['language'] ?? 'fr') === 'en' ? 'en' : 'fr' ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $e($title ?? 'Gestion des taxis') ?></title>
	<link rel="stylesheet" href="/css/chauffeurs.css">
</head>
<body<?= $user !== null && empty($dashboard) ? ' class="with-global-sidebar"' : '' ?>>
<?php if (empty($dashboard)) { ?>
<?php if ($user !== null) { ?>
<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentPath = is_string($currentPath) ? $currentPath : '/';
$english = $user['language'] === 'en';
?>
<aside class="dashboard-sidebar global-dashboard-sidebar" aria-label="Navigation principale">
	<a class="sidebar-brand" href="/accueil">
		<span class="brand-mark" aria-hidden="true">TB</span>
		<span>Taxi-Brousse</span>
	</a>
	<p class="sidebar-caption"><?= $english ? 'MAIN MENU' : 'MENU PRINCIPAL' ?></p>
	<nav class="sidebar-nav">
		<a class="sidebar-link<?= $currentPath === '/accueil' || $currentPath === '/' ? ' is-active' : '' ?>" href="/accueil"><span aria-hidden="true">▦</span> <?= $english ? 'Dashboard' : 'Tableau de bord' ?></a>
		<a class="sidebar-link<?= strpos($currentPath, '/calendrier') === 0 ? ' is-active' : '' ?>" href="/calendrier"><span aria-hidden="true">◷</span> <?= $english ? 'Calendar' : 'Calendrier' ?></a>
		<a class="sidebar-link<?= strpos($currentPath, '/reservations') === 0 ? ' is-active' : '' ?>" href="/reservations"><span aria-hidden="true">▤</span> <?= $english ? 'Bookings' : 'Réservations' ?></a>
		<a class="sidebar-link<?= strpos($currentPath, '/passagers') === 0 ? ' is-active' : '' ?>" href="/passagers"><span aria-hidden="true">♙</span> <?= $english ? 'Passengers' : 'Passagers' ?></a>
		<a class="sidebar-link<?= strpos($currentPath, '/corbeille') === 0 ? ' is-active' : '' ?>" href="/corbeille"><span aria-hidden="true">▱</span> <?= $english ? 'Trash' : 'Corbeille' ?></a>
		<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
			<a class="sidebar-link<?= strpos($currentPath, '/chauffeurs') === 0 ? ' is-active' : '' ?>" href="/chauffeurs"><span aria-hidden="true">♧</span> <?= $english ? 'Drivers' : 'Chauffeurs' ?></a>
			<a class="sidebar-link<?= strpos($currentPath, '/voitures') === 0 ? ' is-active' : '' ?>" href="/voitures"><span aria-hidden="true">▰</span> <?= $english ? 'Vehicles' : 'Véhicules' ?></a>
			<a class="sidebar-link<?= strpos($currentPath, '/types-vehicules') === 0 ? ' is-active' : '' ?>" href="/types-vehicules"><span aria-hidden="true">◇</span> Catégories</a>
			<a class="sidebar-link<?= strpos($currentPath, '/frais') === 0 ? ' is-active' : '' ?>" href="/frais"><span aria-hidden="true">◈</span> <?= $english ? 'Fees' : 'Frais' ?></a>
		<?php } ?>
		<?php if ($user['role'] === 'administrateur') { ?>
			<a class="sidebar-link<?= strpos($currentPath, '/admin') === 0 ? ' is-active' : '' ?>" href="/admin/journal"><span aria-hidden="true">◆</span> Administration</a>
		<?php } ?>
	</nav>
	<div class="sidebar-account">
		<p class="sidebar-caption"><?= $english ? 'ACCOUNT' : 'COMPTE' ?></p>
		<a class="sidebar-link<?= strpos($currentPath, '/profil') === 0 ? ' is-active' : '' ?>" href="/profil"><span aria-hidden="true">⚙</span> <?= $english ? 'My profile' : 'Mon profil' ?></a>
		<div class="sidebar-user">
			<span class="sidebar-avatar" aria-hidden="true">TB</span>
			<span>
				<strong><?= $e($user['prenom']) ?></strong>
				<small><?= $e($user['role']) ?></small>
			</span>
		</div>
		<form method="post" action="/deconnexion">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<button class="sidebar-logout" type="submit"><?= $english ? 'Sign out' : 'Déconnexion' ?></button>
		</form>
	</div>
</aside>
<?php } ?>
<nav aria-label="<?= $user !== null && $user['language'] === 'en' ? 'Main navigation' : 'Navigation principale' ?>">
	<a class="brand" href="/accueil" aria-label="Taxi-Brousse, accueil">
		<span class="brand-mark" aria-hidden="true">TB</span>
		<span>Taxi-Brousse</span>
	</a>
	<div class="nav-links">
		<a href="/calendrier"><?= $user !== null && $user['language'] === 'en' ? 'Calendar' : 'Calendrier' ?></a>
		<?php if ($user !== null) { ?>
			<a href="/passagers"><?= $user['language'] === 'en' ? 'Passengers' : 'Passagers' ?></a>
			<a href="/reservations"><?= $user['language'] === 'en' ? 'Bookings' : 'Réservations' ?></a>
			<?php if ($user['role'] === 'gestionnaire' || $user['role'] === 'administrateur') { ?>
				<a href="/chauffeurs"><?= $user['language'] === 'en' ? 'Drivers' : 'Chauffeurs' ?></a>
				<a href="/voitures"><?= $user['language'] === 'en' ? 'Vehicles' : 'Véhicules' ?></a>
				<a href="/types-vehicules"><?= $user['language'] === 'en' ? 'Vehicle types' : 'Catégories' ?></a>
				<a href="/frais"><?= $user['language'] === 'en' ? 'Fees' : 'Frais' ?></a>
			<?php } ?>
			<?php if ($user['role'] === 'administrateur') { ?>
				<a href="/admin/journal"><?= $user['language'] === 'en' ? 'Audit log' : 'Journal' ?></a>
				<a href="/admin/utilisateurs"><?= $user['language'] === 'en' ? 'Users' : 'Utilisateurs' ?></a>
			<?php } ?>
			<a href="/profil"><?= $user['language'] === 'en' ? 'My profile' : 'Mon profil' ?></a>
			<form class="nav-form" method="post" action="/deconnexion">
				<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
				<button type="submit"><?= $user['language'] === 'en' ? 'Sign out' : 'Déconnexion' ?></button>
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
	'corbeille' => 'Corbeille',
];
$englishSections = [
	'passagers' => 'Passengers',
	'chauffeurs' => 'Drivers',
	'voitures' => 'Vehicles',
	'reservations' => 'Bookings',
	'frais' => 'Fees',
	'types-vehicules' => 'Vehicle types',
	'profil' => 'My profile',
	'calendrier' => 'Calendar',
	'inscription' => 'Sign up',
	'connexion' => 'Sign in',
	'admin' => 'Administration',
	'journal' => 'Audit log',
	'corbeille' => 'Trash',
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
	<nav class="breadcrumbs" aria-label="<?= $user !== null && $user['language'] === 'en' ? 'Breadcrumb' : 'Fil d’Ariane' ?>">
		<a href="/accueil"><?= $user !== null && $user['language'] === 'en' ? 'Home' : 'Accueil' ?></a>
		<?php foreach ($segments as $index => $segment) {
			$breadcrumbPath .= '/' . rawurlencode($segment);
			$isCurrent = $index === count($segments) - 1;
			$labels = $user !== null && $user['language'] === 'en' ? $englishSections : $sectionLabels;
			$label = isset($labels[$segment])
				? $labels[$segment]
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
