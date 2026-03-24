-- =============================================
-- HOSPITAL APP - BASE DE DONNÉES
-- =============================================

CREATE DATABASE IF NOT EXISTS hospital_app;
USE hospital_app;

-- Table des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('accueil', 'caisse', 'infirmier', 'medecin', 'admin') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des services
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des patients
CREATE TABLE patients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    unique_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    birth_date DATE,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des bons de service
CREATE TABLE service_vouchers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    voucher_number VARCHAR(50) UNIQUE NOT NULL,
    patient_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'cancelled') DEFAULT 'pending',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Table des lignes de bon de service
CREATE TABLE voucher_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    voucher_id INT NOT NULL,
    service_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (voucher_id) REFERENCES service_vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
);

-- Table des factures
CREATE TABLE invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    voucher_id INT NOT NULL,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
    validation_step1 BOOLEAN DEFAULT FALSE,
    validation_step2 BOOLEAN DEFAULT FALSE,
    validation_step3 BOOLEAN DEFAULT FALSE,
    paid_by INT,
    paid_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voucher_id) REFERENCES service_vouchers(id),
    FOREIGN KEY (paid_by) REFERENCES users(id)
);

-- Table des consultations
CREATE TABLE consultations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    medecin_id INT NOT NULL,
    voucher_id INT,
    date_consultation DATETIME DEFAULT CURRENT_TIMESTAMP,
    motif TEXT,
    diagnostique TEXT,
    status ENUM('waiting', 'in_progress', 'completed') DEFAULT 'waiting',
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (medecin_id) REFERENCES users(id),
    FOREIGN KEY (voucher_id) REFERENCES service_vouchers(id)
);

-- Table des constantes vitales
CREATE TABLE vital_signs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    taken_by INT NOT NULL,
    taken_by_role ENUM('infirmier', 'medecin') NOT NULL,
    tension VARCHAR(20),
    pouls INT,
    temperature DECIMAL(4,1),
    poids DECIMAL(5,2),
    taille DECIMAL(5,2),
    oxygen_saturation INT,
    notes TEXT,
    taken_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (taken_by) REFERENCES users(id)
);

-- Table des ordonnances
CREATE TABLE prescriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Table des médicaments dans l'ordonnance
CREATE TABLE prescription_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    medication_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50),
    frequency VARCHAR(100),
    duration VARCHAR(50),
    notes TEXT,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
);

-- Table des examens
CREATE TABLE examinations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    type_examen VARCHAR(100) NOT NULL,
    instructions TEXT,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    result TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id)
);

-- Table des protocoles de soins
CREATE TABLE care_protocols (
    id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    validated_by_infirmier INT,
    validated_at DATETIME,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id),
    FOREIGN KEY (validated_by_infirmier) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =============================================
-- INSERTION DES DONNÉES PAR DÉFAUT
-- =============================================

-- Insertion des services
INSERT INTO services (name, description, price) VALUES
('Consultation générale', 'Consultation avec médecin généraliste', 5000),
('Consultation spécialiste', 'Consultation avec médecin spécialiste', 8000),
('Prise de constantes', 'Prise des constantes vitales par infirmier', 2000),
('Bilan sanguin', 'Analyse de sang complète', 15000),
('Radiologie', 'Examen radiologique', 25000),
('Échographie', 'Examen échographique', 30000);

-- Insertion des utilisateurs avec mot de passe EN CLAIR
-- IMPORTANT: Ces mots de passe seront hachés par PHP via install.php
INSERT INTO users (username, email, password, full_name, role) VALUES
('accueil1', 'accueil@hospital.com', 'password123', 'Jean Accueil', 'accueil'),
('caisse1', 'caisse@hospital.com', 'password123', 'Marie Caisse', 'caisse'),
('infirmier1', 'infirmier@hospital.com', 'password123', 'Paul Infirmier', 'infirmier'),
('medecin1', 'medecin@hospital.com', 'password123', 'Dr. Sophie Médecin', 'medecin'),
('admin1', 'admin@hospital.com', 'password123', 'Admin System', 'admin');