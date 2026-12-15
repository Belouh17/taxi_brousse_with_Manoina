# TP Webservices REST avec versions — guide étape par étape

**Dépôt du TP :** https://github.com/Belouh17/tp_dec_2026.git  
**Consignes détaillées :** [`webservice/TP-Webservice-Versions.md`](webservice/TP-Webservice-Versions.md)  
**Fichier de suivi à remplir :** [`webservice/Suivi-TP-Webservice.md`](webservice/Suivi-TP-Webservice.md)

Le but est d'ajouter une API REST JSON en FlightPHP, puis une version 2 sans casser les clients de la version 1. Le modèle et les règles de validation doivent être partagés entre les pages HTML et l'API. Les exemples utilisent `commandes` : remplacez cette ressource par celle de votre application si nécessaire.

## 1. Préparer l'environnement

1. Vérifiez que PHP 8+, Composer, SQLite et `curl` sont disponibles.
2. Si vous n'avez pas encore téléchargé le dépôt, faites-le dans le dossier où vous gardez vos projets :

   ```bash
   git clone https://github.com/Belouh17/tp_dec_2026.git
   cd tp_dec_2026
   ```

3. Repérez la racine du dépôt Git (le dossier contenant `.git`) : les commandes Git des étapes suivantes doivent être lancées depuis cette racine. Le squelette FlightPHP fourni ici se trouve dans `Flight/`. Démarrez-le depuis ce dossier :

   ```bash
   cd Flight
   composer start
   ```

   L'application doit être accessible sur `http://localhost:8000`. Laissez le serveur tourner dans ce terminal.
4. Dans un autre terminal, placez-vous à la racine du dépôt Git et créez une branche et un tag de départ :

   ```bash
   git checkout -b etape-1-webservice
   git tag v0
   ```

5. Configurez SQLite dans l'application, puis créez la table correspondant à votre ressource. Le fichier [`schema.sql`](schema.sql) donne l'exemple de la table `commandes`.
6. Vérifiez que les pages HTML existantes fonctionnent. Pour l'exemple du TP :

   ```bash
   curl -i http://localhost:8000/commandes
   ```

   Si cette page n'existe pas encore dans votre application, mettez d'abord en place ou adaptez la page de départ avant de poursuivre : le TP suppose une application web existante.

## 2. Isoler l'accès aux données (partie 1)

1. Créez `app/models/CommandeModel.php` (ou le dossier de modèles équivalent dans votre projet).
2. Déplacez dans ce modèle les opérations SQL : lister, trouver, créer, modifier et supprimer.
3. Utilisez des requêtes préparées pour les valeurs reçues.
4. Faites appeler le modèle par les routes et formulaires HTML existants. Ne mettez ni SQL dans les routes/contrôleurs, ni HTML dans le modèle.
5. Testez à nouveau les pages : elles doivent fonctionner comme avant et partager ce modèle avec l'API.
6. Remplissez la ligne de la partie 1 dans le fichier de suivi, puis validez :

   ```bash
   git add .
   git commit -m "refactor: extraction du modèle Commande"
   ```

## 3. Créer l'API v1 en lecture (parties 2 et 3)

1. Créez `app/api/routes.php` et chargez ce fichier depuis le point d'entrée de l'application.
2. Déclarez le groupe `/api/v1` et les routes `GET /commandes` et `GET /commandes/@id`.
3. Créez `CommandeControllerV1` : il appelle `CommandeModel` et renvoie du JSON avec FlightPHP.
4. Testez la liste :

   ```bash
   curl -i http://localhost:8000/api/v1/commandes
   ```

   Vérifiez le statut `200`, le type `application/json` et un corps JSON valide.
5. Pour une commande absente, renvoyez `404` avec un message JSON. Configurez aussi les routes inconnues sous `/api` pour renvoyer du JSON plutôt qu'une page HTML.
6. Vérifiez les deux cas d'erreur :

   ```bash
   curl -i http://localhost:8000/api/v1/commandes/99999
   curl -i http://localhost:8000/api/v1/inconnu
   ```

7. Notez les commandes et résultats dans le suivi, puis faites un commit pour la lecture v1 et un autre pour les erreurs JSON :

   ```bash
   git add .
   git commit -m "feat(api): GET /api/v1/commandes"
   git add .
   git commit -m "feat(api): réponses d'erreur JSON"
   ```

## 4. Ajouter les opérations d'écriture (partie 4)

1. Ajoutez les routes v1 suivantes :
   - `POST /api/v1/commandes` : créer, répondre `201` et ajouter l'en-tête `Location`.
   - `PUT /api/v1/commandes/@id` : modifier, répondre `200` ou `404`.
   - `DELETE /api/v1/commandes/@id` : supprimer, répondre `204` sans corps ou `404`.
2. Lisez le corps brut de la requête et décodez le JSON. Si le JSON est invalide, répondez `400`.
3. Testez les opérations (adaptez l'identifiant au résultat de votre création) :

   ```bash
   curl -i -X POST http://localhost:8000/api/v1/commandes \
     -H "Content-Type: application/json" \
     -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'

   curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
     -H "Content-Type: application/json" \
     -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'

   curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
   ```

4. Rechargez la page HTML et vérifiez que les modifications de l'API y apparaissent.
5. Complétez le suivi et validez :

   ```bash
   git add .
   git commit -m "feat(api): création, modification, suppression"
   ```

## 5. Partager la validation (partie 5)

1. Ajoutez au modèle une méthode `valider()` qui vérifie les champs obligatoires, le montant, le statut autorisé et la date au format `AAAA-MM-JJ`.
2. Appelez cette méthode depuis les routes `POST` et `PUT`, ainsi que depuis le formulaire HTML.
3. En cas d'erreur v1, répondez `400` avec le format simple imposé, par exemple `{"erreur":"montant : entier positif attendu"}`.
4. Vérifiez un envoi invalide :

   ```bash
   curl -i -X POST http://localhost:8000/api/v1/commandes \
     -H "Content-Type: application/json" \
     -d '{"client":"","montant":-5}'
   ```

5. Notez la preuve dans le suivi et faites le commit :

   ```bash
   git add .
   git commit -m "feat(api): validation partagée"
   ```

## 6. Comprendre la compatibilité (partie 6)

1. Dans le fichier de suivi, classez les six changements proposés comme **compatibles** ou **cassants**.
2. Justifiez chaque réponse en une phrase. Un changement est cassant si un client v1 peut cesser de fonctionner sans modifier son code.
3. Rappelez-vous que le TP utilise le versionnement dans l'URL : `/api/v1` et `/api/v2`.

## 7. Créer la version 2 sans changer la v1 (partie 7)

1. Avant de modifier le modèle, créez `tests/v1.sh`. Il doit effectuer au moins six appels `curl` couvrant la liste, un élément, une erreur `404`, une création et une validation invalide. Enregistrez les réponses de référence.
2. Rendez la méthode de liste du modèle compatible avec les appels existants et ajoutez les options facultatives de filtre `statut`, de limite et de décalage. Ajoutez aussi le comptage des résultats.
3. Créez un présentateur v1 et appliquez-le au contrôleur v1 sans changer un seul octet de ses réponses JSON.
4. Créez un présentateur v2 qui transforme les données brutes :
   - enveloppe la liste dans `data` et ajoute `meta` ;
   - renomme `date_cmd` en `date_commande` ;
   - représente `montant` par `{ "valeur": ..., "devise": "MGA" }`.
5. Créez `CommandeControllerV2` et les routes sous `/api/v2`. Ajoutez la pagination `?page=1&limite=10`, le filtre facultatif `?statut=payee` et le format d'erreur détaillé avec `code`, `message` et `champs`.
6. Testez la pagination, le filtre et les réponses v2 :

   ```bash
   curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
   ```

7. Relancez `tests/v1.sh` après les modifications et comparez les corps JSON avec les réponses de référence. Corrigez toute différence : la v1 doit rester identique.
8. Répondez aux questions de réflexion dans le suivi, puis faites le commit :

   ```bash
   git add .
   git commit -m "feat(api): version 2"
   ```

## 8. Annoncer la dépréciation de la v1 (partie 8)

1. Créez un middleware qui ajoute aux réponses v1 les en-têtes `Deprecation`, `Sunset` et `Link`.
2. Appliquez-le au groupe de routes `/api/v1` uniquement.
3. Vérifiez les en-têtes :

   ```bash
   curl -i http://localhost:8000/api/v1/commandes
   ```

4. Vérifiez aussi que `/api/v9/commandes` renvoie un `404` JSON. Relancez le test v1 : comparez les corps, car les en-têtes ont changé.
5. Complétez le suivi et faites le commit :

   ```bash
   git add .
   git commit -m "feat(api): dépréciation de la v1"
   ```

## 9. Documenter et livrer (partie 9 et livrables)

1. Créez `docs/API.md` avec les routes, verbes, descriptions, codes HTTP et exemples `curl` accompagnés de leurs réponses.
2. Ajoutez un tableau comparant v1 et v2, le calendrier de dépréciation/retrait et un conseil de migration v1 vers v2 en cinq lignes maximum.
3. Terminez et relisez `webservice/Suivi-TP-Webservice.md` : statuts, temps, commits, preuves `curl`, exercice de compatibilité, réponses aux questions, difficultés, usage de l'IA et répartition du travail.
4. Vérifiez que le dépôt contient le code, `docs/API.md`, `tests/v1.sh`, `tests/v2.sh` et le suivi rempli.
5. Créez le commit de documentation puis le tag final demandé :

   ```bash
   git add .
   git commit -m "docs(api): documenter les versions"
   git tag v1.0-api
   ```

## 10. Vérification finale

- Les pages HTML et les deux versions de l'API utilisent le même modèle.
- Les réponses v1 sont inchangées depuis l'ajout de la v2.
- Les codes HTTP et les formats d'erreur sont conformes au TP.
- Les en-têtes de dépréciation apparaissent sur la v1, pas sur la v2.
- Les scripts v1 et v2, la documentation API et le fichier de suivi sont présents.
- La branche `etape-1-webservice` et les tags `v0` et `v1.0-api` existent.

La partie 10 du document de consignes est facultative (découverte de l'API, en-tête de version, OpenAPI/Swagger ou tests automatisés supplémentaires).
