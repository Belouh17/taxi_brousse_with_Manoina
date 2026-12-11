-- =====================================================================
-- Projet Taxi-Brousse : schéma SQLite (version corrigée et optimisée)
-- Montants en Ariary (entiers), dates en texte ISO 8601.
-- Utilisation : sqlite3 database.sqlite < schema.sql
-- À CHAQUE connexion PDO : $db->exec('PRAGMA foreign_keys = ON');
-- =====================================================================

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS historique_statut_reservation;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS verification_email;
DROP TABLE IF EXISTS reinitialisation_mot_de_passe;
DROP VIEW  IF EXISTS v_calendrier_departs;
DROP VIEW  IF EXISTS v_depart_places;
DROP VIEW  IF EXISTS v_reservation_totaux;
DROP TRIGGER IF EXISTS trg_place_dans_capacite;
DROP TABLE IF EXISTS journal_audit;
DROP TABLE IF EXISTS paiement;
DROP TABLE IF EXISTS frais;
DROP TABLE IF EXISTS type_frais;
DROP TABLE IF EXISTS reservation_place;
DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS depart;
DROP TABLE IF EXISTS ligne;
DROP TABLE IF EXISTS vehicule;
DROP TABLE IF EXISTS type_vehicule;
DROP TABLE IF EXISTS chauffeur;
DROP TABLE IF EXISTS passager;
DROP TABLE IF EXISTS user_preference;
DROP TABLE IF EXISTS utilisateur;

-- ---------------------------------------------------------------------
-- UTILISATEUR : comptes de l'application. Remplace les anciennes tables
-- "utilisateur" + "login" (deux tables pour la même chose, sans lien).
-- Le rôle "visiteur" n'existe pas en base (personne non connectée).
-- ---------------------------------------------------------------------
CREATE TABLE utilisateur (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    nom                TEXT NOT NULL CHECK (length(nom) BETWEEN 2 AND 100),
    prenom             TEXT NOT NULL CHECK (length(prenom) BETWEEN 2 AND 100),
    email              TEXT NOT NULL UNIQUE,
    mot_de_passe_hash  TEXT NOT NULL,
    role               TEXT NOT NULL DEFAULT 'utilisateur'
                       CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif              INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    email_verified_at  TEXT,
    email_pending      TEXT,
    date_creation      TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE user_preference (
    utilisateur_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE reinitialisation_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expire_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE verification_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL,
    expire_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT,
    entite_id INTEGER,
    details TEXT,
    adresse_ip TEXT,
    date_action TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE historique_statut_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- PASSAGER : le client qui réserve (manquait dans la version initiale).
-- Suppression logique via date_suppression.
-- ---------------------------------------------------------------------
CREATE TABLE passager (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nom              TEXT NOT NULL CHECK (length(nom) BETWEEN 2 AND 100),
    telephone        TEXT NOT NULL UNIQUE,
    cin              TEXT,
    date_creation    TEXT NOT NULL DEFAULT (datetime('now')),
    date_suppression TEXT                      -- NULL = actif
);

-- ---------------------------------------------------------------------
-- CHAUFFEUR
-- ---------------------------------------------------------------------
CREATE TABLE chauffeur (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nom             TEXT NOT NULL CHECK (length(nom) BETWEEN 2 AND 100),
    numero_permis   TEXT NOT NULL UNIQUE,
    telephone       TEXT,
    email           TEXT,
    date_embauche   TEXT NOT NULL,
    statut          TEXT NOT NULL DEFAULT 'actif'
                    CHECK (statut IN ('actif', 'en_conge', 'suspendu', 'parti'))
);

-- ---------------------------------------------------------------------
-- TYPE_VEHICULE : taxi-brousse, minibus, 4x4...
-- ---------------------------------------------------------------------
CREATE TABLE type_vehicule (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- VEHICULE : le chauffeur n'est plus fixé ici (un chauffeur peut conduire
-- plusieurs véhicules) : l'affectation se fait par départ, dans "depart".
-- nb_places = capacité, indispensable pour contrôler les places réservées.
-- ---------------------------------------------------------------------
CREATE TABLE vehicule (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    type_vehicule_id INTEGER NOT NULL,
    immatriculation  TEXT NOT NULL UNIQUE,
    marque           TEXT NOT NULL,
    modele           TEXT NOT NULL,
    annee            INTEGER NOT NULL CHECK (annee BETWEEN 1980 AND 2100),
    nb_places        INTEGER NOT NULL CHECK (nb_places BETWEEN 1 AND 60),
    statut           TEXT NOT NULL DEFAULT 'disponible'
                     CHECK (statut IN ('disponible', 'en_service', 'en_panne', 'retire')),
    FOREIGN KEY (type_vehicule_id) REFERENCES type_vehicule(id) ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- LIGNE : trajet type (ville de départ -> ville d'arrivée)
-- ---------------------------------------------------------------------
CREATE TABLE ligne (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    ville_depart   TEXT NOT NULL,
    ville_arrivee  TEXT NOT NULL,
    distance_km    INTEGER CHECK (distance_km IS NULL OR distance_km > 0),
    CHECK (ville_depart <> ville_arrivee),
    UNIQUE (ville_depart, ville_arrivee)
);

-- ---------------------------------------------------------------------
-- DEPART : un voyage programmé (ligne + date + véhicule + chauffeur).
-- Les tarifs sont ici : prix de la place et frais de bagage au kilo.
-- ---------------------------------------------------------------------
CREATE TABLE depart (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    ligne_id            INTEGER NOT NULL,
    vehicule_id         INTEGER NOT NULL,
    chauffeur_id        INTEGER NOT NULL,
    date_depart         TEXT NOT NULL,
    prix_place          INTEGER NOT NULL CHECK (prix_place >= 0),
    frais_bagage_par_kg INTEGER NOT NULL DEFAULT 0 CHECK (frais_bagage_par_kg >= 0),
    statut              TEXT NOT NULL DEFAULT 'planifie'
                        CHECK (statut IN ('planifie', 'parti', 'termine', 'annule')),
    FOREIGN KEY (ligne_id)     REFERENCES ligne(id)     ON DELETE RESTRICT,
    FOREIGN KEY (vehicule_id)  REFERENCES vehicule(id)  ON DELETE RESTRICT,
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeur(id) ON DELETE RESTRICT,
    UNIQUE (vehicule_id,  date_depart),        -- un véhicule ne part pas deux fois en même temps
    UNIQUE (chauffeur_id, date_depart)         -- un chauffeur non plus
);

-- ---------------------------------------------------------------------
-- RESERVATION : le dossier d'un passager (équivalent de Order).
-- Le total n'est pas stocké : il se calcule (vue v_reservation_totaux).
-- ---------------------------------------------------------------------
CREATE TABLE reservation (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    passager_id       INTEGER NOT NULL,
    utilisateur_id    INTEGER NOT NULL,        -- employé qui a saisi
    submission_key    TEXT,
    statut            TEXT NOT NULL DEFAULT 'en_attente'
                      CHECK (statut IN ('en_attente', 'payee', 'annulee')),
    date_reservation  TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (passager_id)    REFERENCES passager(id)    ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- RESERVATION_PLACE : une place précise sur un départ (équivalent de
-- OrderLine). Le prix est figé au moment de la réservation.
-- ---------------------------------------------------------------------
CREATE TABLE reservation_place (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id  INTEGER NOT NULL,
    depart_id       INTEGER NOT NULL,
    numero_place    INTEGER NOT NULL CHECK (numero_place >= 1),
    prix_place      INTEGER NOT NULL CHECK (prix_place >= 0),
    poids_bagage_kg INTEGER NOT NULL DEFAULT 0 CHECK (poids_bagage_kg >= 0),
    statut          TEXT NOT NULL DEFAULT 'reservee'
                    CHECK (statut IN ('reservee', 'annulee')),
    FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
    FOREIGN KEY (depart_id)      REFERENCES depart(id)      ON DELETE RESTRICT
);

-- Une même place ne peut pas être réservée deux fois sur un même départ
-- (une place annulée redevient libre).
CREATE UNIQUE INDEX ux_depart_place_active
    ON reservation_place (depart_id, numero_place)
    WHERE statut = 'reservee';

-- Le numéro de place ne peut pas dépasser la capacité du véhicule.
CREATE TRIGGER trg_place_dans_capacite
BEFORE INSERT ON reservation_place
WHEN NEW.numero_place > (SELECT v.nb_places
                         FROM depart d JOIN vehicule v ON v.id = d.vehicule_id
                         WHERE d.id = NEW.depart_id)
BEGIN
    SELECT RAISE(ABORT, 'Numéro de place supérieur à la capacité du véhicule');
END;

-- ---------------------------------------------------------------------
-- TYPE_FRAIS + FRAIS : remplace "frais_placement". Un seul montant par
-- ligne, avec un type (place, bagage, service...), pour pouvoir ajouter
-- d'autres frais sans changer le schéma.
-- ---------------------------------------------------------------------
CREATE TABLE type_frais (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle  TEXT NOT NULL UNIQUE
);

CREATE TABLE frais (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id  INTEGER NOT NULL,
    type_frais_id   INTEGER NOT NULL,
    montant         INTEGER NOT NULL CHECK (montant >= 0),
    date_frais      TEXT NOT NULL DEFAULT (date('now')),
    FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
    FOREIGN KEY (type_frais_id)  REFERENCES type_frais(id)  ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- PAIEMENT : ce qui a été réellement encaissé (peut être en plusieurs fois)
-- ---------------------------------------------------------------------
CREATE TABLE paiement (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id  INTEGER NOT NULL,
    utilisateur_id  INTEGER NOT NULL,          -- employé qui encaisse
    montant         INTEGER NOT NULL CHECK (montant > 0),
    mode            TEXT NOT NULL DEFAULT 'especes'
                    CHECK (mode IN ('especes', 'mobile_money', 'autre')),
    date_paiement   TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- JOURNAL_AUDIT : journal des actions (niveau 3, optionnel)
-- ---------------------------------------------------------------------
CREATE TABLE journal_audit (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER,
    action          TEXT NOT NULL,             -- ex : 'creation_reservation'
    nom_table       TEXT,
    enregistrement_id INTEGER,
    date_action     TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- VUES utiles pour le tableau de bord et les listes
-- ---------------------------------------------------------------------
-- Places libres par départ
CREATE VIEW v_depart_places AS
SELECT d.id AS depart_id,
       v.nb_places,
       (SELECT COUNT(*) FROM reservation_place rp
         WHERE rp.depart_id = d.id AND rp.statut = 'reservee') AS places_reservees,
       v.nb_places - (SELECT COUNT(*) FROM reservation_place rp
         WHERE rp.depart_id = d.id AND rp.statut = 'reservee') AS places_libres
FROM depart d
JOIN vehicule v ON v.id = d.vehicule_id;

-- Calendrier des départs : date, heure, véhicule, chauffeur, trajet et places
-- Exemples :
--   SELECT * FROM v_calendrier_departs WHERE date_jour = '2026-12-10';
--   SELECT * FROM v_calendrier_departs WHERE immatriculation = '1234 TAA';
--   SELECT * FROM v_calendrier_departs WHERE chauffeur LIKE '%Randria%';
CREATE VIEW v_calendrier_departs AS
SELECT d.id                                AS depart_id,
       date(d.date_depart)                 AS date_jour,
       time(d.date_depart)                 AS heure,
       d.date_depart,
       v.id                                AS vehicule_id,
       v.immatriculation,
       v.marque || ' ' || v.modele         AS vehicule,
       tv.nom                              AS type_vehicule,
       c.id                                AS chauffeur_id,
       c.nom                               AS chauffeur,
       c.telephone                         AS telephone_chauffeur,
       l.ville_depart,
       l.ville_arrivee,
       l.ville_depart || ' → ' || l.ville_arrivee AS trajet,
       l.distance_km,
       d.prix_place,
       d.statut,
       vp.nb_places,
       vp.places_reservees,
       vp.places_libres
FROM depart d
JOIN vehicule      v  ON v.id  = d.vehicule_id
JOIN type_vehicule tv ON tv.id = v.type_vehicule_id
JOIN chauffeur     c  ON c.id  = d.chauffeur_id
JOIN ligne         l  ON l.id  = d.ligne_id
JOIN v_depart_places vp ON vp.depart_id = d.id
ORDER BY d.date_depart;

-- Total des frais, total payé et reste à payer par réservation
CREATE VIEW v_reservation_totaux AS
SELECT r.id AS reservation_id,
       COALESCE((SELECT SUM(f.montant) FROM frais f WHERE f.reservation_id = r.id), 0) AS total_frais,
       COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.reservation_id = r.id), 0) AS total_paye,
       COALESCE((SELECT SUM(f.montant) FROM frais f WHERE f.reservation_id = r.id), 0)
     - COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.reservation_id = r.id), 0) AS reste_a_payer
FROM reservation r;

-- ---------------------------------------------------------------------
-- INDEX pour les listes, filtres et recherches
-- (les UNIQUE et clés primaires ont déjà leur index)
-- ---------------------------------------------------------------------
CREATE INDEX idx_passager_nom           ON passager (nom);
CREATE INDEX idx_vehicule_statut        ON vehicule (statut);
CREATE INDEX idx_depart_date            ON depart (date_depart);
CREATE INDEX idx_depart_ligne           ON depart (ligne_id);
CREATE INDEX idx_reservation_passager   ON reservation (passager_id);
CREATE INDEX idx_reservation_statut     ON reservation (statut);
CREATE UNIQUE INDEX ux_reservation_submission_key ON reservation (submission_key);
CREATE INDEX idx_place_reservation      ON reservation_place (reservation_id);
CREATE INDEX idx_frais_reservation      ON frais (reservation_id);
CREATE INDEX idx_paiement_reservation   ON paiement (reservation_id);