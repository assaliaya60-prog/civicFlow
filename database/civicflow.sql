
CREATE DATABASE IF NOT EXISTS civicflow_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE civicflow_db;

-- 1. UTILISATEURS
CREATE TABLE utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    telephone VARCHAR(30) DEFAULT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('declarant', 'agent', 'administrateur')
        NOT NULL DEFAULT 'declarant',
    photo_profil VARCHAR(255) DEFAULT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CATEGORIES
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    icone VARCHAR(80) DEFAULT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 3. SERVICES
CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. SIGNALEMENTS
CREATE TABLE signalements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NOT NULL UNIQUE,
    utilisateur_id INT UNSIGNED NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED DEFAULT NULL,
    agent_id INT UNSIGNED DEFAULT NULL,
    titre VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    quartier VARCHAR(120) NOT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    photo_resolution VARCHAR(255) DEFAULT NULL,
    statut ENUM(
        'recu',
        'valide',
        'en_cours',
        'resolu',
        'rejete'
    ) NOT NULL DEFAULT 'recu',
    motif_rejet TEXT DEFAULT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_sig_utilisateur
        FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id),

    CONSTRAINT fk_sig_categorie
        FOREIGN KEY (categorie_id)
        REFERENCES categories(id),

    CONSTRAINT fk_sig_service
        FOREIGN KEY (service_id)
        REFERENCES services(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_sig_agent
        FOREIGN KEY (agent_id)
        REFERENCES utilisateurs(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. COMMENTAIRES
CREATE TABLE commentaires (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    signalement_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    contenu TEXT NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (signalement_id)
        REFERENCES signalements(id) ON DELETE CASCADE,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

-- 6. NOTIFICATIONS
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    signalement_id INT UNSIGNED DEFAULT NULL,
    titre VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,

    FOREIGN KEY (signalement_id)
        REFERENCES signalements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. HISTORIQUE DES STATUTS
CREATE TABLE historique_statuts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    signalement_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    ancien_statut VARCHAR(30) DEFAULT NULL,
    nouveau_statut VARCHAR(30) NOT NULL,
    commentaire TEXT DEFAULT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (signalement_id)
        REFERENCES signalements(id) ON DELETE CASCADE,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

-- CATEGORIES DE BASE
INSERT INTO categories (nom, description, icone) VALUES
('Voirie', 'Routes et trottoirs endommages', 'road'),
('Eclairage public', 'Lampadaires et eclairage', 'lightbulb'),
('Dechets', 'Collecte et problemes de proprete', 'trash'),
('Espaces verts', 'Parcs et espaces verts', 'tree'),
('Assainissement', 'Eaux usees et canalisations', 'droplet'),
('Signalisation', 'Panneaux et signalisation routiere', 'signpost'),
('Autre', 'Autres problemes urbains', 'circle-help');

-- SERVICES MUNICIPAUX DE BASE
INSERT INTO services (nom, description) VALUES
('Service Voirie', 'Entretien des routes, trottoirs et chaussées.'),
('Éclairage public', 'Maintenance des lampadaires et de l’éclairage public.'),
('Propreté et déchets', 'Collecte des déchets et propreté des espaces publics.'),
('Espaces verts', 'Entretien des parcs, jardins et espaces verts.'),
('Assainissement', 'Réseaux d’assainissement et évacuation des eaux.'),
('Signalisation routière', 'Panneaux, marquages et équipements routiers.'),
('Autres services municipaux', 'Demandes relevant d’un autre service municipal.');

-- Compte Agent de démonstration pour le développement local uniquement.
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif) VALUES
('Agent', 'CivicFlow', 'agent@civicflow.test',
 '$2y$10$mNah/sxE50aHMeHSWyIRP.OMiWicUDmZlpFMn7w0rwAeZQNb5HSnm',
 'agent', 1);

-- Compte administrateur de démonstration pour le développement local uniquement.
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif) VALUES
('Admin', 'CivicFlow', 'admin@civicflow.test',
 '$2y$10$9b57LgBJ03KZck3lP/.oneAJ0uOHt58eXB.jU6.akCNgeKN1d/W2m',
 'administrateur', 1);
