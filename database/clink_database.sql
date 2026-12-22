CREATE DATABASE clinic_db;
USE clinic_db;
CREATE TABLE Person (
    Person_ID INT AUTO_INCREMENT PRIMARY KEY,
    First_Name VARCHAR(50),
    Last_Name VARCHAR(50),
    Email VARCHAR(100),
    Phone VARCHAR(20),
    Address VARCHAR(200),
    Gender VARCHAR(10),
    Birth_Date DATE
);

CREATE TABLE User (
    User_ID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50),
    Password VARCHAR(255),
    Role VARCHAR(20),
    Person_ID INT,
    UNIQUE (Username),
    UNIQUE (Person_ID),
    FOREIGN KEY (Person_ID) REFERENCES Person(Person_ID)
);

CREATE TABLE Patient (
    Patient_ID INT AUTO_INCREMENT PRIMARY KEY,
    Person_ID INT,
    Blood_Type VARCHAR(5),
    Notes TEXT,
    UNIQUE (Person_ID),
    FOREIGN KEY (Person_ID) REFERENCES Person(Person_ID)
);

CREATE TABLE Doctor (
    Doctor_ID INT AUTO_INCREMENT PRIMARY KEY,
    Person_ID INT,
    Specialty VARCHAR(100),
    Years_Of_Experience INT,
    About TEXT,
    UNIQUE (Person_ID),
    FOREIGN KEY (Person_ID) REFERENCES Person(Person_ID)
);

CREATE TABLE Appointment (
    Appointment_ID INT AUTO_INCREMENT PRIMARY KEY,
    Appointment_Date DATETIME,
    Status VARCHAR(20),
    Notes TEXT,
    Doctor_ID INT,
    Patient_ID INT,
    FOREIGN KEY (Doctor_ID) REFERENCES Doctor(Doctor_ID),
    FOREIGN KEY (Patient_ID) REFERENCES Patient(Patient_ID)
);

CREATE TABLE Payment (
    Payment_ID INT AUTO_INCREMENT PRIMARY KEY,
    Amount DECIMAL(10,2),
    Payment_Date DATETIME,
    Payment_Method VARCHAR(50),
    Appointment_ID INT,
    FOREIGN KEY (Appointment_ID) REFERENCES Appointment(Appointment_ID)
);

CREATE TABLE Medical_Record (
    Record_ID INT AUTO_INCREMENT PRIMARY KEY,
    Record_Date DATETIME,
    Diagnosis TEXT,
    Appointment_ID INT,
    Patient_ID INT,
    Doctor_ID INT,
    FOREIGN KEY (Appointment_ID) REFERENCES Appointment(Appointment_ID),
    FOREIGN KEY (Patient_ID) REFERENCES Patient(Patient_ID),
    FOREIGN KEY (Doctor_ID) REFERENCES Doctor(Doctor_ID)
);

INSERT INTO Person (First_Name, Last_Name, Email, Phone, Address, Gender, Birth_Date)
VALUES
('Waseem', 'Admin', 'admin@clinic.com', '0599000000', 'Jenin', 'Male', '2000-01-01'),

('Ahmad',   'Salem',     'ahmad.salem@gclinic.com',    '0599001001', 'Jenin',    'Male',   '1980-05-10'),
('Rania',   'Odeh',      'rania.odeh@gclinic.com',     '0599001002', 'Nablus',   'Female', '1985-07-21'),
('Yousef',  'Hamdan',    'yousef.hamdan@gclinic.com',  '0599001003', 'Ramallah', 'Male',   '1978-03-15'),
('Mona',    'Shweiki',   'mona.shweiki@gclinic.com',   '0599001004', 'Hebron',   'Female', '1982-11-02'),

('Omar',    'Darwish',   'omar.darwish@gclinic.com',   '0599002001', 'Jenin',    'Male',   '1979-01-19'),
('Lina',    'Jaber',     'lina.jaber@gclinic.com',     '0599002002', 'Nablus',   'Female', '1986-09-08'),

('Samir',   'Khalil',    'samir.khalil@gclinic.com',   '0599003001', 'Ramallah', 'Male',   '1975-04-27'),
('Hiba',    'Zaid',      'hiba.zaid@gclinic.com',      '0599003002', 'Hebron',   'Female', '1983-02-13'),

('Karim',   'Awad',      'karim.awad@gclinic.com',     '0599004001', 'Tulkarm',  'Male',   '1987-06-30'),
('Sara',    'Nassar',    'sara.nassar@gclinic.com',    '0599004002', 'Qalqilya', 'Female', '1990-10-05'),

('Mahmoud', 'Ajour',     'mahmoud.ajour@gclinic.com',  '0599005001', 'Jenin',    'Male',   '1976-12-18'),
('Dina',    'Harb',      'dina.harb@gclinic.com',      '0599005002', 'Ramallah', 'Female', '1984-08-09'),

('Fadi',    'Taha',      'fadi.taha@gclinic.com',      '0599006001', 'Nablus',   'Male',   '1979-03-03'),
('Rola',    'Sayeh',     'rola.sayeh@gclinic.com',     '0599006002', 'Hebron',   'Female', '1988-01-25'),

('Nidal',   'Shaheen',   'nidal.shaheen@gclinic.com',  '0599007001', 'Ramallah', 'Male',   '1974-09-14'),
('Hanin',   'Barghouthi','hanin.barghouthi@gclinic.com','0599007002','Tulkarm',  'Female', '1986-05-19'),

('Adel',    'Rashid',    'adel.rashid@gclinic.com',    '0599008001', 'Jenin',    'Male',   '1981-07-11'),
('Noura',   'Sabbagh',   'noura.sabbagh@gclinic.com',  '0599008002', 'Nablus',   'Female', '1989-02-28'),

('Bilal',   'Hassan',    'bilal.hassan@gclinic.com',   '0599009001', 'Ramallah', 'Male',   '1985-06-06'),
('Laila',   'Abu Ghazal','laila.abughazal@gclinic.com','0599009002', 'Hebron',   'Female', '1991-03-22'),

('Ali',     'Mansour',   'ali.mansour@patient.com',    '0599010001', 'Jenin',    'Male',   '2002-03-10'),
('Reem',    'Saadi',     'reem.saadi@patient.com',     '0599010002', 'Nablus',   'Female', '2001-09-05'),
('Hasan',   'Qasem',     'hasan.qasem@patient.com',    '0599010003', 'Ramallah', 'Male',   '1999-12-01'),
('Dalia',   'Nimer',     'dalia.nimer@patient.com',    '0599010004', 'Hebron',   'Female', '2003-07-22'),
('Majd',    'Suleiman',  'majd.suleiman@patient.com',  '0599010005', 'Tulkarm',  'Male',   '2000-11-17');


INSERT INTO Doctor (Person_ID, Specialty, Years_Of_Experience, About)
VALUES
(2,  'General Medicine', 15, 'General practitioner, internal medicine.'),
(3,  'General Medicine', 12, 'Family doctor with broad experience.'),
(4,  'General Medicine', 18, 'Senior general physician.'),
(5,  'General Medicine', 10, 'General doctor focusing on preventive care.'),

(6,  'Orthopedics', 14, 'Bone, joint and spine specialist.'),
(7,  'Orthopedics', 9,  'Orthopedic doctor focusing on sports injuries.'),

(8,  'Cardiology', 16, 'Heart and blood vessel specialist.'),
(9,  'Cardiology', 11, 'Cardiologist focusing on hypertension and arrhythmia.'),

(10, 'Dentistry', 8,  'General dentist and dental surgeon.'),
(11, 'Dentistry', 6,  'Dentist specializing in cosmetic procedures.'),

(12, 'Ophthalmology', 13, 'Eye diseases and vision correction.'),
(13, 'Ophthalmology', 7,  'Ophthalmologist focusing on children vision.'),

(14, 'ENT (Ear, Nose & Throat)', 12, 'Ear, nose and throat specialist.'),
(15, 'ENT (Ear, Nose & Throat)', 8,  'ENT doctor focusing on allergies and sinus issues.'),

(16, 'Neurology', 17, 'Brain and nervous system specialist.'),
(17, 'Neurology', 9,  'Neurologist focusing on headache and epilepsy patients.'),

(18, 'Pediatrics', 10, 'Child health specialist.'),
(19, 'Pediatrics', 7,  'Pediatrician focusing on newborn care.'),

(20, 'Physiotherapy', 8,  'Rehabilitation and sports physiotherapy.'),
(21, 'Physiotherapy', 5,  'Physiotherapist focusing on post-surgery rehab.');


INSERT INTO Patient (Person_ID, Blood_Type, Notes)
VALUES
(22, 'A+',  'No known allergies.'),
(23, 'B-',  'Has seasonal allergies.'),
(24, 'O+',  'Diabetic, requires regular follow-up.'),
(25, 'AB+', 'History of low blood pressure.'),
(26, 'O-',  'Athlete, generally healthy.');


-- Demo passwords (stored hashed): admin1 = admin123, all other users = pass123
INSERT INTO User (Username, Password, Role, Person_ID)
VALUES
('admin1', '$2y$10$OQzC77nteJGS2zVUU0qfteTh0y4xTqFcEI66.imu0Jg9ODTOEzvmO', 'ADMIN', 1);

INSERT INTO User (Username, Password, Role, Person_ID)
VALUES
('dr_ahmad',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 2),
('dr_rania',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 3),
('dr_yousef',  '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 4),
('dr_mona',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 5),

('dr_omar',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 6),
('dr_lina',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 7),

('dr_samir',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 8),
('dr_hiba',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 9),

('dr_karim',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 10),
('dr_sara',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 11),

('dr_mahmoud', '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 12),
('dr_dina',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 13),

('dr_fadi',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 14),
('dr_rola',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 15),

('dr_nidal',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 16),
('dr_hanin',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 17),

('dr_adel',    '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 18),
('dr_noura',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 19),

('dr_bilal',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 20),
('dr_laila',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'DOCTOR', 21);

INSERT INTO User (Username, Password, Role, Person_ID)
VALUES
('ali_patient',   '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'PATIENT', 22),
('reem_patient',  '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'PATIENT', 23),
('hasan_patient', '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'PATIENT', 24),
('dalia_patient', '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'PATIENT', 25),
('majd_patient',  '$2y$10$EQ23kGK.tFoX4oVB4C5zGOj/sE8o1WrqW3/O6w9Y6a68asuahbgdK', 'PATIENT', 26);


INSERT INTO Appointment (Appointment_Date, Status, Notes, Doctor_ID, Patient_ID)
VALUES
('2025-01-15 10:00:00', 'Completed', 'General checkup.',                 1, 1), -- Gen Med
('2025-01-18 11:30:00', 'Completed', 'Follow-up for fatigue.',           2, 2), -- Gen Med
('2025-01-20 09:00:00', 'Completed', 'Chest pain evaluation.',           7, 3), -- Cardiology
('2025-01-25 14:00:00', 'Scheduled', 'Back pain consultation.',          5, 2), -- Orthopedics
('2025-01-28 16:00:00', 'Scheduled', 'Dental cleaning.',                 9, 4), -- Dentistry
('2025-02-02 10:30:00', 'Cancelled', 'Child fever check.',              17, 5), -- Pediatrics
('2025-02-05 13:00:00', 'Completed', 'Vision check.',                   11, 1), -- Ophthalmology
('2025-02-07 15:00:00', 'Scheduled', 'Sinus and allergy problems.',     13, 3), -- ENT
('2025-02-10 12:00:00', 'Completed', 'Headache and migraine review.',   15, 4), -- Neurology
('2025-02-12 09:30:00', 'Completed', 'Post-surgery physiotherapy.',     19, 5); -- Physiotherapy


INSERT INTO Payment (Amount, Payment_Date, Payment_Method, Appointment_ID)
VALUES
(50.00,  '2025-01-15 10:45:00', 'Cash',        1),
(70.00,  '2025-01-18 12:00:00', 'Credit Card', 2),
(120.00, '2025-01-20 09:45:00', 'Cash',        3),
(80.00,  '2025-02-05 13:30:00', 'Credit Card', 7),
(90.00,  '2025-02-10 12:30:00', 'Cash',        9),
(60.00,  '2025-02-12 10:00:00', 'Cash',        10);


INSERT INTO Medical_Record (Record_Date, Diagnosis, Appointment_ID, Patient_ID, Doctor_ID)
VALUES
('2025-01-15 10:20:00', 'Normal general examination.',         1, 1, 1),
('2025-01-18 11:45:00', 'Mild fatigue, advised vitamins.',     2, 2, 2),
('2025-01-20 09:20:00', 'Mild arrhythmia, follow-up needed.',  3, 3, 7),
('2025-02-05 13:10:00', 'Vision normal, minor dryness.',       7, 1, 11),
('2025-02-10 12:15:00', 'Chronic migraine under control.',     9, 4, 15),
('2025-02-12 09:45:00', 'Good progress in physiotherapy.',    10, 5, 19);