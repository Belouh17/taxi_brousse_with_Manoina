<?php
$e = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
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
				<a href="/frais">Frais</a>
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
<?php } ?>
