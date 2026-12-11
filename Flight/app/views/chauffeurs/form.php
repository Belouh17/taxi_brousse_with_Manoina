<?php
$title = $mode === 'create' ? 'Ajouter un chauffeur' : 'Modifier un chauffeur';
require __DIR__ . '/_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?>
		<ul class="errors">
			<?php foreach ($errors as $error) { ?>
				<li><?= $e($error) ?></li>
			<?php } ?>
		</ul>
	<?php } ?>

	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>
			Nom complet
			<input type="text" name="name" maxlength="100" required value="<?= $e($chauffeur['name'] ?? '') ?>">
			<?php $field = 'name'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>
			Numéro de permis
			<input type="text" name="license_number" maxlength="50" required value="<?= $e($chauffeur['license_number'] ?? '') ?>">
			<?php $field = 'license_number'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>
			Téléphone
			<input type="tel" name="phone_number" maxlength="15" value="<?= $e($chauffeur['phone_number'] ?? '') ?>">
			<?php $field = 'phone_number'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>
			E-mail
			<input type="email" name="email" maxlength="100" value="<?= $e($chauffeur['email'] ?? '') ?>">
			<?php $field = 'email'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>
			Date d’embauche
			<input type="date" name="hire_date" required value="<?= $e($chauffeur['hire_date'] ?? '') ?>">
			<?php $field = 'hire_date'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>
			Statut
			<select name="status" required>
				<option value="actif" <?= ($chauffeur['status'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
				<option value="en_conge" <?= ($chauffeur['status'] ?? '') === 'en_conge' ? 'selected' : '' ?>>En congé</option>
				<option value="suspendu" <?= ($chauffeur['status'] ?? '') === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
				<option value="parti" <?= ($chauffeur['status'] ?? '') === 'parti' ? 'selected' : '' ?>>Parti</option>
			</select>
			<?php $field = 'status'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions">
			<button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer les modifications' ?></button>
			<a href="/chauffeurs">Annuler</a>
		</div>
	</form>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
