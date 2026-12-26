-- =====================================================================
-- BiblioUniv : structure de la base + données de test
-- MySQL 5.7+ / MariaDB 10.3+
--
-- ATTENTION : ce script supprime et recrée les tables BiblioUniv.
--
-- Comptes de test :
--   Administrateur : admin@bibliouniv.test       / Admin@2026
--   Étudiants      : amina.test@bibliouniv.test  / Etudiant@2026
--                    (même mot de passe pour tous les étudiants)
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS bibliouniv
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliouniv;

-- Suppression dans l'ordre inverse des dépendances (clés étrangères)
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS emprunts;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS livres;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;

-- ---------------------------------------------------------------------
-- 1. STRUCTURE
-- ---------------------------------------------------------------------

CREATE TABLE utilisateurs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom              VARCHAR(80)  NOT NULL,
  prenom           VARCHAR(80)  NOT NULL,
  matricule        VARCHAR(30)  NULL,            -- NULL pour l'administrateur
  groupe           VARCHAR(20)  NULL,
  email            VARCHAR(150) NOT NULL,
  mot_de_passe     VARCHAR(255) NOT NULL,        -- résultat de password_hash()
  role             ENUM('etudiant','admin') NOT NULL DEFAULT 'etudiant',
  actif            TINYINT(1)   NOT NULL DEFAULT 1,
  date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_utilisateurs_email (email),
  UNIQUE KEY uq_utilisateurs_matricule (matricule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(100) NOT NULL,
  description TEXT NULL,
  UNIQUE KEY uq_categories_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RESTRICT : impossible de supprimer une catégorie qui contient des livres
CREATE TABLE livres (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre          VARCHAR(200) NOT NULL,
  auteur         VARCHAR(150) NOT NULL,
  editeur        VARCHAR(120) NULL,
  annee          SMALLINT UNSIGNED NULL,         -- pas YEAR : ce type commence en 1901
  isbn           VARCHAR(20)  NOT NULL,
  resume         TEXT NULL,
  couverture     VARCHAR(255) NULL,              -- nom du fichier dans assets/uploads/
  nb_exemplaires INT UNSIGNED NOT NULL DEFAULT 1,
  nb_disponibles INT UNSIGNED NOT NULL DEFAULT 1,
  categorie_id   INT UNSIGNED NOT NULL,
  date_ajout     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_livres_isbn (isbn),
  KEY idx_livres_titre (titre),
  KEY idx_livres_auteur (auteur),
  CONSTRAINT chk_livres_stock CHECK (nb_disponibles <= nb_exemplaires),
  CONSTRAINT fk_livres_categorie FOREIGN KEY (categorie_id)
    REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RESTRICT : un livre déjà réservé ou emprunté ne peut pas être supprimé,
-- afin de conserver l'historique
CREATE TABLE reservations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id   INT UNSIGNED NOT NULL,
  livre_id         INT UNSIGNED NOT NULL,
  date_reservation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut           ENUM('en_attente','validee','refusee','annulee')
                   NOT NULL DEFAULT 'en_attente',
  KEY idx_reservations_statut (statut),
  CONSTRAINT fk_reservations_utilisateur FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateurs(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_reservations_livre FOREIGN KEY (livre_id)
    REFERENCES livres(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE emprunts (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id        INT UNSIGNED NOT NULL,
  livre_id              INT UNSIGNED NOT NULL,
  date_emprunt          DATE NOT NULL,
  date_retour_prevue    DATE NOT NULL,           -- date_emprunt + 14 jours
  date_retour_effective DATE NULL,               -- NULL tant que le livre n'est pas rendu
  statut                ENUM('en_cours','rendu','en_retard')
                        NOT NULL DEFAULT 'en_cours',
  KEY idx_emprunts_statut (statut),
  CONSTRAINT fk_emprunts_utilisateur FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateurs(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_emprunts_livre FOREIGN KEY (livre_id)
    REFERENCES livres(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(120) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  sujet      VARCHAR(200) NOT NULL,
  message    TEXT NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lu         TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. DONNÉES DE TEST (personnes et ISBN fictifs)
-- ---------------------------------------------------------------------

-- id 1 : admin ; id 2 à 6 : étudiants actifs ; id 7 : compte désactivé
INSERT INTO utilisateurs
  (id, nom, prenom, matricule, groupe, email, mot_de_passe, role, actif, date_inscription) VALUES
(1, 'Bibliothécaire', 'Admin', NULL, NULL, 'admin@bibliouniv.test',
 '$2y$10$51cKlKYe.JxOF299QYWRmOX/MJ13956v8pXGDdjUTaJpYccqgLVYC', 'admin', 1, NOW() - INTERVAL 200 DAY),
(2, 'Test', 'Amina', 'TEST0001', 'G1', 'amina.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 1, NOW() - INTERVAL 180 DAY),
(3, 'Test', 'Yacine', 'TEST0002', 'G1', 'yacine.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 1, NOW() - INTERVAL 175 DAY),
(4, 'Test', 'Sara', 'TEST0003', 'G2', 'sara.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 1, NOW() - INTERVAL 170 DAY),
(5, 'Test', 'Karim', 'TEST0004', 'G2', 'karim.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 1, NOW() - INTERVAL 165 DAY),
(6, 'Test', 'Lina', 'TEST0005', 'G3', 'lina.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 1, NOW() - INTERVAL 160 DAY),
(7, 'Test', 'Nadir', 'TEST0006', 'G3', 'nadir.test@bibliouniv.test',
 '$2y$10$A0v.z78Jml3HruLlX9o8dOEFOMvfdPzpXHhZFil0ItXrhS5oeTiHi', 'etudiant', 0, NOW() - INTERVAL 155 DAY);

INSERT INTO categories (id, nom, description) VALUES
(1, 'Informatique',        'Programmation, algorithmes, réseaux et systèmes.'),
(2, 'Mathématiques',       'Analyse, algèbre et calcul.'),
(3, 'Sciences',            'Physique, astronomie et biologie.'),
(4, 'Littérature',         'Romans classiques et contemporains.'),
(5, 'Histoire et société', 'Essais, histoire et économie.');

-- nb_disponibles est recalculé plus bas à partir des emprunts non rendus
INSERT INTO livres
  (id, titre, auteur, editeur, annee, isbn, resume, nb_exemplaires, nb_disponibles, categorie_id, date_ajout) VALUES
(1,  'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'TEST-ISBN-0001', 'Principes et bonnes pratiques pour écrire un code lisible et facile à maintenir.', 3, 3, 1, NOW() - INTERVAL 150 DAY),
(2,  'Introduction to Algorithms', 'Thomas H. Cormen et al.', 'MIT Press', 2009, 'TEST-ISBN-0002', 'Ouvrage de référence sur la conception et l''analyse des algorithmes.', 4, 4, 1, NOW() - INTERVAL 148 DAY),
(3,  'Design Patterns', 'Erich Gamma et al.', 'Addison-Wesley', 1994, 'TEST-ISBN-0003', 'Catalogue de solutions réutilisables en conception orientée objet.', 2, 2, 1, NOW() - INTERVAL 146 DAY),
(4,  'The C Programming Language', 'Brian W. Kernighan, Dennis M. Ritchie', 'Prentice Hall', 1988, 'TEST-ISBN-0004', 'Présentation concise du langage C par deux de ses pionniers.', 1, 1, 1, NOW() - INTERVAL 144 DAY),
(5,  'Computer Networks', 'Andrew S. Tanenbaum, David J. Wetherall', 'Pearson', 2010, 'TEST-ISBN-0005', 'Les réseaux expliqués couche par couche, du support physique aux applications.', 3, 3, 1, NOW() - INTERVAL 142 DAY),
(6,  'Operating System Concepts', 'Abraham Silberschatz et al.', 'Wiley', 2018, 'TEST-ISBN-0006', 'Processus, mémoire, fichiers et sécurité des systèmes d''exploitation.', 2, 2, 1, NOW() - INTERVAL 140 DAY),
(7,  'Principles of Mathematical Analysis', 'Walter Rudin', 'McGraw-Hill', 1976, 'TEST-ISBN-0007', 'Un cours rigoureux d''analyse réelle.', 2, 2, 2, NOW() - INTERVAL 120 DAY),
(8,  'Introduction to Linear Algebra', 'Gilbert Strang', 'Wellesley-Cambridge Press', 2016, 'TEST-ISBN-0008', 'Vecteurs, matrices et espaces vectoriels, avec leurs applications.', 3, 3, 2, NOW() - INTERVAL 118 DAY),
(9,  'Calculus', 'Michael Spivak', 'Publish or Perish', 2008, 'TEST-ISBN-0009', 'Le calcul différentiel et intégral présenté avec ses démonstrations.', 2, 2, 2, NOW() - INTERVAL 116 DAY),
(10, 'A Brief History of Time', 'Stephen Hawking', 'Bantam Books', 1988, 'TEST-ISBN-0010', 'Une introduction grand public à la cosmologie, du Big Bang aux trous noirs.', 2, 2, 3, NOW() - INTERVAL 100 DAY),
(11, 'Cosmos', 'Carl Sagan', 'Random House', 1980, 'TEST-ISBN-0011', 'Un voyage à travers l''Univers et l''histoire des sciences.', 2, 2, 3, NOW() - INTERVAL 98 DAY),
(12, 'On the Origin of Species', 'Charles Darwin', 'John Murray', 1859, 'TEST-ISBN-0012', 'L''ouvrage fondateur de la théorie de l''évolution par sélection naturelle.', 1, 1, 3, NOW() - INTERVAL 96 DAY),
(13, 'Nedjma', 'Kateb Yacine', 'Éditions du Seuil', 1956, 'TEST-ISBN-0013', 'Quatre jeunes hommes sont liés par leur amour pour Nedjma, dans l''Algérie coloniale.', 3, 3, 4, NOW() - INTERVAL 80 DAY),
(14, 'La Grande Maison', 'Mohammed Dib', 'Éditions du Seuil', 1952, 'TEST-ISBN-0014', 'Le quotidien du jeune Omar dans une maison collective de Tlemcen.', 2, 2, 4, NOW() - INTERVAL 78 DAY),
(15, 'Le Fils du pauvre', 'Mouloud Feraoun', 'Éditions du Seuil', 1954, 'TEST-ISBN-0015', 'L''enfance et la scolarité d''un garçon dans un village de Kabylie.', 2, 2, 4, NOW() - INTERVAL 30 DAY),
(16, 'L''Étranger', 'Albert Camus', 'Gallimard', 1942, 'TEST-ISBN-0016', 'Meursault, employé à Alger, est jugé après avoir commis un meurtre.', 3, 3, 4, NOW() - INTERVAL 25 DAY),
(17, 'Les Misérables', 'Victor Hugo', 'A. Lacroix, Verboeckhoven et Cie', 1862, 'TEST-ISBN-0017', 'Le parcours de Jean Valjean, ancien forçat en quête de rédemption.', 2, 2, 4, NOW() - INTERVAL 20 DAY),
(18, 'Les Damnés de la terre', 'Frantz Fanon', 'François Maspero', 1961, 'TEST-ISBN-0018', 'Un essai majeur sur la colonisation et la décolonisation.', 2, 2, 5, NOW() - INTERVAL 15 DAY),
(19, 'Discours sur le colonialisme', 'Aimé Césaire', 'Présence Africaine', 1955, 'TEST-ISBN-0019', 'Un réquisitoire contre le système colonial.', 1, 1, 5, NOW() - INTERVAL 10 DAY),
(20, 'Le Capital au XXIe siècle', 'Thomas Piketty', 'Éditions du Seuil', 2013, 'TEST-ISBN-0020', 'Une étude de l''évolution des revenus et des patrimoines sur le long terme.', 2, 2, 5, NOW() - INTERVAL 5 DAY);

-- Dates relatives au jour de l'import : les retards restent toujours des retards
INSERT INTO emprunts
  (utilisateur_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective, statut) VALUES
-- En retard (Amina et Yacine : toute nouvelle réservation doit être refusée)
(2, 1,  CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 16 DAY, NULL, 'en_retard'),
(3, 4,  CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 6 DAY,  NULL, 'en_retard'),
-- En cours
(4, 2,  CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 9 DAY,  NULL, 'en_cours'),
(4, 13, CURDATE() - INTERVAL 3 DAY,  CURDATE() + INTERVAL 11 DAY, NULL, 'en_cours'),
(5, 10, CURDATE() - INTERVAL 8 DAY,  CURDATE() + INTERVAL 6 DAY,  NULL, 'en_cours'),
-- Rendus (historique et graphique)
(2, 5,  CURDATE() - INTERVAL 130 DAY, CURDATE() - INTERVAL 116 DAY, CURDATE() - INTERVAL 118 DAY, 'rendu'),
(3, 7,  CURDATE() - INTERVAL 105 DAY, CURDATE() - INTERVAL 91 DAY,  CURDATE() - INTERVAL 92 DAY,  'rendu'),
(4, 11, CURDATE() - INTERVAL 85 DAY,  CURDATE() - INTERVAL 71 DAY,  CURDATE() - INTERVAL 75 DAY,  'rendu'),
(5, 14, CURDATE() - INTERVAL 70 DAY,  CURDATE() - INTERVAL 56 DAY,  CURDATE() - INTERVAL 54 DAY,  'rendu'),
(6, 3,  CURDATE() - INTERVAL 45 DAY,  CURDATE() - INTERVAL 31 DAY,  CURDATE() - INTERVAL 35 DAY,  'rendu');

INSERT INTO reservations (utilisateur_id, livre_id, date_reservation, statut) VALUES
-- En attente (Sara atteint la limite : 2 emprunts + 1 réservation = 3)
(4, 16, NOW() - INTERVAL 1 DAY,  'en_attente'),
(5, 18, NOW() - INTERVAL 1 DAY,  'en_attente'),
-- Validées : elles correspondent aux emprunts en cours
(4, 2,  NOW() - INTERVAL 6 DAY,  'validee'),
(4, 13, NOW() - INTERVAL 4 DAY,  'validee'),
(5, 10, NOW() - INTERVAL 9 DAY,  'validee'),
-- Autres statuts
(6, 12, NOW() - INTERVAL 40 DAY, 'refusee'),
(6, 8,  NOW() - INTERVAL 12 DAY, 'annulee');

INSERT INTO messages (nom, email, sujet, message, date_envoi, lu) VALUES
('Lina Test', 'lina.test@bibliouniv.test', 'Horaires', 'Bonjour, la bibliothèque est-elle ouverte le samedi ?', NOW() - INTERVAL 3 DAY, 1),
('Visiteur Test', 'visiteur@example.com', 'Inscription', 'Bonjour, comment obtenir un compte étudiant ?', NOW() - INTERVAL 1 DAY, 0);

-- Disponibles = exemplaires - emprunts non rendus
UPDATE livres l
SET l.nb_disponibles = l.nb_exemplaires - (
  SELECT COUNT(*) FROM emprunts e
  WHERE e.livre_id = l.id AND e.date_retour_effective IS NULL
);
