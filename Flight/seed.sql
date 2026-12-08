-- Tous les départs d'un jour
SELECT * FROM v_calendrier_departs WHERE date_jour = '2026-12-10';

-- Le planning d'un véhicule
SELECT * FROM v_calendrier_departs WHERE immatriculation = '1234 TAA';

-- Le planning d'un chauffeur
SELECT * FROM v_calendrier_departs WHERE chauffeur LIKE '%Randria%';

-- Les départs de la semaine
SELECT * FROM v_calendrier_departs
WHERE date_jour BETWEEN '2026-12-08' AND '2026-12-14';