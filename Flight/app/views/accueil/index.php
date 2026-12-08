<?php
$title = $user === null ? 'Accueil' : 'Tableau de bord';
require __DIR__ . '/../_header.php';
?>
<?php if ($user === null) { ?>
	<main class="landing-page">
		<p class="dashboard-eyebrow">VOTRE VOYAGE, SIMPLIFIÉ</p>
		<h1>Bienvenue sur Taxi-Brousse</h1>
		<p>Consultez les départs à venir et réservez vos places en toute simplicité.</p>
		<p class="actions">
			<a href="/calendrier">Voir les trajets</a>
			<a href="/inscription">Créer un compte</a>
			<a href="/connexion">Se connecter</a>
		</p>
	</main>
<?php } else { ?>
	<main class="dashboard-shell">
		<aside class="dashboard-sidebar" aria-label="Navigation du tableau de bord">
			<a class="sidebar-brand" href="/accueil">
				<span class="brand-mark" aria-hidden="true">TB</span>
				<span>Taxi-Brousse</span>
			</a>
			<p class="sidebar-caption">MENU PRINCIPAL</p>
			<nav class="sidebar-nav">
				<a class="sidebar-link is-active" href="/accueil"><span aria-hidden="true">▦</span> Tableau de bord</a>
				<a class="sidebar-link" href="/calendrier"><span aria-hidden="true">◷</span> Calendrier</a>
				<a class="sidebar-link" href="/reservations"><span aria-hidden="true">▤</span> Réservations</a>
				<a class="sidebar-link" href="/passagers"><span aria-hidden="true">♙</span> Passagers</a>
				<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
					<a class="sidebar-link" href="/chauffeurs"><span aria-hidden="true">♧</span> Chauffeurs</a>
					<a class="sidebar-link" href="/voitures"><span aria-hidden="true">▰</span> Véhicules</a>
					<a class="sidebar-link" href="/frais"><span aria-hidden="true">◈</span> Frais</a>
				<?php } ?>
			</nav>

			<div class="sidebar-account">
				<p class="sidebar-caption">COMPTE</p>
				<a class="sidebar-link" href="/profil"><span aria-hidden="true">⚙</span> Mon profil</a>
				<div class="sidebar-user">
					<span class="sidebar-avatar" aria-hidden="true">TB</span>
					<span>
						<strong><?= $e($user['prenom']) ?></strong>
						<small><?= $e($roleLabel) ?></small>
					</span>
				</div>
				<form method="post" action="/deconnexion">
					<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
					<button class="sidebar-logout" type="submit">Déconnexion</button>
				</form>
			</div>
		</aside>

		<section class="dashboard-content">
			<header class="dashboard-topbar">
				<p class="dashboard-date">Aujourd’hui · <?= $e($todayLabel) ?></p>
				<a class="dashboard-calendar-link" href="/calendrier">Ouvrir le calendrier <span aria-hidden="true">↗</span></a>
			</header>

			<div class="dashboard-heading">
				<div>
					<p class="dashboard-eyebrow">VUE D’ENSEMBLE</p>
					<h1>Bonjour, <?= $e($user['prenom']) ?></h1>
					<p>Voici l’activité Taxi-Brousse des 30 prochains jours.</p>
				</div>
				<a class="dashboard-primary-action" href="/reservations/create">+ Nouvelle réservation</a>
			</div>

			<section class="dashboard-stats" aria-label="Indicateurs d’activité">
				<article class="stat-card stat-card--blue">
					<span class="stat-icon" aria-hidden="true">↗</span>
					<p>Départs à venir</p>
					<strong><?= $e($stats['upcoming_trips']) ?></strong>
					<small>Sur les 30 prochains jours</small>
				</article>
				<article class="stat-card stat-card--yellow">
					<span class="stat-icon" aria-hidden="true">◷</span>
					<p>Places disponibles</p>
					<strong><?= $e($stats['available_seats']) ?></strong>
					<small>Tous départs confondus</small>
				</article>
				<article class="stat-card stat-card--red">
					<span class="stat-icon" aria-hidden="true">▤</span>
					<p>Réservations</p>
					<strong><?= $e($stats['reservations']) ?></strong>
					<small><?= $user['role'] === 'utilisateur' ? 'Vos réservations' : 'Enregistrées dans le système' ?></small>
				</article>
				<article class="stat-card stat-card--dark">
					<span class="stat-icon" aria-hidden="true">♙</span>
					<p>Passagers actifs</p>
					<strong><?= $e($stats['passagers']) ?></strong>
					<small>Dans la base de données</small>
				</article>
			</section>

			<div class="dashboard-panels">
				<section class="dashboard-panel dashboard-panel--trips" aria-labelledby="upcoming-title">
					<div class="panel-heading">
						<div>
							<p class="dashboard-eyebrow">PLANIFICATION</p>
							<h2 id="upcoming-title">Prochains départs</h2>
						</div>
						<a href="/calendrier">Tout voir <span aria-hidden="true">→</span></a>
					</div>
					<?php if ($upcomingTrips === []) { ?>
						<p class="empty-state" role="status">Aucun départ planifié pour les 30 prochains jours.</p>
					<?php } else { ?>
						<ul class="departure-list">
							<?php foreach ($upcomingTrips as $trip) { ?>
								<li>
									<span class="departure-date-badge"><?= $e(substr($trip['display_date'], 0, 5)) ?></span>
									<span class="departure-info">
										<strong><?= $e($trip['trajet']) ?></strong>
										<small><?= $e($trip['display_date']) ?> · <?= $e($trip['vehicule']) ?></small>
									</span>
									<span class="departure-capacity">
										<strong><?= $e($trip['places_libres']) ?> places</strong>
										<small><?= $e(number_format((int) $trip['prix_place'], 0, ',', ' ')) ?> Ar</small>
									</span>
								</li>
							<?php } ?>
						</ul>
					<?php } ?>
				</section>

				<aside class="dashboard-panel dashboard-panel--actions">
					<p class="dashboard-eyebrow">ACCÈS RAPIDE</p>
					<h2>Que souhaitez-vous faire ?</h2>
					<a class="quick-action" href="/calendrier"><span aria-hidden="true">◷</span><span><strong>Consulter le calendrier</strong><small>Voir les horaires et les places</small></span><span aria-hidden="true">→</span></a>
					<a class="quick-action" href="/passagers/create"><span aria-hidden="true">♙</span><span><strong>Ajouter un passager</strong><small>Créer une fiche passager</small></span><span aria-hidden="true">→</span></a>
					<a class="quick-action" href="/reservations/create"><span aria-hidden="true">▤</span><span><strong>Créer une réservation</strong><small>Enregistrer une nouvelle place</small></span><span aria-hidden="true">→</span></a>
					<div class="dashboard-help">
						<span class="help-dot" aria-hidden="true"></span>
						<span>Connecté en tant que <?= $e($roleLabel) ?></span>
					</div>
				</aside>
			</div>
		</section>
	</main>
<?php } ?>
<?php require __DIR__ . '/../_footer.php'; ?>
