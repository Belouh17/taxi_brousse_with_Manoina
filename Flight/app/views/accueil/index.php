<?php
$title = 'Accueil';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Bienvenue sur Taxi-Brousse</h1>
	<?php if ($user === null) { ?>
		<p>Connectez-vous ou créez un compte pour accéder aux fonctionnalités de réservation.</p>
		<p class="actions"><a href="/calendrier">Voir les trajets à venir</a><a href="/inscription">Créer un compte</a><a href="/connexion">Se connecter</a></p>
	<?php } else { ?>
		<p>Bonjour <?= $e($user['prenom'] . ' ' . $user['nom']) ?>.</p>
		<p>Votre rôle : <?= $e($user['role']) ?>.</p>
		<ul>
			<li><a href="/calendrier">Voir les trajets à venir</a></li>
			<li><a href="/passagers">Gérer les passagers</a></li>
			<li><a href="/reservations">Consulter les réservations</a></li>
			<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
				<li><a href="/chauffeurs">Gérer les chauffeurs</a></li>
				<li><a href="/voitures">Gérer les véhicules</a></li>
				<li><a href="/frais">Gérer les frais</a></li>
			<?php } ?>
		</ul>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
