-- =============================================
-- BASE DE DONNÉES: thc (Tanie's Hospital Center)
-- =============================================

CREATE DATABASE IF NOT EXISTS thc;
USE thc;

-- =============================================
-- 1. UTILISATEURS
-- =============================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'techlabo', 'inventaire') DEFAULT 'techlabo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- =============================================
-- 2. PATIENTS
-- =============================================
DROP TABLE IF EXISTS patients;
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id VARCHAR(50) UNIQUE NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    birth DATE,
    sexe ENUM('Homme', 'Femme') DEFAULT 'Homme',
    menopause ENUM('non', 'menopause') DEFAULT 'non',
    telephone VARCHAR(50),
    has_assurance BOOLEAN DEFAULT FALSE,
    assurance_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nom (nom),
    INDEX idx_patient_id (patient_id)
);

-- =============================================
-- 3. EXAMENS TEMPLATES
-- =============================================
DROP TABLE IF EXISTS exam_templates;
CREATE TABLE exam_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    prix DECIMAL(10,2) DEFAULT 0,
    duree_minutes INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 4. PARAMETRES EXAMENS
-- =============================================
DROP TABLE IF EXISTS exam_parameters;
CREATE TABLE exam_parameters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id VARCHAR(50) NOT NULL,
    param_name VARCHAR(200) NOT NULL,
    param_type ENUM('quantitative', 'qualitative', 'descriptive') DEFAULT 'quantitative',
    ref_male VARCHAR(100),
    ref_female VARCHAR(100),
    ref_menopause VARCHAR(100),
    unit VARCHAR(50),
    ref_quali VARCHAR(50),
    interpretation TEXT,
    placeholder VARCHAR(200),
    sort_order INT DEFAULT 0,
    FOREIGN KEY (exam_id) REFERENCES exam_templates(exam_id) ON DELETE CASCADE
);

-- =============================================
-- 5. PATIENT EXAMENS (rezilta)
-- =============================================
DROP TABLE IF EXISTS patient_exams;
CREATE TABLE patient_exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_record_id VARCHAR(50) UNIQUE NOT NULL,
    invoice_number VARCHAR(100) NOT NULL,
    patient_id VARCHAR(50) NOT NULL,
    patient_nom VARCHAR(100) NOT NULL,
    patient_prenom VARCHAR(100) NOT NULL,
    patient_sexe ENUM('Homme', 'Femme'),
    patient_menopause ENUM('non', 'menopause'),
    exam_id VARCHAR(50) NOT NULL,
    exam_name VARCHAR(200) NOT NULL,
    exam_date DATE NOT NULL,
    exam_datetime DATETIME NOT NULL,
    remarks TEXT,
    global_status ENUM('Normal', 'Anormal', 'Observations') DEFAULT 'Normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_exam_date (exam_date)
);

-- =============================================
-- 6. EXAM RESULTS DETAILS
-- =============================================
DROP TABLE IF EXISTS exam_results;
CREATE TABLE exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_record_id VARCHAR(50) NOT NULL,
    param_name VARCHAR(200) NOT NULL,
    param_type ENUM('quantitative', 'qualitative', 'descriptive'),
    value TEXT,
    reference VARCHAR(200),
    unit VARCHAR(50),
    is_normal BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (exam_record_id) REFERENCES patient_exams(exam_record_id) ON DELETE CASCADE
);

-- =============================================
-- 7. INVENTAIRE
-- =============================================
DROP TABLE IF EXISTS inventory;
CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    quantity INT DEFAULT 0,
    supplier VARCHAR(200),
    expiry DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 8. MOUVEMENTS STOCK
-- =============================================
DROP TABLE IF EXISTS movements;
CREATE TABLE movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movement_type ENUM('ENTREE', 'SORTIE') NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    quantity INT NOT NULL,
    supplier_or_direction VARCHAR(200),
    destinataire VARCHAR(200),
    movement_date DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 9. FOURNISSEURS
-- =============================================
DROP TABLE IF EXISTS suppliers;
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    contact VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 10. DIRECTIONS (Pédiatrie, Gynécologie, etc.)
-- =============================================
DROP TABLE IF EXISTS directions;
CREATE TABLE directions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    direction_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(10) DEFAULT '📁',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- 11. FORMULAIRES CONSULTATION
-- =============================================
DROP TABLE IF EXISTS consult_forms;
CREATE TABLE consult_forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_id VARCHAR(50) UNIQUE NOT NULL,
    direction_id VARCHAR(50) NOT NULL,
    name VARCHAR(200) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (direction_id) REFERENCES directions(direction_id) ON DELETE CASCADE
);

-- =============================================
-- 12. QUESTIONS FORMULAIRES
-- =============================================
DROP TABLE IF EXISTS consult_questions;
CREATE TABLE consult_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_id VARCHAR(50) NOT NULL,
    question_id VARCHAR(50) NOT NULL,
    question_text VARCHAR(500) NOT NULL,
    question_type ENUM('observation', 'checkbox', 'valeur', 'date') DEFAULT 'observation',
    is_required BOOLEAN DEFAULT FALSE,
    options_json TEXT,
    unit VARCHAR(50),
    sort_order INT DEFAULT 0,
    FOREIGN KEY (form_id) REFERENCES consult_forms(form_id) ON DELETE CASCADE
);

-- =============================================
-- 13. CONSULTATIONS (rezilta)
-- =============================================
DROP TABLE IF EXISTS consultations;
CREATE TABLE consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consult_id VARCHAR(50) UNIQUE NOT NULL,
    consult_date DATE NOT NULL,
    direction_id VARCHAR(50) NOT NULL,
    direction_name VARCHAR(100),
    patient_id VARCHAR(50) NOT NULL,
    patient_nom VARCHAR(100) NOT NULL,
    patient_prenom VARCHAR(100) NOT NULL,
    patient_sexe VARCHAR(20),
    doctor_name VARCHAR(100),
    form_id VARCHAR(50),
    form_name VARCHAR(200),
    conclusion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_consult_date (consult_date),
    INDEX idx_direction_id (direction_id)
);

-- =============================================
-- 14. REPONSES CONSULTATIONS
-- =============================================
DROP TABLE IF EXISTS consult_answers;
CREATE TABLE consult_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consult_id VARCHAR(50) NOT NULL,
    question_id VARCHAR(50) NOT NULL,
    question_text VARCHAR(500),
    answer TEXT,
    answer_type VARCHAR(50),
    unit VARCHAR(50),
    FOREIGN KEY (consult_id) REFERENCES consultations(consult_id) ON DELETE CASCADE
);

-- =============================================
-- 15. SYSTEM LOGS (tracabilité)
-- =============================================
DROP TABLE IF EXISTS system_logs;
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50),
    user_name VARCHAR(100),
    user_role VARCHAR(50),
    action VARCHAR(100),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- =============================================
-- VUES POUR STATISTIQUES
-- =============================================
CREATE OR REPLACE VIEW monthly_exam_stats AS
SELECT 
    DATE_FORMAT(exam_date, '%Y-%m') as mois,
    COUNT(*) as total_examens,
    SUM(CASE WHEN global_status = 'Normal' THEN 1 ELSE 0 END) as normaux,
    SUM(CASE WHEN global_status = 'Anormal' THEN 1 ELSE 0 END) as anormaux
FROM patient_exams
WHERE exam_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(exam_date, '%Y-%m')
ORDER BY mois DESC;

CREATE OR REPLACE VIEW monthly_consult_stats AS
SELECT 
    DATE_FORMAT(consult_date, '%Y-%m') as mois,
    direction_name,
    COUNT(*) as total_consultations
FROM consultations
WHERE consult_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(consult_date, '%Y-%m'), direction_name;

-- =============================================
-- DONNEES DEFAULT
-- =============================================

-- Utilisateurs
INSERT INTO users (user_id, email, password, name, role) VALUES 
('u1', 'admin@thc.com', 'admin123', 'Dr. Jean Admin', 'admin'),
('u2', 'tech@thc.com', 'labo123', 'Marie Tech', 'techlabo'),
('u3', 'stock@thc.com', 'stock123', 'Pierre Stock', 'inventaire')
ON DUPLICATE KEY UPDATE email=email;

-- Directions
INSERT INTO directions (direction_id, name, icon) VALUES 
('dir1', 'Pédiatrie', '👶'),
('dir2', 'Gynécologie', '👩'),
('dir3', 'Médecine Générale', '🩺')
ON DUPLICATE KEY UPDATE name=name;

-- Fournisseurs
INSERT INTO suppliers (supplier_id, name, contact) VALUES 
('sup1', 'PharmaPlus Haiti', '+509 1234 5678'),
('sup2', 'MediSource Caraïbes', '+509 8765 4321')
ON DUPLICATE KEY UPDATE name=name;

-- Inventaire
INSERT INTO inventory (product_id, name, quantity, supplier, expiry) VALUES 
('prod1', 'Paracétamol 500mg', 150, 'PharmaPlus Haiti', '2025-12-31'),
('prod2', 'Amoxicilline 500mg', 80, 'MediSource Caraïbes', '2025-10-15')
ON DUPLICATE KEY UPDATE name=name;

-- Patients
INSERT INTO patients (patient_id, nom, prenom, birth, sexe, telephone) VALUES 
('p1', 'Baptiste', 'Jean', '1980-05-15', 'Homme', '+509 1234 5678'),
('p2', 'Claire', 'Marie', '1995-03-22', 'Femme', '+509 8765 4321')
ON DUPLICATE KEY UPDATE nom=nom;

-- Examens templates
INSERT INTO exam_templates (exam_id, name, prix, duree_minutes) VALUES 
('hemo_01', 'Hémogramme complet', 25.00, 45),
('covid_01', 'Test COVID-19', 15.00, 15),
('urine_01', 'Examen des urines', 8.00, 20)
ON DUPLICATE KEY UPDATE name=name;

-- Parametres examens
INSERT INTO exam_parameters (exam_id, param_name, param_type, ref_male, ref_female, unit, sort_order) VALUES 
('hemo_01', 'Globules blancs', 'quantitative', '4.0-11.0', '4.0-11.0', 'x10³/µL', 1),
('hemo_01', 'Hémoglobine', 'quantitative', '13.5-17.5', '12.0-15.5', 'g/dL', 2),
('covid_01', 'Résultat', 'qualitative', 'Négatif', 'Négatif', '', 1),
('urine_01', 'Couleur', 'descriptive', '', '', '', 1)
ON DUPLICATE KEY UPDATE param_name=param_name;

-- Formulaire consultation Pédiatrie
INSERT INTO consult_forms (form_id, direction_id, name) VALUES 
('form1', 'dir1', 'Consultation Pédiatrique Standard')
ON DUPLICATE KEY UPDATE name=name;

-- Questions formulaire Pédiatrie
INSERT INTO consult_questions (form_id, question_id, question_text, question_type, is_required, sort_order) VALUES 
('form1', 'q1', 'Motif de la consultation', 'observation', 1, 1),
('form1', 'q2', 'Poids (kg)', 'valeur', 0, 2),
('form1', 'q3', 'Taille (cm)', 'valeur', 0, 3),
('form1', 'q4', 'Fièvre', 'checkbox', 0, 4),
('form1', 'q5', 'Toux', 'checkbox', 0, 5),
('form1', 'q6', 'Date du dernier vaccin', 'date', 0, 6)
ON DUPLICATE KEY UPDATE question_text=question_text;

-- Formulaire consultation Gynécologie
INSERT INTO consult_forms (form_id, direction_id, name) VALUES 
('form2', 'dir2', 'Consultation Gynécologique')
ON DUPLICATE KEY UPDATE name=name;

-- Questions formulaire Gynécologie
INSERT INTO consult_questions (form_id, question_id, question_text, question_type, is_required, sort_order) VALUES 
('form2', 'q1', 'Motif de la consultation', 'observation', 1, 1),
('form2', 'q2', 'Date des dernières règles', 'date', 0, 2),
('form2', 'q3', 'Grossesse en cours', 'checkbox', 0, 3),
('form2', 'q4', 'Nombre de grossesses', 'valeur', 0, 4)
ON DUPLICATE KEY UPDATE question_text=question_text;

-- =============================================
-- FIN
-- =============================================
