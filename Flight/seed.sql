-- Jeu de données de démonstration pour schema.sql.
-- Les comptes et mots de passe ci-dessous sont réservés au développement local.
-- Administrateur : demo.admin@taxi.test / TaxiAdmin2026!
-- Gestionnaire   : demo.gestionnaire@taxi.test / TaxiManager2026!
-- Utilisateur    : demo.utilisateur@taxi.test / TaxiUser2026!
-- Ce script est réexécutable et ne supprime aucune table ni donnée.

PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT OR IGNORE INTO utilisateur (nom, prenom, email, mot_de_passe_hash, role, email_verified_at)
VALUES
    ('Demo', 'Admin', 'demo.admin@taxi.test',
     '$2y$10$gnEX9w7FQjTkQ/t5YSF3c.7Jmt89cEDPyHRas6Jgciq65m8KKXblm', 'administrateur', datetime('now')),
    ('Demo', 'Gestionnaire', 'demo.gestionnaire@taxi.test',
     '$2y$10$cNN1Q5dksMp1T3CS/tMtUO79tn7A9jF.9Q4CSIJs3UrF/G4ygC2C.', 'gestionnaire', datetime('now')),
    ('Demo', 'Utilisateur', 'demo.utilisateur@taxi.test',
     '$2y$10$8FFY4rlYTWFlswcPM9H55.Sgb0qyFZu6UodcE2mWWteJ12w1UzkSe', 'utilisateur', datetime('now'));

INSERT OR IGNORE INTO passager (nom, telephone, cin)
VALUES
    ('Rakoto Mialy', '0340000001', '101001234567'),
    ('Randria Tiana', '0340000002', '201002345678'),
    ('Andry Hery', '0340000003', NULL);

INSERT OR IGNORE INTO chauffeur (nom, numero_permis, telephone, email, date_embauche, statut)
VALUES
    ('Rabe Jean', 'PERMIS-TEST-001', '0341000001', 'jean.rabe@taxi.test', '2019-04-15', 'actif'),
    ('Rasoanaivo Lova', 'PERMIS-TEST-002', '0341000002', 'lova.rasoanaivo@taxi.test', '2021-08-01', 'actif');

INSERT OR IGNORE INTO type_vehicule (nom)
VALUES ('Minibus'), ('4x4');

INSERT OR IGNORE INTO vehicule
    (type_vehicule_id, immatriculation, marque, modele, annee, nb_places, statut)
SELECT id, '1234 TAA', 'Mercedes-Benz', 'Sprinter', 2020, 18, 'disponible'
FROM type_vehicule
WHERE nom = 'Minibus';

INSERT OR IGNORE INTO vehicule
    (type_vehicule_id, immatriculation, marque, modele, annee, nb_places, statut)
SELECT id, '5678 TBB', 'Toyota', 'Land Cruiser', 2022, 6, 'disponible'
FROM type_vehicule
WHERE nom = '4x4';

INSERT OR IGNORE INTO ligne (ville_depart, ville_arrivee, distance_km)
VALUES
    ('Antananarivo', 'Antsirabe', 170),
    ('Antsirabe', 'Fianarantsoa', 240);

INSERT OR IGNORE INTO depart
    (ligne_id, vehicule_id, chauffeur_id, date_depart, prix_place, frais_bagage_par_kg, statut)
SELECT l.id, v.id, c.id, '2026-12-10 06:30:00', 25000, 2000, 'planifie'
FROM ligne l
JOIN vehicule v ON v.immatriculation = '1234 TAA'
JOIN chauffeur c ON c.numero_permis = 'PERMIS-TEST-001'
WHERE l.ville_depart = 'Antananarivo' AND l.ville_arrivee = 'Antsirabe';

INSERT OR IGNORE INTO depart
    (ligne_id, vehicule_id, chauffeur_id, date_depart, prix_place, frais_bagage_par_kg, statut)
SELECT l.id, v.id, c.id, '2026-12-11 08:00:00', 40000, 2500, 'planifie'
FROM ligne l
JOIN vehicule v ON v.immatriculation = '5678 TBB'
JOIN chauffeur c ON c.numero_permis = 'PERMIS-TEST-002'
WHERE l.ville_depart = 'Antsirabe' AND l.ville_arrivee = 'Fianarantsoa';

INSERT OR IGNORE INTO type_frais (libelle)
VALUES ('Bagage'), ('Service');

INSERT INTO reservation (passager_id, utilisateur_id, statut, date_reservation)
SELECT p.id, u.id, 'en_attente', '2026-12-08 08:15:00'
FROM passager p
JOIN utilisateur u ON u.email = 'demo.utilisateur@taxi.test'
WHERE p.telephone = '0340000001'
  AND NOT EXISTS (
      SELECT 1
      FROM reservation r
      WHERE r.passager_id = p.id
        AND r.utilisateur_id = u.id
        AND r.date_reservation = '2026-12-08 08:15:00'
  );

INSERT INTO reservation (passager_id, utilisateur_id, statut, date_reservation)
SELECT p.id, u.id, 'payee', '2026-12-08 08:20:00'
FROM passager p
JOIN utilisateur u ON u.email = 'demo.gestionnaire@taxi.test'
WHERE p.telephone = '0340000002'
  AND NOT EXISTS (
      SELECT 1
      FROM reservation r
      WHERE r.passager_id = p.id
        AND r.utilisateur_id = u.id
        AND r.date_reservation = '2026-12-08 08:20:00'
  );

INSERT OR IGNORE INTO reservation_place
    (reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
SELECT r.id, d.id, 2, d.prix_place, 2, 'reservee'
FROM reservation r
JOIN passager p ON p.id = r.passager_id AND p.telephone = '0340000001'
JOIN utilisateur u ON u.id = r.utilisateur_id AND u.email = 'demo.utilisateur@taxi.test'
JOIN depart d ON d.date_depart = '2026-12-10 06:30:00'
WHERE r.date_reservation = '2026-12-08 08:15:00'
  AND NOT EXISTS (
      SELECT 1 FROM reservation_place rp
      WHERE rp.reservation_id = r.id AND rp.depart_id = d.id AND rp.numero_place = 2
  );

INSERT OR IGNORE INTO reservation_place
    (reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
SELECT r.id, d.id, 4, d.prix_place, 1, 'reservee'
FROM reservation r
JOIN passager p ON p.id = r.passager_id AND p.telephone = '0340000002'
JOIN utilisateur u ON u.id = r.utilisateur_id AND u.email = 'demo.gestionnaire@taxi.test'
JOIN depart d ON d.date_depart = '2026-12-11 08:00:00'
WHERE r.date_reservation = '2026-12-08 08:20:00'
  AND NOT EXISTS (
      SELECT 1 FROM reservation_place rp
      WHERE rp.reservation_id = r.id AND rp.depart_id = d.id AND rp.numero_place = 4
  );

INSERT INTO frais (reservation_id, type_frais_id, montant, date_frais)
SELECT r.id, tf.id, 4000, '2026-12-08'
FROM reservation r
JOIN passager p ON p.id = r.passager_id AND p.telephone = '0340000001'
JOIN type_frais tf ON tf.libelle = 'Bagage'
WHERE r.date_reservation = '2026-12-08 08:15:00'
  AND NOT EXISTS (
      SELECT 1 FROM frais f
      WHERE f.reservation_id = r.id AND f.type_frais_id = tf.id
        AND f.montant = 4000 AND f.date_frais = '2026-12-08'
  );

INSERT INTO frais (reservation_id, type_frais_id, montant, date_frais)
SELECT r.id, tf.id, 5000, '2026-12-08'
FROM reservation r
JOIN passager p ON p.id = r.passager_id AND p.telephone = '0340000002'
JOIN type_frais tf ON tf.libelle = 'Service'
WHERE r.date_reservation = '2026-12-08 08:20:00'
  AND NOT EXISTS (
      SELECT 1 FROM frais f
      WHERE f.reservation_id = r.id AND f.type_frais_id = tf.id
        AND f.montant = 5000 AND f.date_frais = '2026-12-08'
  );

INSERT INTO paiement (reservation_id, utilisateur_id, montant, mode, date_paiement)
SELECT r.id, u.id, 45000, 'mobile_money', '2026-12-08 09:00:00'
FROM reservation r
JOIN passager p ON p.id = r.passager_id AND p.telephone = '0340000002'
JOIN utilisateur u ON u.email = 'demo.gestionnaire@taxi.test'
WHERE r.date_reservation = '2026-12-08 08:20:00'
  AND NOT EXISTS (
      SELECT 1 FROM paiement pa
      WHERE pa.reservation_id = r.id AND pa.utilisateur_id = u.id
        AND pa.montant = 45000 AND pa.date_paiement = '2026-12-08 09:00:00'
  );

INSERT INTO journal_audit (utilisateur_id, action, nom_table, enregistrement_id, date_action)
SELECT u.id, 'creation_reservation', 'reservation', r.id, '2026-12-08 08:15:00'
FROM utilisateur u
JOIN reservation r ON r.utilisateur_id = u.id
WHERE u.email = 'demo.utilisateur@taxi.test'
  AND r.date_reservation = '2026-12-08 08:15:00'
  AND NOT EXISTS (
      SELECT 1 FROM journal_audit ja
      WHERE ja.utilisateur_id = u.id AND ja.action = 'creation_reservation'
        AND ja.nom_table = 'reservation' AND ja.enregistrement_id = r.id
        AND ja.date_action = '2026-12-08 08:15:00'
  );

COMMIT;

-- Requêtes de démonstration
SELECT * FROM v_calendrier_departs WHERE date_jour = '2026-12-10';
SELECT * FROM v_depart_places ORDER BY depart_id;
SELECT * FROM v_reservation_totaux ORDER BY reservation_id;
