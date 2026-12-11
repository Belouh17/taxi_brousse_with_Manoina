<?php
$title = 'Connexion';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Connexion</h1>
	<?php if ($error !== null) { ?><p class="errors"><?= $e($error) ?></p><?php } ?>
	<form method="post" action="/connexion">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Adresse e-mail <input type="email" name="email" autocomplete="username" required value="<?= $e($email) ?>"></label>
		<label>Mot de passe <input type="password" name="password" autocomplete="current-password" required></label>
		<div class="actions"><button type="submit">Se connecter</button><a href="/inscription">Créer un compte</a><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
