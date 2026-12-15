# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 2 | |
| 1 | Isoler le modèle | Fait | 1 | |
| 2 | Première route API v1 | En cours | 5 | |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/reservations`

```
curl -i http://localhost:8001/api/v1/reservations
# Sans session authentifiée : HTTP 401, Content-Type: application/json
{"erreur":"Authentification requise"}

curl -i http://localhost:8001/api/v1/reservations/1
# Sans session authentifiée : HTTP 401, Content-Type: application/json
{"erreur":"Authentification requise"}
```

### Partie 3 — 404 JSON

```
(commande + réponse)
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

La méthode `ReservationModel::all()` renvoie une liste vide, sérialisée en `[]`, qui est un JSON valide. L'accès exige une session authentifiée; la réponse 200 avec les données doit être vérifiée avec une session active.

**Partie 2 — Quelles données sont identiques entre la page et la réponse JSON, et lesquelles diffèrent ?**

Les deux utilisent `ReservationModel`; l'API renvoie les données du modèle en JSON, tandis que la page ajoute le HTML, les formulaires et la pagination de l'interface.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | Les réservations sont protégées par authentification. | L'API répond 401 JSON sans session et conserve le filtrage par propriétaire pour les utilisateurs. |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0–1 | Copilot | Préparer le TP et vérifier l'isolation du modèle. | Adaptée à l'application taxi-brousse déjà organisée en modèles. | Lecture du code, recherche SQL et `php -l`. |
| 2 | Copilot | Créer les routes GET de l'API v1. | Adaptée de `commandes` vers `reservations`; authentification et filtrage conservés. | `php -l`, `git diff --check`, `curl` sans session (401 JSON); succès authentifié à vérifier. |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

L'exemple `commandes` ne correspondait pas au domaine de l'application; il a été remplacé par `reservations`. Les routes API n'ont pas été rendues publiques, car les pages existantes protègent déjà ces données par authentification.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


