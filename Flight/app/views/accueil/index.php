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
	<?php $english = ($user['language'] ?? 'fr') === 'en'; ?>
	<main class="dashboard-shell">
		<aside class="dashboard-sidebar" aria-label="Navigation du tableau de bord">
			<a class="sidebar-brand" href="/accueil">
				<span class="brand-mark" aria-hidden="true">TB</span>
				<span>Taxi-Brousse</span>
			</a>
			<p class="sidebar-caption"><?= $english ? 'MAIN MENU' : 'MENU PRINCIPAL' ?></p>
			<nav class="sidebar-nav">
				<a class="sidebar-link is-active" href="/accueil"><span aria-hidden="true">▦</span> <?= $english ? 'Dashboard' : 'Tableau de bord' ?></a>
				<a class="sidebar-link" href="/calendrier"><span aria-hidden="true">◷</span> <?= $english ? 'Calendar' : 'Calendrier' ?></a>
				<a class="sidebar-link" href="/reservations"><span aria-hidden="true">▤</span> <?= $english ? 'Bookings' : 'Réservations' ?></a>
				<a class="sidebar-link" href="/passagers"><span aria-hidden="true">♙</span> <?= $english ? 'Passengers' : 'Passagers' ?></a>
				<a class="sidebar-link" href="/corbeille"><span aria-hidden="true">▱</span> <?= $english ? 'Trash' : 'Corbeille' ?></a>
				<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
					<a class="sidebar-link" href="/chauffeurs"><span aria-hidden="true">♧</span> <?= $english ? 'Drivers' : 'Chauffeurs' ?></a>
					<a class="sidebar-link" href="/voitures"><span aria-hidden="true">▰</span> <?= $english ? 'Vehicles' : 'Véhicules' ?></a>
					<a class="sidebar-link" href="/types-vehicules"><span aria-hidden="true">◇</span> <?= $english ? 'Vehicle types' : 'Catégories' ?></a>
					<a class="sidebar-link" href="/frais"><span aria-hidden="true">◈</span> <?= $english ? 'Fees' : 'Frais' ?></a>
				<?php } ?>
				<?php if ($user['role'] === 'administrateur') { ?>
					<a class="sidebar-link" href="/admin/journal"><span aria-hidden="true">◆</span> <?= $english ? 'Administration' : 'Administration' ?></a>
				<?php } ?>
			</nav>

			<div class="sidebar-account">
				<p class="sidebar-caption"><?= $english ? 'ACCOUNT' : 'COMPTE' ?></p>
				<a class="sidebar-link" href="/profil"><span aria-hidden="true">⚙</span> <?= $english ? 'My profile' : 'Mon profil' ?></a>
				<div class="sidebar-user">
					<span class="sidebar-avatar" aria-hidden="true">TB</span>
					<span>
						<strong><?= $e($user['prenom']) ?></strong>
						<small><?= $e($roleLabel) ?></small>
					</span>
				</div>
				<form method="post" action="/deconnexion">
					<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
					<button class="sidebar-logout" type="submit"><?= $english ? 'Sign out' : 'Déconnexion' ?></button>
				</form>
			</div>
		</aside>

		<section class="dashboard-content">
			<header class="dashboard-topbar">
					<p class="dashboard-date"><?= $english ? 'Today' : 'Aujourd’hui' ?> · <?= $e($todayLabel) ?></p>
					<a class="dashboard-calendar-link" href="/calendrier"><?= $english ? 'Open calendar' : 'Ouvrir le calendrier' ?> <span aria-hidden="true">↗</span></a>
			</header>

			<div class="dashboard-heading">
				<div>
					<p class="dashboard-eyebrow"><?= $english ? 'OVERVIEW' : 'VUE D’ENSEMBLE' ?></p>
					<h1><?= $english ? 'Hello' : 'Bonjour' ?>, <?= $e($user['prenom']) ?></h1>
					<p><?= $english ? 'Taxi-Brousse activity for the next 30 days.' : 'Voici l’activité Taxi-Brousse des 30 prochains jours.' ?></p>
				</div>
				<a class="dashboard-primary-action" href="/reservations/create"><?= $english ? '+ New booking' : '+ Nouvelle réservation' ?></a>
			</div>

			<?php if ($error !== null) { ?>
				<p class="errors" role="alert"><?= $e($error) ?></p>
			<?php } ?>
			<form class="dashboard-period" method="get" action="/accueil">
				<strong><?= $english ? 'Dashboard period' : 'Période du tableau de bord' ?></strong>
				<label><?= $english ? 'From' : 'Du' ?> <input type="date" name="debut" required value="<?= $e($period['start']) ?>"></label>
				<label><?= $english ? 'To' : 'Au' ?> <input type="date" name="fin" required value="<?= $e($period['end']) ?>"></label>
				<button type="submit"><?= $english ? 'Apply' : 'Appliquer' ?></button>
			</form>

			<?php if (!empty($user['notifications_enabled'])) { ?>
			<section class="dashboard-panel" aria-labelledby="alerts-title">
				<div class="panel-heading">
					<div>
						<p class="dashboard-eyebrow"><?= $english ? 'NEEDS ATTENTION' : 'À SURVEILLER' ?></p>
						<h2 id="alerts-title"><?= $english ? 'Alerts' : 'Alertes' ?></h2>
					</div>
				</div>
				<ul class="dashboard-alerts">
					<?php if ($alerts['low_capacity_departures'] === []) { ?>
						<li>✓ <?= $english ? 'No upcoming departure has 3 or fewer seats available.' : 'Aucun départ prochain n’a 3 places ou moins disponibles.' ?></li>
					<?php } else { ?>
						<li>⚠ <?= $english ? count($alerts['low_capacity_departures']) . ' upcoming departure(s) have 3 or fewer seats available.' : $e(count($alerts['low_capacity_departures'])) . ' départ(s) ont 3 places ou moins disponibles.' ?> <a href="/calendrier?places_max=3&amp;mois=<?= $e(substr($alerts['low_capacity_departures'][0]['date_depart'], 0, 7)) ?>"><?= $english ? 'View these departures' : 'Voir ces départs' ?></a></li>
					<?php } ?>
					<?php if ($alerts['overdue_reservations'] === 0) { ?>
						<li>✓ <?= $english ? 'No booking has been pending for more than 24 hours.' : 'Aucune réservation en attente depuis plus de 24 heures.' ?></li>
					<?php } else { ?>
						<li>⚠ <?= $english ? $e($alerts['overdue_reservations']) . ' booking(s) pending for more than 24 hours.' : $e($alerts['overdue_reservations']) . ' réservation(s) en attente depuis plus de 24 heures.' ?> <a href="/reservations?retard=1"><?= $english ? 'View bookings' : 'Voir les réservations' ?></a></li>
					<?php } ?>
				</ul>
			</section>
			<?php } ?>

			<section class="dashboard-stats" aria-label="Indicateurs d’activité">
				<article class="stat-card stat-card--blue">
					<span class="stat-icon" aria-hidden="true">↗</span>
					<p><?= $english ? 'Scheduled departures' : 'Départs planifiés' ?></p>
					<strong><?= $e($stats['departures']) ?></strong>
					<small><?= $english ? 'Scheduled for the selected period' : 'Planifiés pour la période choisie' ?></small>
				</article>
				<article class="stat-card stat-card--yellow">
					<span class="stat-icon" aria-hidden="true">◷</span>
					<p><?= $english ? 'Payments received' : 'Encaissements' ?></p>
					<strong class="stat-money"><?= $e(number_format($stats['revenue'], 0, ',', ' ')) ?> Ar</strong>
					<small><?= $english ? 'Payments received in this period' : 'Paiements reçus sur la période' ?></small>
				</article>
				<article class="stat-card stat-card--red">
					<span class="stat-icon" aria-hidden="true">▤</span>
					<p><?= $english ? 'Pending bookings' : 'Réservations en attente' ?></p>
					<strong><?= $e($stats['pending_reservations']) ?></strong>
					<small><?= $english ? 'Created in this period' : 'Créées sur la période' ?></small>
				</article>
				<article class="stat-card stat-card--dark">
					<span class="stat-icon" aria-hidden="true">▣</span>
					<p><?= $english ? 'Bookings created' : 'Réservations créées' ?></p>
					<strong><?= $e($stats['reservations']) ?></strong>
					<small><?= $user['role'] === 'utilisateur' ? ($english ? 'Your bookings in this period' : 'Vos réservations sur la période') : ($english ? 'Recorded in this period' : 'Enregistrées sur la période') ?></small>
				</article>
			</section>

			<section class="dashboard-panel revenue-panel" aria-labelledby="revenue-title">
				<div class="panel-heading">
					<div>
						<p class="dashboard-eyebrow"><?= $english ? 'FINANCIAL OVERVIEW' : 'SUIVI FINANCIER' ?></p>
						<h2 id="revenue-title"><?= $english ? 'Payments by day' : 'Encaissements par jour' ?></h2>
					</div>
					<strong class="revenue-total"><?= $e(number_format($stats['revenue'], 0, ',', ' ')) ?> Ar</strong>
				</div>
				<?php if ($stats['revenue'] === 0) { ?>
					<p class="chart-empty"><?= $english ? 'No payments recorded for this period.' : 'Aucun paiement enregistré sur cette période.' ?></p>
				<?php } else { ?>
					<div class="revenue-chart-scroll">
						<div class="revenue-chart" role="img" aria-label="Graphique des encaissements quotidiens du <?= $e($period['start']) ?> au <?= $e($period['end']) ?>">
							<?php foreach ($chart as $point) { ?>
								<div class="chart-column" title="<?= $e($point['date'] . ' : ' . number_format($point['revenue'], 0, ',', ' ') . ' Ar') ?>">
									<span class="chart-bar<?= $point['revenue'] > 0 ? '' : ' chart-bar--empty' ?>" style="--bar-height: <?= $e($point['height']) ?>%"></span>
									<small><?= $e($point['label']) ?></small>
								</div>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
			</section>

			<div class="dashboard-panels">
				<section class="dashboard-panel dashboard-panel--trips" aria-labelledby="upcoming-title">
					<div class="panel-heading">
						<div>
							<p class="dashboard-eyebrow"><?= $english ? 'SCHEDULE' : 'PLANIFICATION' ?></p>
							<h2 id="upcoming-title"><?= $english ? 'Upcoming departures' : 'Prochains départs' ?></h2>
						</div>
						<a href="/calendrier"><?= $english ? 'View all' : 'Tout voir' ?> <span aria-hidden="true">→</span></a>
					</div>
					<?php if ($upcomingTrips === []) { ?>
						<p class="empty-state" role="status"><?= $english ? 'No departures scheduled in the next 30 days.' : 'Aucun départ planifié pour les 30 prochains jours.' ?></p>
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
										<strong><?= $e($trip['places_libres']) ?> <?= $english ? 'seats' : 'places' ?></strong>
										<small><?= $e(number_format((int) $trip['prix_place'], 0, ',', ' ')) ?> Ar</small>
									</span>
								</li>
							<?php } ?>
						</ul>
					<?php } ?>
				</section>

				<aside class="dashboard-panel dashboard-panel--actions">
					<p class="dashboard-eyebrow"><?= $english ? 'QUICK ACCESS' : 'ACCÈS RAPIDE' ?></p>
					<h2><?= $english ? 'What would you like to do?' : 'Que souhaitez-vous faire ?' ?></h2>
					<a class="quick-action" href="/calendrier"><span aria-hidden="true">◷</span><span><strong><?= $english ? 'Open the calendar' : 'Consulter le calendrier' ?></strong><small><?= $english ? 'View schedules and seats' : 'Voir les horaires et les places' ?></small></span><span aria-hidden="true">→</span></a>
					<a class="quick-action" href="/passagers/create"><span aria-hidden="true">♙</span><span><strong><?= $english ? 'Add a passenger' : 'Ajouter un passager' ?></strong><small><?= $english ? 'Create a passenger record' : 'Créer une fiche passager' ?></small></span><span aria-hidden="true">→</span></a>
					<a class="quick-action" href="/reservations/create"><span aria-hidden="true">▤</span><span><strong><?= $english ? 'Create a booking' : 'Créer une réservation' ?></strong><small><?= $english ? 'Book a new seat' : 'Enregistrer une nouvelle place' ?></small></span><span aria-hidden="true">→</span></a>
					<div class="dashboard-help">
						<span class="help-dot" aria-hidden="true"></span>
						<span><?= $english ? 'Signed in as' : 'Connecté en tant que' ?> <?= $e($roleLabel) ?></span>
					</div>
				</aside>
			</div>
		</section>
	</main>
<?php } ?>
<?php require __DIR__ . '/../_footer.php'; ?>
