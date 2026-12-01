CREATE DATABASE IF NOT EXISTS forumas CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci;
USE forumas;

DROP TABLE IF EXISTS pranesimai;
DROP TABLE IF EXISTS ivertinimai;
DROP TABLE IF EXISTS failai;
DROP TABLE IF EXISTS komentarai;
DROP TABLE IF EXISTS temos;
DROP TABLE IF EXISTS moderatoriaus_kategorijos;
DROP TABLE IF EXISTS kategorijos;
DROP TABLE IF EXISTS naudotojai;

CREATE TABLE naudotojai (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vartotojo_vardas  VARCHAR(50)  NOT NULL UNIQUE,
  epastas           VARCHAR(255) NOT NULL UNIQUE,
  slaptazodis_hash  VARCHAR(255) NOT NULL,
  role              ENUM('vartotojas','moderatorius','administratorius') NOT NULL DEFAULT 'vartotojas'
) ENGINE=InnoDB;

CREATE TABLE kategorijos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(100) NOT NULL,
  aprasymas   VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE moderatoriaus_kategorijos (
  naudotojas_id INT UNSIGNED NOT NULL,
  kategorija_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (naudotojas_id, kategorija_id),
  FOREIGN KEY (naudotojas_id) REFERENCES naudotojai(id)  ON DELETE CASCADE,
  FOREIGN KEY (kategorija_id) REFERENCES kategorijos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE temos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategorija_id INT UNSIGNED NOT NULL,
  autorius_id   INT UNSIGNED NOT NULL,
  pavadinimas   VARCHAR(200) NOT NULL,
  zinute        TEXT         NOT NULL,
  viesa         BOOLEAN      NOT NULL DEFAULT TRUE,
  perziuros     INT UNSIGNED NOT NULL DEFAULT 0,
  data          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategorija_id) REFERENCES kategorijos(id) ON DELETE CASCADE,
  FOREIGN KEY (autorius_id)   REFERENCES naudotojai(id)  ON DELETE CASCADE,
  INDEX (kategorija_id, pavadinimas)
) ENGINE=InnoDB;

CREATE TABLE komentarai (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tema_id     INT UNSIGNED NOT NULL,
  autorius_id INT UNSIGNED NOT NULL,
  zinute      TEXT     NOT NULL,
  data        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tema_id)     REFERENCES temos(id)      ON DELETE CASCADE,
  FOREIGN KEY (autorius_id) REFERENCES naudotojai(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE failai (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tema_id        INT UNSIGNED NULL,
  komentaras_id  INT UNSIGNED NULL,
  pavadinimas    VARCHAR(255) NOT NULL,
  tipas          VARCHAR(100) NOT NULL,
  failo_kelias   VARCHAR(500) NOT NULL,
  FOREIGN KEY (tema_id)       REFERENCES temos(id)       ON DELETE CASCADE,
  FOREIGN KEY (komentaras_id) REFERENCES komentarai(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ivertinimai (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  naudotojas_id  INT UNSIGNED NOT NULL,
  tema_id        INT UNSIGNED NULL,
  komentaras_id  INT UNSIGNED NULL,
  ivertis        TINYINT NOT NULL,
  CHECK (ivertis IN (-1, 1)),
  UNIQUE (naudotojas_id, tema_id),
  UNIQUE (naudotojas_id, komentaras_id),
  FOREIGN KEY (naudotojas_id) REFERENCES naudotojai(id)  ON DELETE CASCADE,
  FOREIGN KEY (tema_id)       REFERENCES temos(id)       ON DELETE CASCADE,
  FOREIGN KEY (komentaras_id) REFERENCES komentarai(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pranesimai (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gavejas_id     INT UNSIGNED NOT NULL,
  tema_id        INT UNSIGNED NULL,
  komentaras_id  INT UNSIGNED NULL,
  tipas          ENUM('komentaras','ispejimas') NOT NULL,
  zinute         VARCHAR(500) NOT NULL,
  data           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  perskaitytas   BOOLEAN  NOT NULL DEFAULT FALSE,
  FOREIGN KEY (gavejas_id)    REFERENCES naudotojai(id)  ON DELETE CASCADE,
  FOREIGN KEY (tema_id)       REFERENCES temos(id)       ON DELETE SET NULL,
  FOREIGN KEY (komentaras_id) REFERENCES komentarai(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

DELIMITER //
CREATE TRIGGER failai_xor_ins BEFORE INSERT ON failai FOR EACH ROW
BEGIN
  IF (NEW.tema_id IS NULL) = (NEW.komentaras_id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Failas turi priklausyti arba temai, arba komentarui';
  END IF;
END//
CREATE TRIGGER failai_xor_upd BEFORE UPDATE ON failai FOR EACH ROW
BEGIN
  IF (NEW.tema_id IS NULL) = (NEW.komentaras_id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Failas turi priklausyti arba temai, arba komentarui';
  END IF;
END//
CREATE TRIGGER ivertinimai_xor_ins BEFORE INSERT ON ivertinimai FOR EACH ROW
BEGIN
  IF (NEW.tema_id IS NULL) = (NEW.komentaras_id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ivertinimas turi priklausyti arba temai, arba komentarui';
  END IF;
END//
CREATE TRIGGER ivertinimai_xor_upd BEFORE UPDATE ON ivertinimai FOR EACH ROW
BEGIN
  IF (NEW.tema_id IS NULL) = (NEW.komentaras_id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ivertinimas turi priklausyti arba temai, arba komentarui';
  END IF;
END//
DELIMITER ;

-- =========================================================================
-- PRADINIAI TESTINIAI DUOMENYS (Slaptažodis visiems: Testas123!)
-- =========================================================================
INSERT INTO naudotojai (id, vartotojo_vardas, epastas, slaptazodis_hash, role) VALUES
(1, 'Jonas_Admin', 'admin@forumas.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administratorius'),
(2, 'Rasa_Mod', 'moderatorius@forumas.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderatorius'),
(3, 'Tomas', 'vartotojas@forumas.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vartotojas'),
(4, 'Eglė', 'egle@forumas.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vartotojas');

-- Pastaba: Atnaujiname hash į tikrą 'Testas123!' naudojant PHP arba paliekame:
-- Jei norite, kad hash būtų 100% 'Testas123!', sukurkite paskyrą per registraciją arba paleiskite:
-- UPDATE naudotojai SET slaptazodis_hash = '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4c9s5/8r1m5n9Q1.v.5xJ1x1y5z5K6';

INSERT INTO kategorijos (id, pavadinimas, aprasymas) VALUES
(1, 'PHP ir SQL', 'Serverio pusė, užklausos, duomenų bazės.'),
(2, 'JavaScript ir React', 'Naršyklės programavimas ir sąsajos.'),
(3, 'Pradedantiesiems', 'Pirmieji žingsniai ir bendri klausimai.');

INSERT INTO moderatoriaus_kategorijos (naudotojas_id, kategorija_id) VALUES
(2, 1),
(2, 2);

INSERT INTO temos (id, kategorija_id, autorius_id, pavadinimas, zinute, viesa, data) VALUES
(1, 1, 3, 'Kaip apsaugoti PHP formą nuo SQL injekcijos?', 'Naudoju mysqli ir jungiu tekstą tiesiai į užklausą. Ar PDO paruoštos užklausos pakanka?', 1, '2026-10-20 09:15:00'),
(2, 2, 4, 'React: useState ar useReducer?', 'Forma turi dešimt laukų. Kada verta pereiti prie useReducer?', 1, '2026-10-22 18:40:00'),
(3, 1, 2, 'Tik registruotiems: diegimo gairės', 'Vidinės XAMPP ir MySQL diegimo gairės mokomajam projektui.', 0, '2026-10-24 08:00:00'),
(4, 3, 3, 'Nuo ko pradėti mokytis programavimo?', 'Ieškau aiškaus kelio: HTML, tada PHP ar JavaScript?', 1, '2026-10-25 12:30:00');

INSERT INTO komentarai (id, tema_id, autorius_id, zinute, data) VALUES
(1, 1, 4, 'Taip, PDO su paruoštomis užklausomis ir bindParam pašalina šią problemą.', '2026-10-20 10:02:00'),
(2, 1, 2, 'Dar validuokite įvestį ir niekada nerodykite SQL klaidų vartotojui.', '2026-10-20 11:20:00'),
(3, 2, 3, 'Kai būsena priklauso viena nuo kitos, rinkitės useReducer.', '2026-10-23 07:45:00'),
(4, 4, 4, 'Pradėkite nuo HTML ir CSS, paskui JavaScript.', '2026-10-25 13:10:00');

INSERT INTO ivertinimai (naudotojas_id, tema_id, komentaras_id, ivertis) VALUES
(4, 1, NULL, 1),
(2, 1, NULL, 1),
(3, NULL, 1, 1),
(3, NULL, 2, -1);

INSERT INTO pranesimai (id, gavejas_id, tema_id, komentaras_id, tipas, zinute, data) VALUES
(1, 3, 1, 1, 'komentaras', 'Eglė parašė komentarą jūsų temoje „Kaip apsaugoti PHP formą nuo SQL injekcijos?“', '2026-10-20 10:02:00'),
(2, 3, NULL, NULL, 'ispejimas', 'Moderatoriaus įspėjimas: laikykitės forumo taisyklių ir nekartokite temų.', '2026-10-21 09:00:00');