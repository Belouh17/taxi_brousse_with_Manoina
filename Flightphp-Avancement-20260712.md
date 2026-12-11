# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | belouh17 |
| ETU 1 (numéro étudiant du membre 1) | ETU003991 |
| Membre 2 (nom, prénom) | Manoina |
| ETU 2 (numéro étudiant du membre 2) | ETU004035 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse |
| Nom du projet | Taxi-Brousse |
| Adresse du dépôt Git | https://github.com/Belouh17/taxi_brousse_with_Manoina.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | Terminer |
| 2 | Environnement installé | À faire | Terminer |
| 3 | Premier « Hello » avec Flight | À faire | Terminer |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | Terminer |
| 5 | Modèle de données et base SQLite | À faire | En Cours |
| 6 | Première entité de bout en bout (clients) | À faire | En cours |
| 7 | Authentification et rôles | À faire | En cours |
| 8 | Maquettes et retours visuels | À faire | En cours |
| 9 | Jalon de fin de séance | À faire | En cours |

---

## Étape 1 : Organisation du binôme

- [ ] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [ ] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Manoina : .gitignore, règles de branches et de commits. belouh17 : vérification de l'accès au dépôt pour les deux membres. Contexte (taxi-brousse) et nom du projet décidés ensemble

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [ ] PHP installé (version : PHP 8.5.7)
- [ ] Composer installé (version : …)
- [ ] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [ ] FlightPHP installé
- [ ] Une première route répond dans le navigateur
- [ ] Choix de départ : minimal / squelette (barrer la mention inutile)
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP à l'adresse saisie, Flight compare la méthode et l'URL de la requête aux routes déclarées avec Flight::route('GET /trajets', ...), Cette fonction prépare la réponse (texte, page HTML ou données lues dans la base SQLite) et Flight la renvoie au navigateur, qui l'affiche.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [ ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter la liste des trajets | Oui | Oui | Oui | Oui |

Action | Visiteur   | Utilisateur	| Gestionnaire	| Administrateur |
|---|---|---|---|---|
Consulter la liste des trajets (départs, places libres) |	Oui |	Oui |	Oui | Oui
|---|---|---|---|---|
S'inscrire, se connecter, se déconnecter |	Oui |	Oui |	Oui | Oui |
|---|---|---|---|---|
Modifier son profil et son mot de passe |	Non |	Oui |	Oui |	Oui |
|---|---|---|---|---|
Créer et modifier un passager (client) |	Non |	Oui |	Oui |	Oui |
|---|---|---|---|---|
Créer une réservation (choix des places, frais) |	Non |	Oui |	Oui |	Oui|
|---|---|---|---|---|
Annuler une réservation |	Non |	Oui (les siennes) |	Oui (toutes) |	Oui (toutes)
|---|---|---|---|---|
Supprimer un passager |	Non |	Non	 | Oui |	Oui|
|---|---|---|---|---|
Gérer les véhicules (ajout, modification, état) |	Non |	Non |	Oui |	Oui|
|---|---|---|---|---|
Gérer les trajets et les tarifs / frais |	Non |	Non |	Oui |	Oui |
|---|---|---|---|---|
Consulter le tableau de bord |	Non |	Non |	Oui |	Oui |
|---|---|---|---|---|
Gérer les comptes et attribuer les rôles |	Non |	Non |	Non |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [ ] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [ ] Base SQLite créée à partir des scripts
- [ ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Fond graphique original en SVG sur le thème des routes, avec halos flous animés et panneaux translucides. Bleu profond et bleu vif pour la navigation et les actions, rouge pour les erreurs et suppressions, noir pour le texte, jaune pour les accents. Police système, cartes arrondies, tableaux lisibles et navigation responsive. Animations discrètes d'apparition et de survol, désactivées pour les préférences de réduction des mouvements.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
