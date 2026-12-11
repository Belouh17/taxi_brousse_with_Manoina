<?php
$e = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Calendrier des trajets</h1>
	<p>Consultez les départs planifiés à venir et les places encore disponibles.</p>
	<?php if ($placesMax !== null) { ?>
		<p class="notice">Départs filtrés : <?= $e($placesMax) ?> places disponibles au maximum. <a href="/calendrier">Effacer le filtre</a></p>
	<?php } ?>

	<?php if ($error !== null) { ?>
		<p class="errors" role="alert"><?= $e($error) ?></p>
	<?php } ?>

	<div class="calendar-controls" aria-label="Navigation du calendrier">
		<?php if ($previousMonth !== null) { ?>
			<a href="/calendrier?mois=<?= $e($previousMonth) ?>" rel="prev">← Mois précédent</a>
		<?php } else { ?>
			<span class="calendar-disabled">← Mois précédent</span>
		<?php } ?>
		<h2><?= $e($monthLabel) ?></h2>
		<a href="/calendrier?mois=<?= $e($nextMonth) ?>" rel="next">Mois suivant →</a>
	</div>

	<div class="calendar-weekdays" role="row">
		<?php foreach ($weekdays as $weekday) { ?>
			<div class="calendar-weekday" role="columnheader"><?= $e($weekday) ?></div>
		<?php } ?>
	</div>
	<div class="calendar-grid" role="grid" aria-label="Calendrier de <?= $e($monthLabel) ?>">
		<?php foreach ($cells as $cell) { ?>
			<?php if ($cell === null) { ?>
				<div class="calendar-cell calendar-cell--empty" aria-hidden="true"></div>
			<?php } else { ?>
				<div class="calendar-cell<?= $cell['is_today'] ? ' calendar-cell--today' : '' ?>" role="gridcell">
					<time class="calendar-day-number" datetime="<?= $e($cell['date']) ?>"><?= $e($cell['day']) ?></time>
					<?php if ($cell['departures'] !== []) { ?>
						<ul class="calendar-events">
							<?php foreach ($cell['departures'] as $departure) { ?>
								<li>
									<a href="#depart-<?= $e($departure['depart_id']) ?>">
										<time><?= $e(substr($departure['heure'], 0, 5)) ?></time>
										<span><?= $e($departure['ville_depart']) ?> → <?= $e($departure['ville_arrivee']) ?></span>
									</a>
								</li>
							<?php } ?>
						</ul>
					<?php } ?>
				</div>
			<?php } ?>
		<?php } ?>
	</div>

	<section class="calendar-trips" aria-labelledby="trips-heading">
		<h2 id="trips-heading">Trajets à venir en <?= $e($monthLabel) ?></h2>
		<?php if ($departures === []) { ?>
			<p class="empty-state" role="status">Aucun trajet planifié à venir pour ce mois.</p>
		<?php } else { ?>
			<div class="trip-list">
				<?php foreach ($departures as $departure) { ?>
					<article class="trip-card" id="depart-<?= $e($departure['depart_id']) ?>">
						<h3><?= $e($departure['trajet']) ?></h3>
						<dl>
							<dt>Départ</dt>
							<dd><time datetime="<?= $e($departure['date_depart']) ?>"><?= $e($departure['display_date']) ?></time></dd>
							<dt>Véhicule</dt>
							<dd><?= $e($departure['vehicule']) ?> (<?= $e($departure['type_vehicule']) ?>)</dd>
							<dt>Chauffeur</dt>
							<dd><?= $e($departure['chauffeur']) ?><?php if ($departure['telephone_chauffeur'] !== null) { ?> — <?= $e($departure['telephone_chauffeur']) ?><?php } ?></dd>
							<dt>Places disponibles</dt>
							<dd><?= $e($departure['places_libres']) ?> / <?= $e($departure['nb_places']) ?></dd>
							<dt>Prix par place</dt>
							<dd><?= $e(number_format((int) $departure['prix_place'], 0, ',', ' ')) ?> Ar</dd>
						</dl>
						<?php if ((int) $departure['places_libres'] > 0) { ?>
							<?php if ($user !== null) { ?>
								<a href="/reservations/create">Créer une réservation</a>
							<?php } else { ?>
								<a href="/connexion">Connectez-vous pour réserver</a>
							<?php } ?>
						<?php } else { ?>
							<p class="notice">Ce départ est complet.</p>
						<?php } ?>
					</article>
				<?php } ?>
			</div>
		<?php } ?>
	</section>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
