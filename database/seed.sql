-- Donnees de test REFUGE (MariaDB), a charger apres schema.sql :
--   mariadb -u refuge_user -p refuge_db < database/seed.sql
--
-- ATTENTION : ce script vide toutes les tables avant insertion.
-- Reserve au developpement local, ne jamais l'executer sur la base de production du VPS.
--
-- Comptes de test (meme mot de passe pour tous, uniquement en local) : RefugeTest2026
--   admin@refuge.test           ADMIN
--   agent.herault@refuge.test   AGENT
--   agent.gard@refuge.test      AGENT
--   citoyen.grabels@exemple.test CITOYEN
--   citoyen.lunel@exemple.test   CITOYEN
--
-- Les dates sont relatives a NOW() pour que la "derniere mise a jour" reste credible a chaque rechargement.
-- Geometries en GeoJSON (ordre [longitude, latitude], compatible Leaflet L.geoJSON).

USE refuge_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE COUVRIR;
TRUNCATE TABLE SURVEILLER_COMMUNE;
TRUNCATE TABLE HISTORIQUE_MAJ;
TRUNCATE TABLE ALERTE;
TRUNCATE TABLE ZONE_GEOGRAPHIQUE;
TRUNCATE TABLE CENTRE_HEBERGEMENT;
TRUNCATE TABLE INCIDENT;
TRUNCATE TABLE UTILISATEUR;
TRUNCATE TABLE COMMUNE;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. COMMUNES (codes INSEE officiels)

INSERT INTO COMMUNE (id_commune, code_insee, nom, code_postal) VALUES
    (1, '34172', 'Montpellier', '34000'),
    (2, '34057', 'Castelnau-le-Lez', '34170'),
    (3, '34145', 'Lunel', '34400'),
    (4, '30189', 'Nîmes', '30000'),
    (5, '13001', 'Aix-en-Provence', '13100'),
    (6, '34116', 'Grabels', '34790'),
    (7, '34255', 'Saint-Gély-du-Fesc', '34980'),
    (8, '34129', 'Lattes', '34970'),
    (9, '34198', 'Pérols', '34470'),
    (10, '34154', 'Mauguio', '34130');

-- 2. UTILISATEURS (empreintes bcrypt generees avec password_hash)

INSERT INTO UTILISATEUR (id_utilisateur, email, mot_de_passe_hash, role, date_creation) VALUES
    (1, 'admin@refuge.test', '$2y$12$960wTu9pL8J6esaFWunJMu5ZVtWY8EBpzvYQ0edc0nKzeMsU9p05W', 'ADMIN', NOW() - INTERVAL 30 DAY),
    (2, 'agent.herault@refuge.test', '$2y$12$Ao9lEaFbjg7yxYrU8fiK/uDPyJniFRT4IaAHcQsNXplSyccBdWF6W', 'AGENT', NOW() - INTERVAL 20 DAY),
    (3, 'agent.gard@refuge.test', '$2y$12$qjf4r6nIOqbPWmgNJjIYqO8cy2nLi3X.hK5iT3VcIJE4ycTyABuZ6', 'AGENT', NOW() - INTERVAL 18 DAY),
    (4, 'citoyen.grabels@exemple.test', '$2y$12$nU2cIIXmsLbfePIoxSeKCOhFGoOnTr4WkfDz7fSrzPulc2l3pqTZa', 'CITOYEN', NOW() - INTERVAL 5 DAY),
    (5, 'citoyen.lunel@exemple.test', '$2y$12$r.izs0UDHwpZzPUGDX1BZemSyNdf6KTkvgboHQD6tplI.iBLSXcPy', 'CITOYEN', NOW() - INTERVAL 2 DAY);

-- 3. INCIDENTS

INSERT INTO INCIDENT (id_incident, reference, type_incident, gravite, description, date_debut, statut) VALUES
    (1, 'INC-2026-001', 'Incendie de forêt', 'ELEVE',
        'Départ de feu actif au nord du massif des Garrigues, vent de nord-ouest à 40 km/h. Progression vers Grabels.',
        NOW() - INTERVAL 3 HOUR, 'EN_COURS'),
    (2, 'INC-2026-002', 'Feu industriel', 'MOYEN',
        'Incendie d''un entrepôt dans la zone d''activités Nord de Lunel. Panache de fumée, confinement préventif levé.',
        NOW() - INTERVAL 1 DAY, 'MAITRISE'),
    (3, 'INC-2026-003', 'Feu de végétation', 'FAIBLE',
        'Feu de broussailles en bordure de la route de Sauve, éteint par les sapeurs-pompiers.',
        NOW() - INTERVAL 6 DAY, 'CLOS'),
    (4, 'INC-2026-004', 'Incendie de forêt', 'CRITIQUE',
        'Reprise de feu signalée près de Saint-Gély-du-Fesc. Moyens aériens engagés.',
        NOW() - INTERVAL 40 MINUTE, 'SIGNALE');

-- 4. CENTRES D'HEBERGEMENT

INSERT INTO CENTRE_HEBERGEMENT
    (id_centre, nom, adresse, latitude, longitude, capacite_max, places_disponibles, statut,
     acces_pmr, accueil_animaux, sanitaires, restauration, date_derniere_maj, id_commune) VALUES
    (1, 'Gymnase Municipal Sud', '12 avenue des Sports', 43.610769, 3.876716, 250, 142, 'OUVERT', 1, 1, 1, 1, NOW() - INTERVAL 12 MINUTE, 1),
    (2, 'Complexe Sportif de la Mosson', '45 rue de l''Europe', 43.621900, 3.812400, 200, 84, 'OUVERT', 1, 0, 1, 1, NOW() - INTERVAL 25 MINUTE, 1),
    (3, 'Salle Polyvalente Jean Moulin', '4 rue de la République', 43.836699, 4.360054, 120, 0, 'COMPLET', 1, 0, 1, 1, NOW() - INTERVAL 50 MINUTE, 4),
    (4, 'Halle des Sports de Castelnau', '18 chemin du Roc', 43.636500, 3.901200, 150, 63, 'OUVERT', 1, 1, 1, 0, NOW() - INTERVAL 35 MINUTE, 2),
    (5, 'Espace Jacques Brel', '7 avenue de la Gare', 43.674400, 4.135300, 110, 48, 'OUVERT', 0, 1, 1, 1, NOW() - INTERVAL 1 HOUR, 3),
    (6, 'École Primaire Les Garrigues', '8 chemin des Pins', 43.529742, 5.447427, 180, 95, 'OUVERT', 0, 1, 0, 0, NOW() - INTERVAL 30 MINUTE, 5),
    (7, 'Salle des Fêtes de Grabels', '1 place Jean Jaurès', 43.648300, 3.798900, 90, 0, 'FERME', 1, 0, 1, 0, NOW() - INTERVAL 2 HOUR, 6),
    (8, 'Gymnase Georges Brassens', '15 avenue de Montpellier', 43.596800, 3.920100, 160, 120, 'OUVERT', 1, 0, 1, 1, NOW() - INTERVAL 20 MINUTE, 8),
    (9, 'Palais des Sports de Pérols', '210 avenue de Palavas', 43.564900, 3.954700, 300, 271, 'OUVERT', 1, 1, 1, 1, NOW() - INTERVAL 15 MINUTE, 9),
    (10, 'Maison des Associations de Mauguio', '2 rue du Port', 43.616600, 4.008300, 70, 70, 'FERME', 0, 0, 1, 0, NOW() - INTERVAL 1 DAY, 10);

-- 5. ZONES GEOGRAPHIQUES (rattachees aux incidents)

INSERT INTO ZONE_GEOGRAPHIQUE (id_zone, nom_zone, type_zone, geometrie, id_incident) VALUES
    (1, 'Foyer massif des Garrigues', 'Foyer',
        '{"type":"Polygon","coordinates":[[[3.775,43.668],[3.792,43.672],[3.801,43.663],[3.788,43.656],[3.774,43.659],[3.775,43.668]]]}', 1),
    (2, 'Périmètre d''évacuation Grabels Nord', 'Évacuation',
        '{"type":"Polygon","coordinates":[[[3.760,43.675],[3.815,43.680],[3.825,43.652],[3.790,43.640],[3.755,43.650],[3.760,43.675]]]}', 1),
    (3, 'Périmètre de sécurité Garrigues', 'Sécurité',
        '{"type":"Polygon","coordinates":[[[3.740,43.690],[3.840,43.695],[3.850,43.640],[3.780,43.625],[3.735,43.645],[3.740,43.690]]]}', 1),
    (4, 'Zone de confinement ZA Lunel Nord', 'Confinement',
        '{"type":"Polygon","coordinates":[[[4.120,43.690],[4.150,43.692],[4.152,43.678],[4.122,43.676],[4.120,43.690]]]}', 2),
    (5, 'Bord de route de Sauve', 'Foyer',
        '{"type":"Point","coordinates":[4.330,43.860]}', 3),
    (6, 'Foyer Saint-Gély Est', 'Foyer',
        '{"type":"Polygon","coordinates":[[[3.810,43.700],[3.825,43.703],[3.830,43.694],[3.815,43.690],[3.810,43.700]]]}', 4);

-- 6. COUVRIR (communes concernees par chaque zone)

INSERT INTO COUVRIR (id_commune, id_zone) VALUES
    (6, 1),
    (6, 2), (1, 2),
    (6, 3), (1, 3), (7, 3),
    (3, 4),
    (4, 5),
    (7, 6);

-- 7. ALERTES

INSERT INTO ALERTE (id_alerte, titre, message, type_alerte, date_emission, id_zone, id_incident) VALUES
    (1, 'Évacuation immédiate Grabels Nord',
        'Les habitants du périmètre Grabels Nord doivent évacuer immédiatement. Rejoignez le Complexe Sportif de la Mosson ou le Gymnase Municipal Sud.',
        'CONSIGNE_OFFICIELLE', NOW() - INTERVAL 2 HOUR, 2, 1),
    (2, 'Vigilance incendie secteur Garrigues',
        'Évitez les zones boisées et suivez les consignes des secours. Plusieurs centres sont ouverts.',
        'ALERTE', NOW() - INTERVAL 150 MINUTE, 3, 1),
    (3, 'Fermeture de la route de Ganges',
        'La RD986 est fermée entre Montpellier et Saint-Gély-du-Fesc. Privilégiez les itinéraires de délestage.',
        'RECOMMANDATION', NOW() - INTERVAL 90 MINUTE, 3, 1),
    (4, 'Levée du confinement ZA Lunel Nord',
        'Le feu est maîtrisé. Le confinement est levé, aérez vos logements.',
        'INFORMATION', NOW() - INTERVAL 18 HOUR, 4, 2),
    (5, 'Nouveau départ de feu à Saint-Gély-du-Fesc',
        'Restez à l''écart du secteur Est de la commune et tenez-vous prêts à évacuer.',
        'ALERTE', NOW() - INTERVAL 30 MINUTE, 6, 4),
    (6, 'Épisode de vent fort',
        'Météo-France annonce des rafales jusqu''à 70 km/h. Aucun brûlage ne doit être effectué.',
        'INFORMATION', NOW() - INTERVAL 5 HOUR, NULL, NULL);

-- 8. HISTORIQUE DES MISES A JOUR

INSERT INTO HISTORIQUE_MAJ (date_action, type_action, ancienne_valeur, nouvelle_valeur, id_utilisateur, id_centre) VALUES
    (NOW() - INTERVAL 3 HOUR, 'MODIF_STATUT', 'FERME', 'OUVERT', 2, 1),
    (NOW() - INTERVAL 12 MINUTE, 'MODIF_PLACES', '180', '142', 2, 1),
    (NOW() - INTERVAL 25 MINUTE, 'MODIF_PLACES', '120', '84', 2, 2),
    (NOW() - INTERVAL 50 MINUTE, 'MODIF_PLACES', '8', '0', 3, 3),
    (NOW() - INTERVAL 50 MINUTE, 'MODIF_STATUT', 'OUVERT', 'COMPLET', 3, 3),
    (NOW() - INTERVAL 2 HOUR, 'MODIF_STATUT', 'OUVERT', 'FERME', 2, 7),
    (NOW() - INTERVAL 35 MINUTE, 'MODIF_SERVICES',
        'acces_pmr=1;accueil_animaux=0;sanitaires=1;restauration=0',
        'acces_pmr=1;accueil_animaux=1;sanitaires=1;restauration=0', 2, 4);

-- 9. SURVEILLANCE DE COMMUNES PAR LES CITOYENS

INSERT INTO SURVEILLER_COMMUNE (id_commune, id_utilisateur) VALUES
    (6, 4), (1, 4),
    (3, 5);
