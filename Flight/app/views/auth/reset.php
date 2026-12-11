<?php
$title = 'Nouveau mot de passe';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Choisir un nouveau mot de passe</h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<?php if ($token !== '') { ?>
		<form method="post" action="/reinitialiser-mot-de-passe/<?= $e($token) ?>">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<label>Nouveau mot de passe
				<input type="password" name="password" minlength="8" maxlength="255" required>
			</label>
			<label>Confirmation
				<input type="password" name="password_confirmation" minlength="8" maxlength="255" required>
			</label>
			<button type="submit">Réinitialiser</button>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
