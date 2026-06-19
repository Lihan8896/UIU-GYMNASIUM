SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS gym_schema
DEFAULT CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE gym_schema;

-- =========================
-- ADMINS TABLE
-- =========================

CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    admin_name VARCHAR(100) NOT NULL,
    admin_email VARCHAR(100) NOT NULL UNIQUE,
    admin_password VARCHAR(255) NOT NULL,
    profile_picture VARCHAR(255) DEFAULT 'uploads/default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- DIET TEMPLATES
-- =========================

CREATE TABLE diet_templates (
    template_id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(100) NOT NULL,
    diet_details TEXT NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- EQUIPMENT
-- =========================

CREATE TABLE equipment (
    eq_id INT AUTO_INCREMENT PRIMARY KEY,
    eq_name VARCHAR(100) NOT NULL,
    eq_qnt INT DEFAULT 1,
    eq_stat VARCHAR(50)
);

-- =========================
-- TRAINER
-- =========================

CREATE TABLE trainer (
    t_id INT AUTO_INCREMENT PRIMARY KEY,
    t_name VARCHAR(100) NOT NULL,
    t_email VARCHAR(255) NOT NULL,
    t_password VARCHAR(255) NOT NULL,
    t_gen VARCHAR(10),
    t_join DATE,
    t_num VARCHAR(20),
    t_add TEXT,
    t_shift VARCHAR(50),
    t_bd DATE,
    t_salary DECIMAL(10,2) DEFAULT 0.00,
    t_picture VARCHAR(255) DEFAULT 'default.png'
);

-- =========================
-- WORKOUT TEMPLATES
-- =========================

CREATE TABLE workout_templates (
    template_id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(100) NOT NULL,
    chest TEXT,
    back TEXT,
    bicep TEXT,
    triceps TEXT,
    abs TEXT,
    shoulder TEXT,
    legs TEXT,
    rest TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- USERS
-- =========================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    picture VARCHAR(255) DEFAULT 'default.png',
    diet_chart TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    gender VARCHAR(10),
    contact VARCHAR(20),
    dob DATE,
    shift VARCHAR(20),
    join_date DATE,
    address TEXT,
    height VARCHAR(20),
    weight VARCHAR(20),

    workout_plan LONGTEXT,

    workout_template_id INT,
    is_custom_workout TINYINT(1) DEFAULT 0,

    diet_template_id INT,

    role VARCHAR(20) DEFAULT 'user',

    CONSTRAINT fk_user_workout_template
    FOREIGN KEY (workout_template_id)
    REFERENCES workout_templates(template_id)
    ON DELETE SET NULL,

    CONSTRAINT fk_user_diet_template
    FOREIGN KEY (diet_template_id)
    REFERENCES diet_templates(template_id)
    ON DELETE SET NULL
);

-- =========================
-- PAYMENT
-- =========================

CREATE TABLE payment (
    p_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    p_date DATE,
    p_amou DECIMAL(10,2) NOT NULL,

    CONSTRAINT fk_payment_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE CASCADE
);

-- =========================
-- INDEXING
-- =========================

CREATE INDEX idx_user_email
ON users(email);

CREATE INDEX idx_user_contact
ON users(contact);

CREATE INDEX idx_payment_user
ON payment(user_id);

CREATE INDEX idx_payment_date
ON payment(p_date);

CREATE INDEX idx_trainer_email
ON trainer(t_email);

CREATE INDEX idx_admin_email
ON admins(admin_email);

-- =========================
-- VIEW 1 : MEMBER DETAILS
-- =========================

CREATE VIEW member_details AS
SELECT
    u.user_id,
    u.full_name,
    u.email,
    u.contact,
    u.join_date,

    wt.template_name AS workout_plan,

    dt.template_name AS diet_plan

FROM users u

LEFT JOIN workout_templates wt
ON u.workout_template_id = wt.template_id

LEFT JOIN diet_templates dt
ON u.diet_template_id = dt.template_id;

-- =========================
-- VIEW 2 : PAYMENT REPORT
-- =========================

CREATE VIEW payment_report AS
SELECT
    u.full_name,
    u.email,
    p.p_date,
    p.p_amou

FROM users u

INNER JOIN payment p
ON u.user_id = p.user_id;

COMMIT;