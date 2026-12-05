-- Script de creation de la base de donnees REFUGE (MariaDB / InnoDB)
-- Conforme au document .docs/SAE_BUT2_REFUGE_BDD_EQUIPE_20 (1).pdf

CREATE DATABASE IF NOT EXISTS refuge_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE refuge_db;

-- 1. TABLES MERES (sans cles etrangeres)

CREATE TABLE IF NOT EXISTS COMMUNE (
    id_commune INT(11) NOT NULL AUTO_INCREMENT,
    code_insee VARCHAR(10) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    code_postal VARCHAR(5) NOT NULL,
    PRIMARY KEY (id_commune),
    CONSTRAINT uq_commune_insee UNIQUE (code_insee),
    INDEX idx_commune_cp (code_postal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS UTILISATEUR (
    id_utilisateur INT(11) NOT NULL AUTO_INCREMENT,
    email VARCHAR(150) NOT NULL,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    role ENUM('CITOYEN', 'AGENT', 'ADMIN') NOT NULL DEFAULT 'CITOYEN',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_utilisateur),
    CONSTRAINT uq_utilisateur_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS INCIDENT (
    id_incident INT(11) NOT NULL AUTO_INCREMENT,
    reference VARCHAR(50) NOT NULL,
    type_incident VARCHAR(100) NOT NULL,
    gravite ENUM('FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE') NOT NULL,
    description TEXT NULL,
    date_debut DATETIME NOT NULL,
    statut ENUM('SIGNALE', 'EN_COURS', 'MAITRISE', 'CLOS') NOT NULL DEFAULT 'EN_COURS',
    PRIMARY KEY (id_incident),
    CONSTRAINT uq_incident_reference UNIQUE (reference),
    INDEX idx_incident_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABLES FILLES (avec cles etrangeres)

CREATE TABLE IF NOT EXISTS CENTRE_HEBERGEMENT (
    id_centre INT(11) NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    capacite_max INT(11) NOT NULL,
    places_disponibles INT(11) NOT NULL,
    statut ENUM('OUVERT', 'FERME', 'COMPLET') NOT NULL DEFAULT 'FERME',
    acces_pmr TINYINT(1) NOT NULL DEFAULT 0,
    accueil_animaux TINYINT(1) NOT NULL DEFAULT 0,
    sanitaires TINYINT(1) NOT NULL DEFAULT 1,
    restauration TINYINT(1) NOT NULL DEFAULT 0,
    date_derniere_maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_commune INT(11) NOT NULL,
    PRIMARY KEY (id_centre),
    CONSTRAINT chk_centre_capacite CHECK (capacite_max > 0),
    CONSTRAINT chk_centre_places CHECK (places_disponibles >= 0 AND places_disponibles <= capacite_max),
    CONSTRAINT fk_centre_commune
        FOREIGN KEY (id_commune) REFERENCES COMMUNE(id_commune)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_centre_commune (id_commune),
    INDEX idx_centre_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ZONE_GEOGRAPHIQUE (
    id_zone INT(11) NOT NULL AUTO_INCREMENT,
    nom_zone VARCHAR(100) NOT NULL,
    type_zone VARCHAR(50) NOT NULL,
    geometrie LONGTEXT NOT NULL,
    id_incident INT(11) NOT NULL,
    PRIMARY KEY (id_zone),
    CONSTRAINT fk_zone_incident
        FOREIGN KEY (id_incident) REFERENCES INCIDENT(id_incident)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_zone_incident (id_incident)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ALERTE (
    id_alerte INT(11) NOT NULL AUTO_INCREMENT,
    titre VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type_alerte ENUM('INFORMATION', 'RECOMMANDATION', 'ALERTE', 'CONSIGNE_OFFICIELLE') NOT NULL,
    date_emission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_zone INT(11) NULL,
    id_incident INT(11) NULL,
    PRIMARY KEY (id_alerte),
    CONSTRAINT fk_alerte_zone
        FOREIGN KEY (id_zone) REFERENCES ZONE_GEOGRAPHIQUE(id_zone)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_alerte_incident
        FOREIGN KEY (id_incident) REFERENCES INCIDENT(id_incident)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_alerte_date (date_emission)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS HISTORIQUE_MAJ (
    id_historique INT(11) NOT NULL AUTO_INCREMENT,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type_action VARCHAR(50) NOT NULL,
    ancienne_valeur VARCHAR(255) NULL,
    nouvelle_valeur VARCHAR(255) NOT NULL,
    id_utilisateur INT(11) NOT NULL,
    id_centre INT(11) NOT NULL,
    PRIMARY KEY (id_historique),
    CONSTRAINT fk_hist_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_hist_centre
        FOREIGN KEY (id_centre) REFERENCES CENTRE_HEBERGEMENT(id_centre)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_hist_centre_date (id_centre, date_action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABLES DE LIAISON (associations N-N)

CREATE TABLE IF NOT EXISTS SURVEILLER_COMMUNE (
    id_commune INT(11) NOT NULL,
    id_utilisateur INT(11) NOT NULL,
    PRIMARY KEY (id_commune, id_utilisateur),
    CONSTRAINT fk_surv_commune
        FOREIGN KEY (id_commune) REFERENCES COMMUNE(id_commune)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_surv_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS COUVRIR (
    id_commune INT(11) NOT NULL,
    id_zone INT(11) NOT NULL,
    PRIMARY KEY (id_commune, id_zone),
    CONSTRAINT fk_couvrir_commune
        FOREIGN KEY (id_commune) REFERENCES COMMUNE(id_commune)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_couvrir_zone
        FOREIGN KEY (id_zone) REFERENCES ZONE_GEOGRAPHIQUE(id_zone)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
