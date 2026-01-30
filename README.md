## Home Page
<img width="1265" height="731" alt="image" src="https://github.com/user-attachments/assets/844303ff-5e70-4470-8971-5e7b7d08db43" />

## User Profile
<img width="1399" height="1253" alt="image" src="https://github.com/user-attachments/assets/02e30ee4-ec1e-442e-8edf-c7f916d21e93" />

## Statistics
<img width="1843" height="1461" alt="image" src="https://github.com/user-attachments/assets/b5f6eb76-54c9-4cce-91f6-56e64afa23a1" />

## Admin Panel
<img width="2514" height="1275" alt="image" src="https://github.com/user-attachments/assets/e5ee13b5-1201-4f93-b477-27ea9736f86c" />

## Schema
<img width="590" height="462" alt="image" src="https://github.com/user-attachments/assets/b5d2272c-a8c6-4918-81df-210177a64ca6" />

## Description

This repository implements a database-centric full-stack PHP web application that acts a publication management platform. The system is built on a normalized relational schema, using SQL as the primary mechanism for data modeling, integrity enforcement, and query-driven behavior.

The implementation emphasizes relational structure and schema-level design, allowing application behavior to be analyzed primarily through table relationships, constraints, and queries. The project serves as a focused exploration of SQL-driven application architecture in a full-stack context.

What this project demonstrates:
- Design of a scaled, interconnected relational database schema
- Use of SQL for data modeling, constraints, and referential integrity
- Implementation of server-side application logic in PHP
- End-to-end CRUD workflows backed by a relational database
- Integration of a relational backend with a PHP-based web frontend styled with CSS

This project was developed in an academic setting as part of a group project in a databases course. It is a PHP web application intended to run on a standard Apache–MySQL stack. Below are some instructions for running the project locally:
- src/backend/db_config/db_local.php is where a local database connection can be configured
- There are two pure sql files in the program: schema.sql and Population.sql. Both of these will need to be run manually to recreate the tables and table data
- The population script contains starter data such as members, publications, and downloads
- In order to sign in as one of the premade members you will need to use one of the premade emails and password, along with the 2FA matrix. All premade members start with the same password and matrix for convenience
- Once signed in you can create an invite code to create more members
- Index.php routes to the login page, so the local host URL only needs to go as deep as the repo root

*NOTE THAT ALL PERSONAL INFORMATION IN THE DATABASE IS FICTIONAL AS THE WEB APPLICATION IS JUST AN EXERCISE*

Premade Member Emails (As found in the population script):
- admin@gmail.com
- moderator.northwind@cfp.global
- ink.voyager@literati.press
- quill.harbor@marinerjournals.com
- sable.pen@obscuriaresearch.org
- mist.scanner@cloudmail.net
- lumen.frost@skyhaven.io
- echo.harbor@tidemail.ca

Password for all premade members: Password123!@#

2FA matrix for all premade members:

        1   2   3   4   5
    A   3   G   O   B   B
    B   E   B   3   A   2
    C   8   K   G   R   Z
    D   U   G   B   Y   K
    E   D   C   F   X   R
