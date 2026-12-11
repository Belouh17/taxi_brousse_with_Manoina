<?php
$title = 'Supprimer une catégorie';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer « <?= $e($type['nom']) ?> » ?</h1>
	<?php if ($blocked) { ?>
		<p class="errors">Cette catégorie est liée à des véhicules. La suppression est bloquée.</p>
	<?php } else { ?>
		<form method="post" action="/types-vehicules/<?= $e($type['id']) ?>/delete">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/types-vehicules">Annuler</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
