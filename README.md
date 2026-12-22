# Clinic Management System

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white) ![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=flat&logo=bootstrap&logoColor=white) ![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat&logo=javascript&logoColor=black)

A full-stack clinic website with separate dashboards for administrators, doctors and patients.

## Screenshots

| Admin dashboard | Patient dashboard |
| --- | --- |
| ![Admin dashboard](screenshots/admin.jpg) | ![Patient dashboard](screenshots/patient.jpg) |

| Doctor dashboard | Login |
| --- | --- |
| ![Doctor dashboard](screenshots/doctor.jpg) | ![Login](screenshots/login.jpg) |

## Features

- **Patients:** register, edit their profile, book appointments by speciality and doctor
- **Doctors:** view appointments, add medical records, edit their profile
- **Admins:** manage users and doctors

## Tech

PHP, MySQL, HTML, CSS, JavaScript, Bootstrap

## Run

1. Install XAMPP and start Apache and MySQL.
2. Copy this folder to `htdocs/clinic`.
3. Import `database/clink_database.sql` in phpMyAdmin.
4. Check the connection settings in `config.php`.
5. Open `http://localhost/clinic/login.php`.

The SQL file contains sample data only. Demo accounts:

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin1` | `admin123` |
| Doctor | `dr_ahmad` | `pass123` |
| Patient | `ali_patient` | `pass123` |

## Database

`Person`, `User`, `Patient`, `Doctor`, `Appointment`, `Payment`, `Medical_Record`

## Security notes

- Passwords are hashed with `password_hash`
- Queries that take text from the user are prepared statements
- The project is meant for local use. Output escaping and CSRF protection are not added yet.
