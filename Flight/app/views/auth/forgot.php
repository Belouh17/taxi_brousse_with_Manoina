<?php
$title = 'Mot de passe oublié';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réinitialiser le mot de passe</h1>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="/mot-de-passe-oublie">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Adresse e-mail
			<input type="email" name="email" maxlength="254" required value="<?= $e($email) ?>">
		</label>
		<button type="submit">Envoyer le lien</button>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
