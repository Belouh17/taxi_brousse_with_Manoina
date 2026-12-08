
create table utilisateur (
    utilisateur_id INT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

create table login(
    login_id INT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL
);
create table chauffeur (
    chauffeur_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    license_number VARCHAR(50) UNIQUE NOT NULL,
    phone_number VARCHAR(15),
    email VARCHAR(100),
    hire_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'active'
);

create table voiture (
    voiture_id INT PRIMARY KEY,
    chauffeur_id INT,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    status VARCHAR(20) DEFAULT 'available',
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeur(chauffeur_id)
);

create table reservation_place_voiture (
    reservation_id INT PRIMARY KEY,
    chauffeur_id INT,
    voiture_id INT,
    reservation_date DATE NOT NULL,
    numero_place INT NOT NULL,
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeur(chauffeur_id),
    FOREIGN KEY (voiture_id) REFERENCES voiture(voiture_id)
);

create table frais_placement (
    frais_id INT PRIMARY KEY,
    reservation_id INT,
    montant DECIMAL(10, 2) NOT NULL,
    date_frais DATE NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservation_place_voiture(reservation_id)
);