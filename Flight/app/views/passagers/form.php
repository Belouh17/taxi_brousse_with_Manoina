<?php
$title = $mode === 'create' ? 'Ajouter un passager' : 'Modifier un passager';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Nom complet <input type="text" name="nom" minlength="2" maxlength="100" required value="<?= $e($passager['nom'] ?? '') ?>"></label>
		<label>Téléphone <input type="tel" name="telephone" maxlength="30" required value="<?= $e($passager['telephone'] ?? '') ?>"></label>
		<label>CIN (facultatif) <input type="text" name="cin" maxlength="50" value="<?= $e($passager['cin'] ?? '') ?>"></label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/passagers">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
