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
| 0 | Préparation | Fait | 2 | 3b61db7 |
| 1 | Isoler le modèle | Fait | 1 | — (déjà isolé dans le dépôt initial) |
| 2 | Première route API v1 | Fait | 8 | 2e2d5e5 |
| 3 | Codes HTTP et erreurs JSON | Fait | 10 | 6b77cce |
| 4 | POST, PUT, DELETE | Fait | 10 | 6a8d140 |
| 5 | Validation et format d'erreur v1 | Fait | 10 | a4d4eaa |
| 6 | Pourquoi versionner (exercice) | Fait | 20 | d1a9c65 |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 0 — Vérification de l'application

```
# Le port 8000 était occupé par une autre copie du projet.
curl -i http://localhost:8001/accueil
# HTTP 200 OK, Content-Type: text/html; charset=UTF-8

curl -i http://localhost:8001/reservations
# HTTP 303 See Other : la page réservations redirige vers la connexion sans session.

curl -i http://localhost:8001/commandes
# HTTP 404 : cette application utilise les réservations, pas l'exemple commandes.

# Branche et tag de départ :
git branch --show-current
# etape-1-webservice
git show-ref --tags v0
# 6662afac4efdee05dfc5f23d0c9982c4e6187b3e refs/tags/v0
```

### Partie 1 — Vérification de l'isolation du modèle

```
# Recherche SQL dans les contrôleurs, routes et vues :
# aucune requête SQL métier trouvée.
# Les requêtes métier sont déjà dans app/models/, dont ReservationModel.
# php -l Flight/app/models/ReservationModel.php
# No syntax errors detected
```

### Partie 2 — `GET /api/v1/reservations`

```
curl -i http://localhost:8001/api/v1/reservations
# Sans session authentifiée : HTTP 401, Content-Type: application/json
{"erreur":"Authentification requise"}

curl -i http://localhost:8001/api/v1/reservations/1
# Sans session authentifiée : HTTP 401, Content-Type: application/json
{"erreur":"Authentification requise"}

# Vérification authentifiée dans une copie temporaire de l'application,
# avec un compte et une réservation de test (aucune donnée réelle utilisée) :
curl -i --cookie 'PHPSESSID=<session de test>' http://localhost:8001/api/v1/reservations
# HTTP 200 OK, Content-Type: application/json ; tableau JSON valide.

curl -i --cookie 'PHPSESSID=<session de test>' http://localhost:8001/api/v1/reservations/1
# HTTP 200 OK, Content-Type: application/json ; objet JSON valide.
```

### Partie 3 — 404 JSON

```
# Dans la copie temporaire de l'application avec une session de test :
curl -i --cookie 'PHPSESSID=<session de test>' \
  http://localhost:8001/api/v1/reservations/99999
# HTTP 404, Content-Type: application/json
{"erreur":"Réservation introuvable"}

curl -i http://localhost:8001/api/v1/inconnu
# HTTP 404, Content-Type: application/json
{"erreur":"Route introuvable"}

curl -i http://localhost:8001/api/v9/reservations
# HTTP 404, Content-Type: application/json
{"erreur":"Route introuvable"}

curl -i http://localhost:8001/route-inexistante
# HTTP 404, Content-Type: text/html; charset=UTF-8
# Le format HTML natif de Flight est conservé hors /api.
```

### Partie 4 — POST / PUT / DELETE

```
# Dans la copie temporaire de l'application avec une session et des données de test :
curl -i -X POST http://localhost:8001/api/v1/reservations \
  -H 'Content-Type: application/json' \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>' \
  -d '{"passager_id":1,"statut":"en_attente","lines":[{"depart_id":1,"numero_place":2,"poids_bagage_kg":0}]}'
# HTTP 201, Content-Type: application/json
# Location: /api/v1/reservations/2

curl -i -X PUT http://localhost:8001/api/v1/reservations/1 \
  -H 'Content-Type: application/json' \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>' \
  -d '{"passager_id":1,"statut":"payee","lines":[{"depart_id":1,"numero_place":1,"poids_bagage_kg":0}]}'
# HTTP 200, Content-Type: application/json ; réservation modifiée.

curl -i -X DELETE http://localhost:8001/api/v1/reservations/2 \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>'
# HTTP 204, aucun corps ; suppression logique par annulation, comme l'interface web.

curl -i -X POST http://localhost:8001/api/v1/reservations \
  -H 'Content-Type: application/json' \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>' \
  -d '{json invalide'
# HTTP 400, Content-Type: application/json
{"erreur":"Corps JSON invalide"}

# PUT /api/v1/reservations/99999 et DELETE /api/v1/reservations/99999 :
# HTTP 404, Content-Type: application/json.
# Une mutation sans jeton CSRF renvoie HTTP 403 JSON.
```

### Partie 5 — Validation (400)

```
# Dans la copie temporaire de l'application avec une session de test :
curl -i -X POST http://localhost:8001/api/v1/reservations \
  -H 'Content-Type: application/json' \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>' \
  -d '{"passager_id":999,"statut":"en_attente","lines":[{"depart_id":1,"numero_place":2,"poids_bagage_kg":0}]}'
# HTTP 400, Content-Type: application/json
{"erreur":"passager_id : Veuillez choisir un passager existant."}

curl -i -X PUT http://localhost:8001/api/v1/reservations/1 \
  -H 'Content-Type: application/json' \
  -H 'X-CSRF-Token: <jeton CSRF de test>' \
  --cookie 'PHPSESSID=<session de test>' \
  -d '{"passager_id":999,"statut":"en_attente","lines":[{"depart_id":1,"numero_place":1,"poids_bagage_kg":0}]}'
# HTTP 400, même format d'erreur simple que pour POST.

# Le formulaire HTML avec passager_id=999 affiche la même erreur de validation
# et conserve son code HTTP 422.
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
| 1 | Ajouter le champ `email` | Compatible | Les clients v1 qui ne connaissent pas ce champ peuvent continuer à lire les champs existants. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui lisent `date_cmd` ne trouveront plus ce champ. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type de `montant` change et casse les clients qui attendent un nombre. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les requêtes existantes sans filtre gardent leur comportement. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Les clients qui attendent un tableau à la racine ne pourront plus parcourir la réponse. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients qui attendent un 200 et un tableau vide en l'absence de résultats traiteront la réponse comme une erreur. |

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
| 3 | Le gestionnaire 404 global de Flight sert aussi les pages HTML. | Le gestionnaire renvoie du JSON uniquement pour `/api` et délègue les autres chemins au 404 HTML natif. |
| 4 | L'API utilise la session cookie de l'application et la suppression est logique. | Les mutations vérifient le jeton CSRF; DELETE annule la réservation via `ReservationModel`, comme l'interface web. |
| 5 | Le formulaire et l'API utilisent des formats différents pour les lignes de réservation. | `ReservationModel::valider()` accepte les lignes du formulaire et le JSON API; contrôleur web et API partagent les mêmes règles. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0–1 | Copilot | Préparer le TP et vérifier l'isolation du modèle. | Adaptée à l'application taxi-brousse déjà organisée en modèles. | Vérification de branche/tag, `curl` sur `/accueil`, recherche SQL et `php -l`. |
| 2 | Copilot | Créer et vérifier les routes GET de l'API v1. | Adaptée de `commandes` vers `reservations`; authentification et filtrage conservés. | `php -l`, `git diff --check`, `curl` sans session (401 JSON) puis dans une copie isolée avec données de test (200 JSON liste et élément). |
| 3 | Copilot | Ajouter les erreurs JSON de l'API sans modifier les erreurs HTML. | Utilisée avec un helper commun et délégation au 404 natif hors `/api`. | `php -l`, `git diff --check`, `curl` : ressource absente et route/version API inconnue (404 JSON), route HTML inconnue (404 HTML), liste v1 (200 JSON). |
| 4 | Copilot | Ajouter POST, PUT et DELETE pour les réservations. | Adaptée au modèle métier : DELETE annule au lieu d'effacer définitivement; jeton CSRF ajouté pour les sessions cookie. | Tests isolés par `curl` : POST 201 + Location, PUT 200, DELETE 204 sans corps, erreurs 400/403/404. |
| 5 | Copilot | Partager la validation du formulaire et de l'API v1. | La logique existante du formulaire est déplacée dans `ReservationModel::valider()` et réutilisée par les deux contrôleurs. | `php -l`, tests isolés API POST/PUT 400 et formulaire HTML 422 avec le même message de champ. |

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


