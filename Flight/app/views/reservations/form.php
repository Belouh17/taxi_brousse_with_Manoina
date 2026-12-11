<?php
$title = $mode === 'create' ? 'Ajouter une reservation' : 'Modifier une reservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?>
		<ul class="errors">
			<?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?>
		</ul>
	<?php } ?>
	<?php if ($passagers === [] || $departs === []) { ?>
		<p class="errors">Pour enregistrer une reservation, il faut au moins un passager et un depart planifie.</p>
	<?php } ?>
	<form method="post" action="<?= $e($action) ?>"<?= $mode === 'create' ? ' data-network-resilient' : '' ?>>
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<?php if ($mode === 'create') { ?>
			<input type="hidden" name="submission_key" value="<?= $e($submissionKey) ?>">
			<p class="notice network-status" data-network-status role="status" aria-live="polite" hidden></p>
		<?php } ?>
		<label>Passager
			<select name="passager_id" required>
				<option value="">Choisir un passager</option>
				<?php foreach ($passagers as $passager) { ?>
					<option value="<?= $e($passager['id']) ?>" <?= (string) ($reservation['passager_id'] ?? '') === (string) $passager['id'] ? 'selected' : '' ?>>
						<?= $e($passager['nom'] . ' - ' . $passager['telephone']) ?>
					</option>
				<?php } ?>
			</select>
			<?php $field = 'passager_id'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<fieldset class="reservation-lines" data-reservation-lines>
			<legend>Places reservees</legend>
			<?php
			$lines = isset($reservation['lines']) ? $reservation['lines'] : [[
				'depart_id' => isset($reservation['depart_id']) ? $reservation['depart_id'] : '',
				'numero_place' => isset($reservation['numero_place']) ? $reservation['numero_place'] : '',
				'poids_bagage_kg' => isset($reservation['poids_bagage_kg']) ? $reservation['poids_bagage_kg'] : 0,
			]];
			foreach ($lines as $line) {
			?>
				<div class="reservation-line" data-reservation-line>
					<label>Depart
						<select name="depart_id[]" required>
							<option value="">Choisir un depart</option>
							<?php foreach ($departs as $depart) { ?>
								<option value="<?= $e($depart['id']) ?>" <?= (string) (isset($line['depart_id']) ? $line['depart_id'] : '') === (string) $depart['id'] ? 'selected' : '' ?>>
									<?= $e($depart['ville_depart'] . ' -> ' . $depart['ville_arrivee'] . ' - ' . $depart['date_depart'] . ' - ' . $depart['immatriculation'] . ' - ' . $depart['prix_place'] . ' Ar') ?>
								</option>
							<?php } ?>
						</select>
					</label>
					<label>Numero de place
						<input type="number" name="numero_place[]" min="1" required value="<?= $e(isset($line['numero_place']) ? $line['numero_place'] : '') ?>">
					</label>
					<label>Poids des bagages (kg)
						<input type="number" name="poids_bagage_kg[]" min="0" required value="<?= $e(isset($line['poids_bagage_kg']) ? $line['poids_bagage_kg'] : 0) ?>">
					</label>
					<button type="button" data-remove-line>Retirer cette ligne</button>
				</div>
			<?php
			}
			?>
		</fieldset>
		<p><button type="button" data-add-line>Ajouter une autre ligne</button></p>
		<label>Statut
			<select name="statut" required>
				<?php foreach (['en_attente' => 'En attente', 'payee' => 'Payee', 'annulee' => 'Annulee'] as $value => $label) { ?>
					<option value="<?= $e($value) ?>" <?= ($reservation['status'] ?? $reservation['statut'] ?? 'en_attente') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
				<?php } ?>
			</select>
			<?php $field = 'statut'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions">
			<button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button>
			<a href="/reservations">Annuler</a>
		</div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
