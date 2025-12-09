<?php
/**
 * Application Web de Gestion d'Agences de Location de Voitures
 * Fichier unique: app.php
 * 
 * Instructions d'installation:
 * 1. Placer ce fichier dans un dossier de votre serveur web (Apache/PHP)
 * 2. S'assurer que PHP a les permissions d'écriture dans le dossier
 * 3. Accéder au fichier via un navigateur (ex: http://localhost/app.php)
 * 4. Les données seront stockées dans un fichier SQLite: yacinehabibi29.db
 * 
 * Comptes par défaut:
 * - Admin: admin@example.com / admin123
 * - Agence 1: agency1@example.com / agency123
 * - Mécanicien: mechanic@example.com / mechanic123
 * - Client: (inscription libre)
 */

// Démarrage de la session
session_start();

// Configuration de base
define('DB_FILE', 'yacinehabibi29.db');
define('SITE_NAME', 'Yacine Agency');
define('UPLOAD_DIR', 'uploads/');

// Créer le dossier uploads s'il n'existe pas
if (!file_exists(UPLOAD_DIR) && is_writable(dirname(__FILE__))) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Connexion à la base de données SQLite
function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO('sqlite:' . DB_FILE);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $e) {
            die('Erreur de connexion à la base de données: ' . $e->getMessage());
        }
    }
    return $db;
}

// Initialisation de la base de données
function initDatabase() {
    $db = getDB();
    
    // Table des utilisateurs
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        phone TEXT,
        role TEXT NOT NULL CHECK(role IN ('admin', 'agency', 'mechanic', 'customer', 'temp_customer')),
        agency_id INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Table des agences
    $db->exec("CREATE TABLE IF NOT EXISTS agencies (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        address TEXT,
        city TEXT,
        phone TEXT,
        email TEXT,
        manager_id INTEGER UNIQUE,
        status TEXT DEFAULT 'pending' CHECK(status IN ('pending', 'active', 'suspended')),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    // Table des voitures
    $db->exec("CREATE TABLE IF NOT EXISTS cars (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        agency_id INTEGER NOT NULL,
        make TEXT NOT NULL,
        model TEXT NOT NULL,
        year INTEGER,
        color TEXT,
        plate_number TEXT UNIQUE,
        price_per_day DECIMAL(10,2) NOT NULL,
        available BOOLEAN DEFAULT 1,
        description TEXT,
        image_path TEXT,
        last_maintenance_date DATE,
        next_maintenance_date DATE,
        mileage INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
    )");
    
    // Table des réservations
    $db->exec("CREATE TABLE IF NOT EXISTS reservations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        car_id INTEGER NOT NULL,
        customer_id INTEGER NOT NULL,
        customer_name TEXT NOT NULL,
        customer_email TEXT NOT NULL,
        customer_phone TEXT,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        total_price DECIMAL(10,2) NOT NULL,
        status TEXT DEFAULT 'pending' CHECK(status IN ('pending', 'confirmed', 'cancelled', 'completed')),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
        FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Table des maintenances (NOUVELLE TABLE)
    $db->exec("CREATE TABLE IF NOT EXISTS maintenances (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        car_id INTEGER NOT NULL,
        mechanic_id INTEGER NOT NULL,
        maintenance_type TEXT NOT NULL CHECK(maintenance_type IN ('oil_change', 'brake_replacement', 'tire_rotation', 'engine_check', 'battery_replacement', 'filter_replacement', 'other')),
        maintenance_date DATE NOT NULL,
        description TEXT,
        cost DECIMAL(10,2),
        next_maintenance_date DATE,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
        FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Insertion des données par défaut si les tables sont vides
    $userCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    if ($userCount == 0) {
        // Mot de passe hashé pour admin
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $agencyPass = password_hash('agency123', PASSWORD_DEFAULT);
        $mechanicPass = password_hash('mechanic123', PASSWORD_DEFAULT);
        $customerPass = password_hash('customer123', PASSWORD_DEFAULT);
        
        // Insertion de l'administrateur
        $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Administrateur', 'admin@example.com', $adminPass, 'admin']);
        $adminId = $db->lastInsertId();
        
        // Insertion d'un gestionnaire d'agence
        $stmt->execute(['Manager Agence 1', 'agency1@example.com', $agencyPass, 'agency']);
        $manager1Id = $db->lastInsertId();
        
        // Insertion d'un mécanicien
        $stmt->execute(['Mécanicien Test', 'mechanic@example.com', $mechanicPass, 'mechanic']);
        $mechanicId = $db->lastInsertId();
        
        // Insertion d'un client test
        $stmt->execute(['Client Test', 'customer@example.com', $customerPass, 'customer']);
        $customerId = $db->lastInsertId();
        
        // Insertion d'une deuxième agence
        $stmt->execute(['Manager Agence 2', 'agency2@example.com', $agencyPass, 'agency']);
        $manager2Id = $db->lastInsertId();
        
        // Insertion d'un deuxième mécanicien
        $stmt->execute(['Mécanicien 2', 'mechanic2@example.com', $mechanicPass, 'mechanic']);
        $mechanic2Id = $db->lastInsertId();
        
        // Insertion des agences
        $stmt = $db->prepare("INSERT INTO agencies (name, address, city, phone, email, manager_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Agence Paris Centre', '123 Rue de Paris', 'Paris', '01 23 45 67 89', 'paris@yacineagency.com', $manager1Id, 'active']);
        $agency1Id = $db->lastInsertId();
        
        $stmt->execute(['Agence Lyon Part-Dieu', '456 Avenue Lyon', 'Lyon', '04 56 78 90 12', 'lyon@yacineagency.com', $manager2Id, 'active']);
        $agency2Id = $db->lastInsertId();
        
        // Mise à jour des users avec leur agency_id
        $db->exec("UPDATE users SET agency_id = $agency1Id WHERE id = $manager1Id");
        $db->exec("UPDATE users SET agency_id = $agency1Id WHERE id = $mechanicId");
        $db->exec("UPDATE users SET agency_id = $agency2Id WHERE id = $manager2Id");
        $db->exec("UPDATE users SET agency_id = $agency2Id WHERE id = $mechanic2Id");
        
        // Insertion des voitures (incluant des Porsches)
        $cars = [
            [$agency1Id, 'Porsche', '911 Carrera', 2023, 'Noire', 'YA-911-CD', 250.00, 1, 'Iconique sportive allemande avec moteur plat-6 et performance exceptionnelle'],
            [$agency1Id, 'Porsche', 'Cayenne', 2023, 'Blanche', 'YA-789-GH', 180.00, 1, 'SUV de luxe alliant performance et confort familial'],
            [$agency1Id, 'Toyota', 'Corolla', 2022, 'Noire', 'AB-123-CD', 45.00, 1, 'Voiture familiale économique avec faible consommation'],
            [$agency1Id, 'BMW', 'Série 3', 2023, 'Blanche', 'EF-456-GH', 85.00, 1, 'Berline luxueuse avec tous les équipements'],
            [$agency1Id, 'Renault', 'Clio', 2021, 'Bleue', 'IJ-789-KL', 35.00, 1, 'Citadine parfaite pour la ville'],
            [$agency2Id, 'Porsche', 'Panamera', 2023, 'Rouge', 'YA-456-PA', 220.00, 1, 'Berline sportive 4 portes avec intérieur haut de gamme'],
            [$agency2Id, 'Mercedes', 'Classe A', 2023, 'Noire', 'MN-012-OP', 75.00, 1, 'Compacte premium avec intérieur high-tech'],
            [$agency2Id, 'Peugeot', '3008', 2022, 'Grise', 'QR-345-ST', 60.00, 1, 'SUV familial spacieux et confortable'],
            [$agency2Id, 'Tesla', 'Model 3', 2023, 'Rouge', 'UV-678-WX', 95.00, 1, 'Voiture électrique avec autonomie de 500km'],
        ];
        
        $stmt = $db->prepare("INSERT INTO cars (agency_id, make, model, year, color, plate_number, price_per_day, available, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($cars as $car) {
            $stmt->execute($car);
        }
    }
}

// Initialisation de la BD au premier accès
initDatabase();

// Fonctions utilitaires
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function isAdmin() {
    return isLoggedIn() && getUserRole() === 'admin';
}

function isAgency() {
    return isLoggedIn() && getUserRole() === 'agency';
}

function isMechanic() {
    return isLoggedIn() && getUserRole() === 'mechanic';
}

function isCustomer() {
    return isLoggedIn() && (getUserRole() === 'customer' || getUserRole() === 'temp_customer');
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserAgencyId() {
    return $_SESSION['agency_id'] ?? null;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Gestion des actions
$action = $_GET['action'] ?? 'home';
$pageTitle = SITE_NAME;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        // Connexion
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['agency_id'] = $user['agency_id'];
            
            // Redirection selon le rôle
            if ($user['role'] === 'admin') {
                redirect('?action=admin_dashboard');
            } elseif ($user['role'] === 'agency') {
                redirect('?action=agency_dashboard');
            } elseif ($user['role'] === 'mechanic') {
                redirect('?action=mechanic_dashboard');
            } else {
                redirect('?action=profile');
            }
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    } elseif (isset($_POST['register'])) {
        // Inscription
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $phone = sanitize($_POST['phone']);
        $role = 'customer'; // Par défaut
        
        if ($password !== $confirm_password) {
            $error = "Les mots de passe ne correspondent pas";
        } else {
            $db = getDB();
            
            // Vérifier si l'email existe déjà
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = "Cet email est déjà utilisé";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $password_hash, $phone, $role]);
                
                $userId = $db->lastInsertId();
                
                $_SESSION['user_id'] = $userId;
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
                
                redirect('?action=profile');
            }
        }
    } elseif (isset($_POST['logout'])) {
        // Déconnexion
        session_destroy();
        redirect('?action=home');
    } elseif (isset($_POST['add_car'])) {
        // Ajouter une voiture (agence)
        if (!isAgency()) {
            $error = "Accès non autorisé";
        } else {
            $make = sanitize($_POST['make']);
            $model = sanitize($_POST['model']);
            $year = (int)$_POST['year'];
            $color = sanitize($_POST['color']);
            $plate_number = sanitize($_POST['plate_number']);
            $price_per_day = (float)$_POST['price_per_day'];
            $description = sanitize($_POST['description']);
            $available = isset($_POST['available']) ? 1 : 0;
            $agency_id = getCurrentUserAgencyId();
            
            // Gestion de l'image
            $image_path = null;
            if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === 0) {
                $uploadDir = UPLOAD_DIR;
                $fileName = uniqid() . '_' . basename($_FILES['car_image']['name']);
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['car_image']['tmp_name'], $targetPath)) {
                    $image_path = $targetPath;
                }
            }
            
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO cars (agency_id, make, model, year, color, plate_number, price_per_day, available, description, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$agency_id, $make, $model, $year, $color, $plate_number, $price_per_day, $available, $description, $image_path]);
            
            $success = "Voiture ajoutée avec succès";
        }
    } elseif (isset($_POST['edit_car'])) {
        // Modifier une voiture (agence)
        if (!isAgency()) {
            $error = "Accès non autorisé";
        } else {
            $car_id = (int)$_POST['car_id'];
            $make = sanitize($_POST['make']);
            $model = sanitize($_POST['model']);
            $year = (int)$_POST['year'];
            $color = sanitize($_POST['color']);
            $plate_number = sanitize($_POST['plate_number']);
            $price_per_day = (float)$_POST['price_per_day'];
            $description = sanitize($_POST['description']);
            $available = isset($_POST['available']) ? 1 : 0;
            $agency_id = getCurrentUserAgencyId();
            
            $db = getDB();
            
            // Vérifier que la voiture appartient à l'agence
            $stmt = $db->prepare("SELECT id FROM cars WHERE id = ? AND agency_id = ?");
            $stmt->execute([$car_id, $agency_id]);
            
            if ($stmt->fetch()) {
                // Gestion de l'image
                $image_path = null;
                if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === 0) {
                    $uploadDir = UPLOAD_DIR;
                    $fileName = uniqid() . '_' . basename($_FILES['car_image']['name']);
                    $targetPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['car_image']['tmp_name'], $targetPath)) {
                        $image_path = $targetPath;
                        $stmt = $db->prepare("UPDATE cars SET image_path = ? WHERE id = ?");
                        $stmt->execute([$image_path, $car_id]);
                    }
                }
                
                $stmt = $db->prepare("UPDATE cars SET make = ?, model = ?, year = ?, color = ?, plate_number = ?, price_per_day = ?, available = ?, description = ? WHERE id = ?");
                $stmt->execute([$make, $model, $year, $color, $plate_number, $price_per_day, $available, $description, $car_id]);
                
                $success = "Voiture modifiée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à modifier cette voiture";
            }
        }
    } elseif (isset($_POST['delete_car'])) {
        // Supprimer une voiture (agence)
        if (!isAgency()) {
            $error = "Accès non autorisé";
        } else {
            $car_id = (int)$_POST['car_id'];
            $agency_id = getCurrentUserAgencyId();
            
            $db = getDB();
            
            // Vérifier que la voiture appartient à l'agence
            $stmt = $db->prepare("SELECT id FROM cars WHERE id = ? AND agency_id = ?");
            $stmt->execute([$car_id, $agency_id]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("DELETE FROM cars WHERE id = ?");
                $stmt->execute([$car_id]);
                $success = "Voiture supprimée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à supprimer cette voiture";
            }
        }
    } elseif (isset($_POST['add_maintenance'])) {
        // Ajouter une maintenance (mécanicien)
        if (!isMechanic()) {
            $error = "Accès non autorisé";
        } else {
            $car_id = (int)$_POST['car_id'];
            $mechanic_id = getCurrentUserId();
            $maintenance_type = sanitize($_POST['maintenance_type']);
            $maintenance_date = sanitize($_POST['maintenance_date']);
            $description = sanitize($_POST['description']);
            $cost = (float)$_POST['cost'];
            $next_maintenance_date = !empty($_POST['next_maintenance_date']) ? sanitize($_POST['next_maintenance_date']) : null;
            $notes = sanitize($_POST['notes']);
            
            $db = getDB();
            
            // Vérifier que la voiture appartient à l'agence du mécanicien
            $stmt = $db->prepare("SELECT id FROM cars WHERE id = ? AND agency_id = ?");
            $stmt->execute([$car_id, getCurrentUserAgencyId()]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("INSERT INTO maintenances (car_id, mechanic_id, maintenance_type, maintenance_date, description, cost, next_maintenance_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$car_id, $mechanic_id, $maintenance_type, $maintenance_date, $description, $cost, $next_maintenance_date, $notes]);
                
                // Mettre à jour la date de dernière maintenance de la voiture
                $stmt = $db->prepare("UPDATE cars SET last_maintenance_date = ?, next_maintenance_date = ? WHERE id = ?");
                $stmt->execute([$maintenance_date, $next_maintenance_date, $car_id]);
                
                $success = "Maintenance ajoutée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à ajouter une maintenance pour cette voiture";
            }
        }
    } elseif (isset($_POST['edit_maintenance'])) {
        // Modifier une maintenance (mécanicien)
        if (!isMechanic()) {
            $error = "Accès non autorisé";
        } else {
            $maintenance_id = (int)$_POST['maintenance_id'];
            $maintenance_type = sanitize($_POST['maintenance_type']);
            $maintenance_date = sanitize($_POST['maintenance_date']);
            $description = sanitize($_POST['description']);
            $cost = (float)$_POST['cost'];
            $next_maintenance_date = !empty($_POST['next_maintenance_date']) ? sanitize($_POST['next_maintenance_date']) : null;
            $notes = sanitize($_POST['notes']);
            
            $db = getDB();
            
            // Vérifier que la maintenance appartient au mécanicien connecté
            $stmt = $db->prepare("SELECT m.id FROM maintenances m JOIN cars c ON m.car_id = c.id WHERE m.id = ? AND m.mechanic_id = ? AND c.agency_id = ?");
            $stmt->execute([$maintenance_id, getCurrentUserId(), getCurrentUserAgencyId()]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("UPDATE maintenances SET maintenance_type = ?, maintenance_date = ?, description = ?, cost = ?, next_maintenance_date = ?, notes = ? WHERE id = ?");
                $stmt->execute([$maintenance_type, $maintenance_date, $description, $cost, $next_maintenance_date, $notes, $maintenance_id]);
                
                // Mettre à jour la date de dernière maintenance de la voiture
                $stmt = $db->prepare("UPDATE cars SET last_maintenance_date = (SELECT MAX(maintenance_date) FROM maintenances WHERE car_id = (SELECT car_id FROM maintenances WHERE id = ?)) WHERE id = (SELECT car_id FROM maintenances WHERE id = ?)");
                $stmt->execute([$maintenance_id, $maintenance_id]);
                
                $success = "Maintenance modifiée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à modifier cette maintenance";
            }
        }
    } elseif (isset($_POST['delete_maintenance'])) {
        // Supprimer une maintenance (mécanicien)
        if (!isMechanic()) {
            $error = "Accès non autorisé";
        } else {
            $maintenance_id = (int)$_POST['maintenance_id'];
            
            $db = getDB();
            
            // Vérifier que la maintenance appartient au mécanicien connecté
            $stmt = $db->prepare("SELECT m.id FROM maintenances m JOIN cars c ON m.car_id = c.id WHERE m.id = ? AND m.mechanic_id = ? AND c.agency_id = ?");
            $stmt->execute([$maintenance_id, getCurrentUserId(), getCurrentUserAgencyId()]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("DELETE FROM maintenances WHERE id = ?");
                $stmt->execute([$maintenance_id]);
                $success = "Maintenance supprimée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à supprimer cette maintenance";
            }
        }
    } elseif (isset($_POST['add_agency'])) {
        // Ajouter une agence (admin)
        if (!isAdmin()) {
            $error = "Accès non autorisé";
        } else {
            $name = sanitize($_POST['name']);
            $address = sanitize($_POST['address']);
            $city = sanitize($_POST['city']);
            $phone = sanitize($_POST['phone']);
            $email = sanitize($_POST['email']);
            $manager_name = sanitize($_POST['manager_name']);
            $manager_email = sanitize($_POST['manager_email']);
            $manager_password = $_POST['manager_password'];
            $status = sanitize($_POST['status']);
            
            $db = getDB();
            
            // Créer le compte manager
            $manager_password_hash = password_hash($manager_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'agency')");
            $stmt->execute([$manager_name, $manager_email, $manager_password_hash]);
            $manager_id = $db->lastInsertId();
            
            // Créer l'agence
            $stmt = $db->prepare("INSERT INTO agencies (name, address, city, phone, email, manager_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $address, $city, $phone, $email, $manager_id, $status]);
            $agency_id = $db->lastInsertId();
            
            // Mettre à jour le manager avec l'ID de l'agence
            $stmt = $db->prepare("UPDATE users SET agency_id = ? WHERE id = ?");
            $stmt->execute([$agency_id, $manager_id]);
            
            // Demander à l'admin s'il veut ajouter un mécanicien
            if (isset($_POST['add_mechanic']) && $_POST['add_mechanic'] === 'yes') {
                $mechanic_name = sanitize($_POST['mechanic_name']);
                $mechanic_email = sanitize($_POST['mechanic_email']);
                $mechanic_password = $_POST['mechanic_password'];
                
                $mechanic_password_hash = password_hash($mechanic_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role, agency_id) VALUES (?, ?, ?, 'mechanic', ?)");
                $stmt->execute([$mechanic_name, $mechanic_email, $mechanic_password_hash, $agency_id]);
            }
            
            $success = "Agence ajoutée avec succès";
        }
    } elseif (isset($_POST['edit_agency'])) {
        // Modifier une agence (admin)
        if (!isAdmin()) {
            $error = "Accès non autorisé";
        } else {
            $agency_id = (int)$_POST['agency_id'];
            $name = sanitize($_POST['name']);
            $address = sanitize($_POST['address']);
            $city = sanitize($_POST['city']);
            $phone = sanitize($_POST['phone']);
            $email = sanitize($_POST['email']);
            $status = sanitize($_POST['status']);
            
            $db = getDB();
            
            // Mettre à jour l'agence
            $stmt = $db->prepare("UPDATE agencies SET name = ?, address = ?, city = ?, phone = ?, email = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $address, $city, $phone, $email, $status, $agency_id]);
            
            $success = "Agence modifiée avec succès";
        }
    } elseif (isset($_POST['delete_agency'])) {
        // Supprimer une agence (admin)
        if (!isAdmin()) {
            $error = "Accès non autorisé";
        } else {
            $agency_id = (int)$_POST['agency_id'];
            
            $db = getDB();
            
            // Récupérer le manager_id avant suppression
            $stmt = $db->prepare("SELECT manager_id FROM agencies WHERE id = ?");
            $stmt->execute([$agency_id]);
            $agency = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($agency) {
                $manager_id = $agency['manager_id'];
                
                // Supprimer l'agence (cascade supprimera les voitures)
                $stmt = $db->prepare("DELETE FROM agencies WHERE id = ?");
                $stmt->execute([$agency_id]);
                
                // Supprimer le manager et les mécaniciens associés
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? OR (agency_id = ? AND role IN ('agency', 'mechanic'))");
                $stmt->execute([$manager_id, $agency_id]);
                
                $success = "Agence supprimée avec succès";
            }
        }
    } elseif (isset($_POST['reserve_car'])) {
        // Réserver une voiture - SANS CONNEXION REQUISE MAIS MODIFIÉ: maintenant besoin de connexion
        if (!isLoggedIn()) {
            $error = "Vous devez être connecté pour réserver une voiture. Veuillez vous connecter ou créer un compte.";
        } else {
            $car_id = (int)$_POST['car_id'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $customer_name = sanitize($_POST['customer_name']);
            $customer_email = sanitize($_POST['customer_email']);
            $customer_phone = sanitize($_POST['customer_phone']);
            $customer_id = getCurrentUserId();
            
            // Vérifier que la voiture est disponible
            $db = getDB();
            $stmt = $db->prepare("SELECT price_per_day FROM cars WHERE id = ? AND available = 1");
            $stmt->execute([$car_id]);
            $car = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($car) {
                // Calculer le nombre de jours et le prix total
                $start = new DateTime($start_date);
                $end = new DateTime($end_date);
                $interval = $start->diff($end);
                $days = $interval->days + 1; // Inclure le jour de début
                $total_price = $days * $car['price_per_day'];
                
                // Créer la réservation
                $stmt = $db->prepare("INSERT INTO reservations (car_id, customer_id, customer_name, customer_email, customer_phone, start_date, end_date, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$car_id, $customer_id, $customer_name, $customer_email, $customer_phone, $start_date, $end_date, $total_price]);
                
                // Mettre à jour la disponibilité de la voiture
                $stmt = $db->prepare("UPDATE cars SET available = 0 WHERE id = ?");
                $stmt->execute([$car_id]);
                
                $reservation_id = $db->lastInsertId();
                $success = "Réservation effectuée avec succès ! Votre numéro de réservation est #$reservation_id";
            } else {
                $error = "Cette voiture n'est pas disponible pour la réservation";
            }
        }
    } elseif (isset($_POST['confirm_reservation'])) {
        // Confirmer une réservation (agence)
        if (!isAgency()) {
            $error = "Accès non autorisé";
        } else {
            $reservation_id = (int)$_POST['reservation_id'];
            $agency_id = getCurrentUserAgencyId();
            
            $db = getDB();
            
            // Vérifier que la réservation concerne une voiture de l'agence
            $stmt = $db->prepare("SELECT r.id FROM reservations r JOIN cars c ON r.car_id = c.id WHERE r.id = ? AND c.agency_id = ?");
            $stmt->execute([$reservation_id, $agency_id]);
            
            if ($stmt->fetch()) {
                $stmt = $db->prepare("UPDATE reservations SET status = 'confirmed' WHERE id = ?");
                $stmt->execute([$reservation_id]);
                
                $success = "Réservation confirmée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à confirmer cette réservation";
            }
        }
    } elseif (isset($_POST['delete_reservation'])) {
        // Supprimer une réservation (agence) - NOUVELLE FONCTIONNALITÉ
        if (!isAgency()) {
            $error = "Accès non autorisé";
        } else {
            $reservation_id = (int)$_POST['reservation_id'];
            $agency_id = getCurrentUserAgencyId();
            
            $db = getDB();
            
            // Vérifier que la réservation concerne une voiture de l'agence
            $stmt = $db->prepare("SELECT r.id, r.car_id FROM reservations r JOIN cars c ON r.car_id = c.id WHERE r.id = ? AND c.agency_id = ?");
            $stmt->execute([$reservation_id, $agency_id]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reservation) {
                // Supprimer la réservation
                $stmt = $db->prepare("DELETE FROM reservations WHERE id = ?");
                $stmt->execute([$reservation_id]);
                
                // Remettre la voiture en disponibilité
                $stmt = $db->prepare("UPDATE cars SET available = 1 WHERE id = ?");
                $stmt->execute([$reservation['car_id']]);
                
                $success = "Réservation supprimée avec succès";
            } else {
                $error = "Vous n'êtes pas autorisé à supprimer cette réservation";
            }
        }
    }
}

// Déterminer la page à afficher
switch ($action) {
    case 'home':
        $pageTitle = "Accueil - " . SITE_NAME;
        break;
    case 'cars':
        $pageTitle = "Nos Voitures - " . SITE_NAME;
        break;
    case 'agencies':
        $pageTitle = "Nos Agences - " . SITE_NAME;
        break;
    case 'login':
        $pageTitle = "Connexion - " . SITE_NAME;
        break;
    case 'register':
        $pageTitle = "Inscription - " . SITE_NAME;
        break;
    case 'profile':
        if (!isLoggedIn()) redirect('?action=login');
        $pageTitle = "Mon Profil - " . SITE_NAME;
        break;
    case 'admin_dashboard':
        if (!isAdmin()) redirect('?action=login');
        $pageTitle = "Tableau de bord Admin - " . SITE_NAME;
        break;
    case 'agency_dashboard':
        if (!isAgency()) redirect('?action=login');
        $pageTitle = "Tableau de bord Agence - " . SITE_NAME;
        break;
    case 'mechanic_dashboard':
        if (!isMechanic()) redirect('?action=login');
        $pageTitle = "Tableau de bord Mécanicien - " . SITE_NAME;
        break;
    case 'logout':
        session_destroy();
        redirect('?action=home');
        break;
    default:
        $pageTitle = SITE_NAME;
        $action = 'home';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <style>
        /* Styles CSS de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            line-height: 1.6;
            color: #333;
        }
        
        /* Navigation */
        .navbar {
            background-color: white;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo-text {
            font-weight: bold;
            font-size: 1.5rem;
            color: #2c3e50;
            text-decoration: none;
        }
        
        .brand-highlight {
            color: #e74c3c;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
            gap: 1rem;
        }
        
        .nav-menu a {
            color: #333;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
        }
        
        .nav-menu a:hover, .nav-menu a.active {
            background-color: #e74c3c;
            color: white;
        }
        
        /* Layout */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: -10px;
        }
        
        .col-md-3, .col-md-4, .col-md-6, .col-md-8, .col-md-9, .col-md-12 {
            padding: 10px;
        }
        
        .col-md-3 { width: 25%; }
        .col-md-4 { width: 33.333%; }
        .col-md-6 { width: 50%; }
        .col-md-8 { width: 66.666%; }
        .col-md-9 { width: 75%; }
        .col-md-12 { width: 100%; }
        
        /* Cartes */
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .card-img-top {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        /* Boutons */
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #e74c3c;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-outline-primary {
            background: transparent;
            border: 1px solid #e74c3c;
            color: #e74c3c;
        }
        
        .btn-outline-secondary {
            background: transparent;
            border: 1px solid #6c757d;
            color: #6c757d;
        }
        
        /* Formulaires */
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .mb-3 {
            margin-bottom: 1rem;
        }
        
        /* Tableaux */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        
        .table th {
            background-color: #f8f9fa;
        }
        
        /* Alertes */
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .bg-success { background: #28a745; color: white; }
        .bg-danger { background: #dc3545; color: white; }
        .bg-warning { background: #ffc107; color: #212529; }
        .bg-info { background: #17a2b8; color: white; }
        .bg-primary { background: #007bff; color: white; }
        .bg-secondary { background: #6c757d; color: white; }
        
        /* Dashboard cards */
        .dashboard-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        
        /* Footer */
        .footer {
            background-color: #2c3e50;
            color: white;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        
        /* Utilitaires */
        .text-center { text-align: center; }
        .mt-3 { margin-top: 1rem; }
        .mt-4 { margin-top: 1.5rem; }
        .mb-4 { margin-bottom: 1.5rem; }
        .d-flex { display: flex; }
        .justify-content-between { justify-content: space-between; }
        .align-items-center { align-items: center; }
        .d-inline { display: inline; }
        .d-block { display: block; }
        .w-100 { width: 100%; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .col-md-3, .col-md-4, .col-md-6, .col-md-8, .col-md-9, .col-md-12 {
                width: 100%;
            }
            
            .nav-menu {
                flex-direction: column;
                width: 100%;
                display: none;
            }
            
            .nav-menu.show {
                display: flex;
            }
        }
        
        /* Hero section */
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 4rem 0;
            text-align: center;
            margin-bottom: 2rem;
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1001;
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 20px;
            width: 90%;
            max-width: 600px;
            border-radius: 8px;
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
        }
        
        /* Toggle menu */
        .menu-toggle {
            display: none;
            font-size: 24px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
        }
        
        /* Stat cards */
        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            color: white;
            margin-bottom: 20px;
        }
        
        .stat-card.blue { background: #3498db; }
        .stat-card.green { background: #2ecc71; }
        .stat-card.orange { background: #e67e22; }
        .stat-card.purple { background: #9b59b6; }
        
        /* Agency logo */
        .agency-logo {
            width: 80px;
            height: 80px;
            background: #e74c3c;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            margin: 0 auto 15px;
        }
        
        /* Car icon */
        .car-icon {
            font-size: 48px;
            color: #e74c3c;
            margin: 20px auto;
            display: block;
            text-align: center;
        }
        
        /* Hero content */
        .hero-content {
            max-width: 800px;
            padding: 2rem;
            background: rgba(0,0,0,0.7);
            border-radius: 10px;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 1.5rem;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab.active {
            border-bottom-color: #e74c3c;
            color: #e74c3c;
            font-weight: bold;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Maintenance status */
        .maintenance-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .maintenance-due { background: #f8d7da; color: #721c24; }
        .maintenance-ok { background: #d4edda; color: #155724; }
        .maintenance-soon { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo-container">
                <a class="logo-text" href="?action=home">
                    Yacine<span class="brand-highlight">Agency</span>
                </a>
            </div>
            
            <div class="menu-toggle" id="menuToggle">☰</div>
            
            <ul class="nav-menu" id="navMenu">
                <li><a class="<?= $action == 'home' ? 'active' : '' ?>" href="?action=home">Accueil</a></li>
                <li><a class="<?= $action == 'cars' ? 'active' : '' ?>" href="?action=cars">Voitures</a></li>
                <li><a class="<?= $action == 'agencies' ? 'active' : '' ?>" href="?action=agencies">Agences</a></li>
                
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li><a class="<?= $action == 'admin_dashboard' ? 'active' : '' ?>" href="?action=admin_dashboard">Admin</a></li>
                    <?php elseif (isAgency()): ?>
                        <li><a class="<?= $action == 'agency_dashboard' ? 'active' : '' ?>" href="?action=agency_dashboard">Tableau de bord</a></li>
                    <?php elseif (isMechanic()): ?>
                        <li><a class="<?= $action == 'mechanic_dashboard' ? 'active' : '' ?>" href="?action=mechanic_dashboard">Tableau de bord</a></li>
                    <?php endif; ?>
                <?php endif; ?>
                
                <li class="nav-user">
                    <?php if (isLoggedIn()): ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span>👤 <?= $_SESSION['name'] ?></span>
                            <form method="post" style="display: inline;">
                                <button type="submit" name="logout" class="btn btn-outline-primary btn-sm">Déconnexion</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <a class="<?= $action == 'login' ? 'active' : '' ?>" href="?action=login">Connexion</a>
                        <a class="<?= $action == 'register' ? 'active' : '' ?>" href="?action=register">Inscription</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Messages d'alerte -->
    <?php if (isset($error)): ?>
        <div class="container mt-3">
            <div class="alert alert-danger">
                <?= $error ?>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="container mt-3">
            <div class="alert alert-success">
                <?= $success ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Contenu principal -->
    <main class="container my-4">
        <?php
        // Inclusion du contenu en fonction de l'action
        switch ($action) {
            case 'home':
                includeHomePage();
                break;
            case 'cars':
                includeCarsPage();
                break;
            case 'agencies':
                includeAgenciesPage();
                break;
            case 'login':
                includeLoginPage();
                break;
            case 'register':
                includeRegisterPage();
                break;
            case 'profile':
                includeProfilePage();
                break;
            case 'admin_dashboard':
                includeAdminDashboard();
                break;
            case 'agency_dashboard':
                includeAgencyDashboard();
                break;
            case 'mechanic_dashboard':
                includeMechanicDashboard();
                break;
        }
        ?>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Yacine Agency</h5>
                    <p>Votre partenaire premium pour la location de voitures de luxe et sportives. Des agences partout en France.</p>
                </div>
                <div class="col-md-4">
                    <h5>Liens rapides</h5>
                    <ul style="list-style: none; padding: 0;">
                        <li><a href="?action=home" style="color: white;">Accueil</a></li>
                        <li><a href="?action=cars" style="color: white;">Voitures</a></li>
                        <li><a href="?action=agencies" style="color: white;">Agences</a></li>
                        <li><a href="?action=login" style="color: white;">Connexion</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <p>📞 01 23 45 67 89</p>
                    <p>✉️ contact@yacineagency.com</p>
                    <p>📍 Paris, Lyon, Marseille</p>
                </div>
            </div>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 20px 0;">
            <div class="text-center">
                <p>&copy; <?= date('Y') ?> Yacine Agency. Tous droits réservés.</p>
                <p class="small">Location de voitures de luxe - Porsche, Mercedes, BMW et plus encore</p>
            </div>
        </div>
    </footer>

    <!-- Modal de réservation -->
    <div class="modal" id="reservationModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 id="reservationTitle">Réserver une voiture</h3>
                <span class="close" onclick="hideModal('reservationModal')">&times;</span>
            </div>
            <form method="post" id="reservationForm">
                <input type="hidden" name="car_id" id="reservationCarId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Voiture</label>
                        <input type="text" id="reservationCarName" class="form-control" readonly>
                    </div>
                    
                    <h4 style="margin-bottom: 1rem; color: #e74c3c;">Vos informations</h4>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Votre nom *</label>
                            <input type="text" name="customer_name" class="form-control" required 
                                   value="<?= isLoggedIn() ? $_SESSION['name'] : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Votre email *</label>
                            <input type="email" name="customer_email" class="form-control" required 
                                   value="<?= isLoggedIn() ? $_SESSION['email'] : '' ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Votre téléphone *</label>
                        <input type="tel" name="customer_phone" class="form-control" required>
                    </div>
                    
                    <h4 style="margin-bottom: 1rem; color: #e74c3c;">Dates de location</h4>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Date de début *</label>
                            <input type="date" name="start_date" id="startDate" class="form-control" required 
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date de fin *</label>
                            <input type="date" name="end_date" id="endDate" class="form-control" required 
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Prix par jour</label>
                        <input type="text" id="dailyPrice" class="form-control" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Prix total estimé</label>
                        <input type="text" id="totalPrice" class="form-control" readonly>
                    </div>
                    
                    <?php if (!isLoggedIn()): ?>
                    <div class="alert alert-warning">
                        <small>
                            <strong>⚠️ Attention :</strong> Vous devez être connecté pour réserver une voiture.
                            <br>Veuillez vous connecter ou créer un compte.
                        </small>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-outline-secondary" onclick="hideModal('reservationModal')">Annuler</button>
                    <?php if (isLoggedIn()): ?>
                        <button type="submit" name="reserve_car" class="btn btn-primary">Confirmer la réservation</button>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary" onclick="showLoginRequiredModal()">Se connecter pour réserver</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de connexion obligatoire -->
    <div class="modal" id="loginRequiredModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 style="color: #e74c3c;">🔐 Connexion requise</h3>
                <span class="close" onclick="hideModal('loginRequiredModal')">&times;</span>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 20px; font-size: 16px;">
                    Vous devez être connecté pour réserver une voiture.<br>
                    Veuillez vous connecter ou créer un compte pour continuer.
                </p>
            </div>
            <div style="display: flex; justify-content: center; gap: 15px; margin-top: 25px; padding: 20px;">
                <button type="button" class="btn btn-outline-secondary" onclick="hideModal('loginRequiredModal')">Annuler</button>
                <a href="?action=login" class="btn btn-primary" style="text-decoration: none;">Se connecter</a>
                <a href="?action=register" class="btn btn-success" style="text-decoration: none;">S'inscrire</a>
            </div>
        </div>
    </div>

    <!-- Modal d'ajout de maintenance -->
    <div class="modal" id="addMaintenanceModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Ajouter une maintenance</h3>
                <span class="close" onclick="hideModal('addMaintenanceModal')">&times;</span>
            </div>
            <form method="post" id="addMaintenanceForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Voiture *</label>
                        <select name="car_id" id="maintenanceCarId" class="form-control" required>
                            <option value="">Sélectionner une voiture</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Type de maintenance *</label>
                        <select name="maintenance_type" class="form-control" required>
                            <option value="">Sélectionner un type</option>
                            <option value="oil_change">Vidange d'huile</option>
                            <option value="brake_replacement">Remplacement des freins</option>
                            <option value="tire_rotation">Rotation des pneus</option>
                            <option value="engine_check">Contrôle moteur</option>
                            <option value="battery_replacement">Remplacement batterie</option>
                            <option value="filter_replacement">Remplacement filtre</option>
                            <option value="other">Autre</option>
                        </select>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Date de maintenance *</label>
                            <input type="date" name="maintenance_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Coût (€)</label>
                            <input type="number" name="cost" class="form-control" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Détails de la maintenance effectuée..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Prochaine maintenance recommandée</label>
                        <input type="date" name="next_maintenance_date" class="form-control">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes supplémentaires</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Remarques, pièces utilisées..."></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-outline-secondary" onclick="hideModal('addMaintenanceModal')">Annuler</button>
                    <button type="submit" name="add_maintenance" class="btn btn-primary">Ajouter la maintenance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de modification de maintenance -->
    <div class="modal" id="editMaintenanceModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Modifier la maintenance</h3>
                <span class="close" onclick="hideModal('editMaintenanceModal')">&times;</span>
            </div>
            <form method="post" id="editMaintenanceForm">
                <input type="hidden" name="maintenance_id" id="editMaintenanceId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Voiture</label>
                        <input type="text" id="editMaintenanceCarName" class="form-control" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Type de maintenance *</label>
                        <select name="maintenance_type" id="editMaintenanceType" class="form-control" required>
                            <option value="oil_change">Vidange d'huile</option>
                            <option value="brake_replacement">Remplacement des freins</option>
                            <option value="tire_rotation">Rotation des pneus</option>
                            <option value="engine_check">Contrôle moteur</option>
                            <option value="battery_replacement">Remplacement batterie</option>
                            <option value="filter_replacement">Remplacement filtre</option>
                            <option value="other">Autre</option>
                        </select>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Date de maintenance *</label>
                            <input type="date" name="maintenance_date" id="editMaintenanceDate" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Coût (€)</label>
                            <input type="number" name="cost" id="editMaintenanceCost" class="form-control" step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editMaintenanceDescription" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Prochaine maintenance recommandée</label>
                        <input type="date" name="next_maintenance_date" id="editNextMaintenanceDate" class="form-control">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes supplémentaires</label>
                        <textarea name="notes" id="editMaintenanceNotes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-outline-secondary" onclick="hideModal('editMaintenanceModal')">Annuler</button>
                    <button type="submit" name="edit_maintenance" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formulaire caché pour la suppression de maintenance -->
    <form method="post" id="deleteMaintenanceForm" style="display: none;">
        <input type="hidden" name="maintenance_id" id="deleteMaintenanceId">
        <input type="hidden" name="delete_maintenance" value="1">
    </form>

    <script>
        // Menu toggle pour mobile
        document.getElementById('menuToggle').addEventListener('click', function() {
            const navMenu = document.getElementById('navMenu');
            navMenu.classList.toggle('show');
        });
        
        // Gestion des modales
        function showModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        
        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        
        // Fonction pour afficher le modal de connexion obligatoire
        function showLoginRequiredModal() {
            hideModal('reservationModal');
            showModal('loginRequiredModal');
        }
        
        // Fonction pour pré-remplir le formulaire de modification d'agence
        function editAgency(agencyId, name, address, city, phone, email, status) {
            document.getElementById('editAgencyId').value = agencyId;
            document.getElementById('editName').value = name;
            document.getElementById('editAddress').value = address;
            document.getElementById('editCity').value = city;
            document.getElementById('editPhone').value = phone;
            document.getElementById('editEmail').value = email;
            document.getElementById('editStatus').value = status;
            
            showModal('editAgencyModal');
        }
        
        // Fonction pour confirmer la suppression d'une agence
        function deleteAgency(agencyId, agencyName) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'agence "${agencyName}" ? Cette action supprimera également toutes les voitures et employés associés.`)) {
                document.getElementById('deleteAgencyId').value = agencyId;
                document.getElementById('deleteAgencyForm').submit();
            }
        }
        
        // Fonction pour modifier une voiture
        function editCar(carId, make, model, year, color, plateNumber, pricePerDay, description, available) {
            document.getElementById('editCarId').value = carId;
            document.getElementById('editMake').value = make;
            document.getElementById('editModel').value = model;
            document.getElementById('editYear').value = year;
            document.getElementById('editColor').value = color;
            document.getElementById('editPlateNumber').value = plateNumber;
            document.getElementById('editPricePerDay').value = pricePerDay;
            document.getElementById('editDescription').value = description;
            document.getElementById('editAvailable').checked = available == 1;
            
            showModal('editCarModal');
        }
        
        // Fonction pour supprimer une voiture
        function deleteCar(carId, carName) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer la voiture "${carName}" ?`)) {
                document.getElementById('deleteCarId').value = carId;
                document.getElementById('deleteCarForm').submit();
            }
        }
        
        // Fonction pour afficher le modal de réservation
        function showReservationModal(carId, pricePerDay, carName) {
            <?php if (!isLoggedIn()): ?>
                showLoginRequiredModal();
                return;
            <?php else: ?>
                document.getElementById('reservationCarId').value = carId;
                document.getElementById('reservationCarName').value = carName;
                document.getElementById('dailyPrice').value = pricePerDay + '€/jour';
                document.getElementById('reservationTitle').textContent = 'Réserver : ' + carName;
                
                // Réinitialiser les dates
                const today = new Date().toISOString().split('T')[0];
                document.getElementById('startDate').value = today;
                document.getElementById('endDate').value = today;
                document.getElementById('startDate').min = today;
                document.getElementById('endDate').min = today;
                
                // Calculer le prix total initial
                calculateTotalPrice(pricePerDay);
                
                // Pré-remplir les champs si l'utilisateur est connecté
                document.querySelector('input[name="customer_name"]').value = '<?= isLoggedIn() ? $_SESSION['name'] : '' ?>';
                document.querySelector('input[name="customer_email"]').value = '<?= isLoggedIn() ? $_SESSION['email'] : '' ?>';
                
                showModal('reservationModal');
            <?php endif; ?>
        }
        
        // Fonction pour calculer le prix total
        function calculateTotalPrice(pricePerDay) {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            if (startDate && endDate) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                const totalPrice = diffDays * pricePerDay;
                
                document.getElementById('totalPrice').value = totalPrice.toFixed(2) + '€ (' + diffDays + ' jours)';
            }
        }
        
        // Fonction pour afficher le modal d'ajout de maintenance
        function showAddMaintenanceModal() {
            // Récupérer les voitures de l'agence via AJAX
            fetch('?action=mechanic_dashboard&ajax=get_cars')
                .then(response => response.json())
                .then(cars => {
                    const select = document.getElementById('maintenanceCarId');
                    select.innerHTML = '<option value="">Sélectionner une voiture</option>';
                    
                    cars.forEach(car => {
                        const option = document.createElement('option');
                        option.value = car.id;
                        option.textContent = `${car.make} ${car.model} (${car.plate_number})`;
                        select.appendChild(option);
                    });
                    
                    showModal('addMaintenanceModal');
                });
        }
        
        // Fonction pour modifier une maintenance
        function editMaintenance(maintenanceId, carName, maintenanceType, maintenanceDate, cost, description, nextMaintenanceDate, notes) {
            document.getElementById('editMaintenanceId').value = maintenanceId;
            document.getElementById('editMaintenanceCarName').value = carName;
            document.getElementById('editMaintenanceType').value = maintenanceType;
            document.getElementById('editMaintenanceDate').value = maintenanceDate;
            document.getElementById('editMaintenanceCost').value = cost;
            document.getElementById('editMaintenanceDescription').value = description || '';
            document.getElementById('editNextMaintenanceDate').value = nextMaintenanceDate || '';
            document.getElementById('editMaintenanceNotes').value = notes || '';
            
            showModal('editMaintenanceModal');
        }
        
        // Fonction pour supprimer une maintenance
        function deleteMaintenance(maintenanceId, carName, maintenanceType) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer la maintenance "${maintenanceType}" pour la voiture ${carName} ?`)) {
                document.getElementById('deleteMaintenanceId').value = maintenanceId;
                document.getElementById('deleteMaintenanceForm').submit();
            }
        }
        
        // Fonction pour changer d'onglet
        function switchTab(tabName) {
            // Cacher tous les onglets
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Afficher l'onglet sélectionné
            document.getElementById(tabName + 'Tab').classList.add('active');
            document.querySelector('.tab[data-tab="' + tabName + '"]').classList.add('active');
        }
        
        // Fermer les modales en cliquant à l'extérieur
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        };
        
        // Ajouter les événements aux champs de date du modal de réservation
        document.getElementById('startDate')?.addEventListener('change', function() {
            const pricePerDay = parseFloat(document.getElementById('dailyPrice').value.replace('€/jour', ''));
            calculateTotalPrice(pricePerDay);
            document.getElementById('endDate').min = this.value;
        });
        
        document.getElementById('endDate')?.addEventListener('change', function() {
            const pricePerDay = parseFloat(document.getElementById('dailyPrice').value.replace('€/jour', ''));
            calculateTotalPrice(pricePerDay);
        });
    </script>
</body>
</html>

<?php
// ==================== FONCTIONS D'AFFICHAGE ====================

function includeHomePage() {
    $db = getDB();
    
    // Récupérer les voitures disponibles (priorité aux Porsches)
    $stmt = $db->query("SELECT c.*, a.name as agency_name FROM cars c JOIN agencies a ON c.agency_id = a.id WHERE c.available = 1 ORDER BY CASE WHEN c.make = 'Porsche' THEN 1 ELSE 2 END, c.created_at DESC LIMIT 6");
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les agences
    $stmt = $db->query("SELECT * FROM agencies WHERE status = 'active' LIMIT 4");
    $agencies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $totalCars = $db->query("SELECT COUNT(*) FROM cars")->fetchColumn();
    $totalAgencies = $db->query("SELECT COUNT(*) FROM agencies WHERE status = 'active'")->fetchColumn();
    $porscheCount = $db->query("SELECT COUNT(*) FROM cars WHERE make = 'Porsche'")->fetchColumn();
    ?>
    
    <section class="hero-section">
        <div class="hero-content">
            <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">L'excellence automobile à votre service</h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">Découvrez notre collection exclusive de voitures de sport et de luxe</p>
            <a href="?action=cars" class="btn btn-primary" style="font-size: 1.1rem; padding: 12px 24px;">Découvrir notre flotte</a>
        </div>
    </section>
    
    <section style="margin-bottom: 3rem;">
        <div class="row text-center">
            <div class="col-md-4">
                <div class="stat-card blue">
                    <h3><?= $totalCars ?></h3>
                    <p>Voitures</p>
                    <small><?= $porscheCount ?> Porsches</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card green">
                    <h3><?= $totalAgencies ?></h3>
                    <p>Agences</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card purple">
                    <h3>24/7</h3>
                    <p>Assistance Premium</p>
                </div>
            </div>
        </div>
    </section>
    
    <section style="margin-bottom: 3rem;">
        <h2 style="text-align: center; margin-bottom: 1rem;">Notre collection exclusive</h2>
        <p style="text-align: center; margin-bottom: 2rem;">Des véhicules haut de gamme soigneusement sélectionnés pour votre expérience de conduite</p>
        <div class="row">
            <?php foreach ($cars as $car): ?>
                <div class="col-md-4">
                    <div class="card">
                        <?php if ($car['image_path']): ?>
                            <img src="<?= $car['image_path'] ?>" class="card-img-top" alt="<?= $car['make'] . ' ' . $car['model'] ?>">
                        <?php else: ?>
                            <div class="car-icon">🚗</div>
                        <?php endif; ?>
                        <div class="card-body">
                            <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                                <?= $car['make'] . ' ' . $car['model'] ?>
                                <?php if ($car['make'] == 'Porsche'): ?>
                                    <span class="badge bg-danger">Premium</span>
                                <?php endif; ?>
                            </h3>
                            <p>
                                <small class="text-muted"><?= $car['year'] ?> • <?= $car['color'] ?></small><br>
                                <strong><?= $car['price_per_day'] ?>€/jour</strong>
                            </p>
                            <p><?= substr($car['description'], 0, 100) ?>...</p>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="badge bg-info"><?= $car['agency_name'] ?></span>
                                
                                <!-- BOUTON RÉSERVER - SEULEMENT POUR LES UTILISATEURS CONNECTÉS -->
                                <?php if (isLoggedIn()): ?>
                                    <button type="button" class="btn btn-success" onclick="showReservationModal(<?= $car['id'] ?>, <?= $car['price_per_day'] ?>, '<?= addslashes($car['make'] . ' ' . $car['model']) ?>')">
                                        Réserver maintenant
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-success" onclick="showLoginRequiredModal()">
                                        Réserver maintenant
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="?action=cars" class="btn btn-outline-primary">Voir toute la collection</a>
        </div>
    </section>
    
    <section style="margin-bottom: 3rem;">
        <h2 style="text-align: center; margin-bottom: 2rem;">Pourquoi choisir Yacine Agency ?</h2>
        <div class="row">
            <div class="col-md-4 text-center">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">💎</div>
                <h5>Véhicules Premium</h5>
                <p>Collection exclusive de voitures de sport et de luxe</p>
            </div>
            <div class="col-md-4 text-center">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">🛡️</div>
                <h5>Assurance complète</h5>
                <p>Protection tous risques incluse dans tous nos forfaits</p>
            </div>
            <div class="col-md-4 text-center">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">📞</div>
                <h5>Service 24/7</h5>
                <p>Assistance routière disponible jour et nuit</p>
            </div>
        </div>
    </section>
    
    <section style="margin-bottom: 3rem;">
        <h2 style="margin-bottom: 1rem;">Nos agences</h2>
        <div class="row">
            <?php foreach ($agencies as $agency): ?>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <div class="agency-logo"><?= substr($agency['name'], 0, 1) ?></div>
                            <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;"><?= $agency['name'] ?></h3>
                            <p>
                                📍 <?= $agency['city'] ?><br>
                                📞 <?= $agency['phone'] ?>
                            </p>
                            <a href="?action=agencies#agency-<?= $agency['id'] ?>" class="btn btn-outline-primary">Détails</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="?action=agencies" class="btn btn-outline-primary">Toutes nos agences</a>
        </div>
    </section>
    <?php
}

function includeCarsPage() {
    $db = getDB();
    
    // Filtres
    $search = $_GET['search'] ?? '';
    $agency_id = $_GET['agency'] ?? '';
    $min_price = $_GET['min_price'] ?? '';
    $max_price = $_GET['max_price'] ?? '';
    $make_filter = $_GET['make'] ?? '';
    
    // Si l'utilisateur est une agence ou un mécanicien, il ne peut voir que ses voitures
    $userAgencyId = getCurrentUserAgencyId();
    $userRole = getUserRole();
    
    // Construction de la requête
    $sql = "SELECT c.*, a.name as agency_name, a.city as agency_city FROM cars c JOIN agencies a ON c.agency_id = a.id WHERE 1=1";
    $params = [];
    
    // Si l'utilisateur est une agence ou un mécanicien, filtrer par son agence
    if (($userRole === 'agency' || $userRole === 'mechanic') && $userAgencyId) {
        $sql .= " AND c.agency_id = ?";
        $params[] = $userAgencyId;
    } else {
        // Sinon (admin, client, ou non connecté), appliquer les filtres normaux
        if ($search) {
            $sql .= " AND (c.make LIKE ? OR c.model LIKE ? OR c.description LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($agency_id && is_numeric($agency_id)) {
            $sql .= " AND c.agency_id = ?";
            $params[] = $agency_id;
        }
        
        if ($min_price && is_numeric($min_price)) {
            $sql .= " AND c.price_per_day >= ?";
            $params[] = $min_price;
        }
        
        if ($max_price && is_numeric($max_price)) {
            $sql .= " AND c.price_per_day <= ?";
            $params[] = $max_price;
        }
        
        if ($make_filter) {
            $sql .= " AND c.make = ?";
            $params[] = $make_filter;
        }
        
        // Par défaut, ne montrer que les voitures disponibles
        $sql .= " AND c.available = 1";
    }
    
    $sql .= " ORDER BY CASE WHEN c.make = 'Porsche' THEN 1 ELSE 2 END, c.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les agences pour le filtre (uniquement actives pour les clients)
    if (isAdmin()) {
        $agencies = $db->query("SELECT id, name FROM agencies")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $agencies = $db->query("SELECT id, name FROM agencies WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer les marques distinctes
    $makes = $db->query("SELECT DISTINCT make FROM cars ORDER BY make")->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div class="row">
        <div class="col-md-3">
            <div class="dashboard-card">
                <h3 style="margin-bottom: 1rem;">Filtres</h3>
                <form method="get" action="">
                    <input type="hidden" name="action" value="cars">
                    
                    <div class="mb-3">
                        <label class="form-label">Recherche</label>
                        <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Marque, modèle...">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Marque</label>
                        <select name="make" class="form-control">
                            <option value="">Toutes</option>
                            <?php foreach ($makes as $make): ?>
                                <option value="<?= $make['make'] ?>" <?= $make_filter == $make['make'] ? 'selected' : '' ?>><?= $make['make'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if (!isAgency() && !isMechanic()): ?>
                        <div class="mb-3">
                            <label class="form-label">Agence</label>
                            <select name="agency" class="form-control">
                                <option value="">Toutes</option>
                                <?php foreach ($agencies as $agency): ?>
                                    <option value="<?= $agency['id'] ?>" <?= $agency_id == $agency['id'] ? 'selected' : '' ?>><?= $agency['name'] ?></option>
                                <?php endforeach; ?>
                                </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Prix min (€)</label>
                            <input type="number" name="min_price" class="form-control" value="<?= $min_price ?>" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prix max (€)</label>
                            <input type="number" name="max_price" class="form-control" value="<?= $max_price ?>" min="0">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Filtrer</button>
                    <a href="?action=cars" class="btn btn-outline-secondary w-100" style="margin-top: 10px; display: block;">Réinitialiser</a>
                </form>
            </div>
            
            <?php if (isAgency()): ?>
                <div class="dashboard-card" style="margin-top: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;">Ajouter une voiture</h3>
                    <a href="?action=agency_dashboard#addCar" class="btn btn-success w-100">Ajouter une voiture</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-9">
            <h2 style="margin-bottom: 0.5rem;">Notre collection de véhicules</h2>
            <p style="margin-bottom: 1.5rem;">Découvrez notre sélection exclusive de voitures de sport et de luxe</p>
            
            <?php if (empty($cars)): ?>
                <div class="alert alert-info">
                    Aucune voiture ne correspond à vos critères de recherche.
                </div>
            <?php endif; ?>
            
            <div class="row">
                <?php foreach ($cars as $car): ?>
                    <div class="col-md-4">
                        <div class="card">
                            <?php if ($car['image_path']): ?>
                                <img src="<?= $car['image_path'] ?>" class="card-img-top" alt="<?= $car['make'] . ' ' . $car['model'] ?>">
                            <?php else: ?>
                                <div class="car-icon">🚗</div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                                    <?= $car['make'] . ' ' . $car['model'] ?>
                                    <?php if ($car['make'] == 'Porsche'): ?>
                                        <span class="badge bg-danger">Premium</span>
                                    <?php endif; ?>
                                </h3>
                                <p>
                                    <small><?= $car['year'] ?> • <?= $car['color'] ?></small><br>
                                    <strong><?= $car['price_per_day'] ?>€/jour</strong>
                                </p>
                                <p><?= substr($car['description'], 0, 100) ?>...</p>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                                    <span class="badge bg-info"><?= $car['agency_name'] ?> (<?= $car['agency_city'] ?>)</span>
                                    <span class="badge <?= $car['available'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $car['available'] ? 'Disponible' : 'Indisponible' ?>
                                    </span>
                                </div>
                                <div style="margin-top: 10px; text-align: center;">
                                    <small class="text-muted">Pour réserver cette voiture, rendez-vous sur la page d'accueil</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}

function includeAgenciesPage() {
    $db = getDB();
    
    // Si l'utilisateur est une agence ou un mécanicien, il ne voit que son agence
    $userAgencyId = getCurrentUserAgencyId();
    $userRole = getUserRole();
    
    if (($userRole === 'agency' || $userRole === 'mechanic') && $userAgencyId) {
        $stmt = $db->prepare("SELECT a.*, u.name as manager_name, u.email as manager_email FROM agencies a LEFT JOIN users u ON a.manager_id = u.id WHERE a.id = ? ORDER BY a.created_at DESC");
        $stmt->execute([$userAgencyId]);
    } else {
        // Sinon (admin, client, ou non connecté), voir toutes les agences
        $stmt = $db->query("SELECT a.*, u.name as manager_name, u.email as manager_email FROM agencies a LEFT JOIN users u ON a.manager_id = u.id ORDER BY a.created_at DESC");
    }
    
    $agencies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <h2 style="margin-bottom: 0.5rem;">Nos agences</h2>
    <p style="margin-bottom: 1.5rem;">Découvrez notre réseau d'agences premium à travers la France</p>
    
    <div class="row">
        <?php foreach ($agencies as $agency): 
            // Compter les voitures de l'agence
            $stmt = $db->prepare("SELECT COUNT(*) as car_count FROM cars WHERE agency_id = ? AND available = 1");
            $stmt->execute([$agency['id']]);
            $carCount = $stmt->fetch(PDO::FETCH_ASSOC)['car_count'];
            
            // Compter les Porsches
            $stmt = $db->prepare("SELECT COUNT(*) as porsche_count FROM cars WHERE agency_id = ? AND make = 'Porsche'");
            $stmt->execute([$agency['id']]);
            $porscheCount = $stmt->fetch(PDO::FETCH_ASSOC)['porsche_count'];
        ?>
            <div class="col-md-6" id="agency-<?= $agency['id'] ?>">
                <div class="dashboard-card">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="agency-logo"><?= substr($agency['name'], 0, 1) ?></div>
                        </div>
                        <div class="col-md-9">
                            <h3 style="font-size: 1.5rem; margin-bottom: 0.5rem;"><?= $agency['name'] ?></h3>
                            <p>
                                📍 <?= $agency['address'] ?>, <?= $agency['city'] ?><br>
                                📞 <?= $agency['phone'] ?><br>
                                ✉️ <?= $agency['email'] ?>
                            </p>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span class="badge bg-primary"><?= $carCount ?> voitures</span>
                                <?php if ($porscheCount > 0): ?>
                                    <span class="badge bg-danger"><?= $porscheCount ?> Porsches</span>
                                <?php endif; ?>
                                <span class="badge bg-<?= $agency['status'] == 'active' ? 'success' : ($agency['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                    <?= $agency['status'] == 'active' ? 'Active' : ($agency['status'] == 'pending' ? 'En attente' : 'Suspendue') ?>
                                </span>
                            </div>
                            <p style="font-size: 0.9rem; color: #666; margin-bottom: 0.5rem;">Manager: <?= $agency['manager_name'] ?> (<?= $agency['manager_email'] ?>)</p>
                            <div style="margin-top: 1rem;">
                                <a href="?action=cars&agency=<?= $agency['id'] ?>" class="btn btn-outline-primary">Voir les voitures</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (isAdmin()): ?>
        <div class="dashboard-card" style="margin-top: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3>Gestion des agences (Admin)</h3>
                <button type="button" class="btn btn-success" onclick="showModal('addAgencyModal')">
                    + Ajouter une agence
                </button>
            </div>
            
            <!-- Modal d'ajout d'agence -->
            <div class="modal" id="addAgencyModal">
                <div class="modal-content" style="max-width: 600px;">
                    <div class="modal-header">
                        <h3>Ajouter une nouvelle agence</h3>
                        <span class="close" onclick="hideModal('addAgencyModal')">&times;</span>
                    </div>
                    <form method="post">
                        <div class="modal-body">
                            <h4 style="margin-bottom: 1rem;">Informations de l'agence</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nom de l'agence *</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Ville *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Adresse *</label>
                                <input type="text" name="address" class="form-control" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Téléphone *</label>
                                    <input type="tel" name="phone" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Statut *</label>
                                <select name="status" class="form-control" required>
                                    <option value="active">Active</option>
                                    <option value="pending">En attente</option>
                                    <option value="suspended">Suspendue</option>
                                </select>
                            </div>
                            
                            <hr style="margin: 1.5rem 0;">
                            <h4 style="margin-bottom: 1rem;">Informations du manager</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nom du manager *</label>
                                    <input type="text" name="manager_name" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email du manager *</label>
                                    <input type="email" name="manager_email" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Mot de passe *</label>
                                    <input type="password" name="manager_password" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirmer le mot de passe *</label>
                                    <input type="password" name="manager_password_confirm" class="form-control" required>
                                </div>
                            </div>
                            
                            <hr style="margin: 1.5rem 0;">
                            <h4 style="margin-bottom: 1rem;">Ajouter un mécanicien</h4>
                            <div class="mb-3">
                                <label style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" name="add_mechanic" value="yes" id="addMechanicCheck">
                                    Ajouter un mécanicien pour cette agence
                                </label>
                            </div>
                            
                            <div id="mechanicFields" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nom du mécanicien</label>
                                        <input type="text" name="mechanic_name" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email du mécanicien</label>
                                        <input type="email" name="mechanic_email" class="form-control">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Mot de passe</label>
                                        <input type="password" name="mechanic_password" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Confirmer le mot de passe</label>
                                        <input type="password" name="mechanic_password_confirm" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                            <button type="button" class="btn btn-outline-secondary" onclick="hideModal('addAgencyModal')">Annuler</button>
                            <button type="submit" name="add_agency" class="btn btn-primary">Créer l'agence</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Modal de modification d'agence -->
            <div class="modal" id="editAgencyModal">
                <div class="modal-content" style="max-width: 600px;">
                    <div class="modal-header">
                        <h3>Modifier l'agence</h3>
                        <span class="close" onclick="hideModal('editAgencyModal')">&times;</span>
                    </div>
                    <form method="post">
                        <input type="hidden" name="agency_id" id="editAgencyId">
                        <div class="modal-body">
                            <h4 style="margin-bottom: 1rem;">Informations de l'agence</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nom de l'agence *</label>
                                    <input type="text" name="name" id="editName" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Ville *</label>
                                    <input type="text" name="city" id="editCity" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Adresse *</label>
                                    <input type="text" name="address" id="editAddress" class="form-control" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Téléphone *</label>
                                    <input type="tel" name="phone" id="editPhone" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" id="editEmail" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Statut *</label>
                                <select name="status" id="editStatus" class="form-control" required>
                                    <option value="active">Active</option>
                                    <option value="pending">En attente</option>
                                    <option value="suspended">Suspendue</option>
                                </select>
                            </div>
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                            <button type="button" class="btn btn-outline-secondary" onclick="hideModal('editAgencyModal')">Annuler</button>
                            <button type="submit" name="edit_agency" class="btn btn-primary">Enregistrer les modifications</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Formulaire caché pour la suppression -->
            <form method="post" id="deleteAgencyForm" style="display: none;">
                <input type="hidden" name="agency_id" id="deleteAgencyId">
                <input type="hidden" name="delete_agency" value="1">
            </form>
            
            <script>
                document.getElementById('addMechanicCheck').addEventListener('change', function() {
                    document.getElementById('mechanicFields').style.display = this.checked ? 'block' : 'none';
                });
            </script>
            
            <h4 style="margin: 1.5rem 0 1rem;">Liste complète des agences</h4>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Ville</th>
                            <th>Téléphone</th>
                            <th>Manager</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agencies as $agency): 
                            // Compter les voitures de l'agence
                            $stmt = $db->prepare("SELECT COUNT(*) as car_count FROM cars WHERE agency_id = ?");
                            $stmt->execute([$agency['id']]);
                            $carCount = $stmt->fetch(PDO::FETCH_ASSOC)['car_count'];
                        ?>
                            <tr>
                                <td><?= $agency['id'] ?></td>
                                <td><?= $agency['name'] ?></td>
                                <td><?= $agency['city'] ?></td>
                                <td><?= $agency['phone'] ?></td>
                                <td>
                                    <?= $agency['manager_name'] ?>
                                    <br><small><?= $agency['manager_email'] ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $agency['status'] == 'active' ? 'success' : ($agency['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                        <?= $agency['status'] == 'active' ? 'Active' : ($agency['status'] == 'pending' ? 'En attente' : 'Suspendue') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <button type="button" class="btn btn-info" onclick="editAgency(
                                            '<?= $agency['id'] ?>',
                                            '<?= addslashes($agency['name']) ?>',
                                            '<?= addslashes($agency['address']) ?>',
                                            '<?= addslashes($agency['city']) ?>',
                                            '<?= addslashes($agency['phone']) ?>',
                                            '<?= addslashes($agency['email']) ?>',
                                            '<?= $agency['status'] ?>'
                                        )">
                                            Modifier
                                        </button>
                                        <button type="button" class="btn btn-danger" onclick="deleteAgency('<?= $agency['id'] ?>', '<?= addslashes($agency['name']) ?>')">
                                            Supprimer
                                        </button>
                                        <a href="?action=cars&agency=<?= $agency['id'] ?>" class="btn btn-primary">
                                            Voitures (<?= $carCount ?>)
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php
}

function includeLoginPage() {
    ?>
    <div style="max-width: 400px; margin: 100px auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.8rem;">Connexion</h2>
        </div>
        
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            
            <div>
                <button type="submit" name="login" class="btn btn-primary" style="width: 100%;">Se connecter</button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 1rem;">
            <p>Vous n'avez pas de compte ? <a href="?action=register">S'inscrire</a></p>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <h4 style="margin-bottom: 0.5rem;">Comptes de démonstration:</h4>
            <ul style="padding-left: 20px;">
                <li>Admin: admin@example.com / admin123</li>
                <li>Agence: agency1@example.com / agency123</li>
                <li>Mécanicien: mechanic@example.com / mechanic123</li>
                <li>Client: customer@example.com / customer123</li>
            </ul>
        </div>
    </div>
    <?php
}

function includeRegisterPage() {
    ?>
    <div style="max-width: 400px; margin: 100px auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.8rem;">Inscription</h2>
        </div>
        
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nom complet *</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Téléphone *</label>
                <input type="tel" name="phone" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Mot de passe *</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Confirmer le mot de passe *</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            
            <div>
                <button type="submit" name="register" class="btn btn-primary" style="width: 100%;">S'inscrire</button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 1rem;">
            <p>Vous avez déjà un compte ? <a href="?action=login">Se connecter</a></p>
        </div>
    </div>
    <?php
}

function includeProfilePage() {
    if (!isLoggedIn()) return;
    
    $db = getDB();
    $userId = getCurrentUserId();
    
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les réservations du client
    $reservations = [];
    if (isCustomer()) {
        $stmt = $db->prepare("SELECT r.*, c.make, c.model, c.plate_number, a.name as agency_name 
                              FROM reservations r 
                              JOIN cars c ON r.car_id = c.id 
                              JOIN agencies a ON c.agency_id = a.id 
                              WHERE r.customer_id = ? 
                              ORDER BY r.created_at DESC");
        $stmt->execute([$userId]);
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ?>
    
    <div class="dashboard-card">
        <h2 style="margin-bottom: 1rem;">Mon Profil</h2>
        
        <div class="row">
            <div class="col-md-4">
                <div style="text-align: center;">
                    <div class="agency-logo" style="margin: 0 auto 1rem;"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <h3 style="font-size: 1.5rem;"><?= $user['name'] ?></h3>
                    <p style="color: #666;"><?= $user['email'] ?></p>
                    <p style="color: #666;">📞 <?= $user['phone'] ?></p>
                    <span class="badge bg-info"><?= $user['role'] ?></span>
                </div>
            </div>
            
            <div class="col-md-8">
                <h4 style="margin-bottom: 1rem;">Informations personnelles</h4>
                <table class="table">
                    <tr>
                        <th style="width: 150px;">Nom:</th>
                        <td><?= $user['name'] ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?= $user['email'] ?></td>
                    </tr>
                    <tr>
                        <th>Téléphone:</th>
                        <td><?= $user['phone'] ?></td>
                    </tr>
                    <tr>
                        <th>Rôle:</th>
                        <td><?= $user['role'] ?></td>
                    </tr>
                    <tr>
                        <th>Date d'inscription:</th>
                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <?php if (isCustomer() && !empty($reservations)): ?>
        <div class="dashboard-card" style="margin-top: 2rem;">
            <h3 style="margin-bottom: 1rem;">Mes Réservations</h3>
            
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Voiture</th>
                            <th>Plaque</th>
                            <th>Agence</th>
                            <th>Dates</th>
                            <th>Durée</th>
                            <th>Prix total</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): 
                            $start = new DateTime($reservation['start_date']);
                            $end = new DateTime($reservation['end_date']);
                            $interval = $start->diff($end);
                            $days = $interval->days + 1;
                        ?>
                            <tr>
                                <td><?= $reservation['make'] . ' ' . $reservation['model'] ?></td>
                                <td><?= $reservation['plate_number'] ?></td>
                                <td><?= $reservation['agency_name'] ?></td>
                                <td>
                                    <?= date('d/m/Y', strtotime($reservation['start_date'])) ?> -<br>
                                    <?= date('d/m/Y', strtotime($reservation['end_date'])) ?>
                                </td>
                                <td><?= $days ?> jour(s)</td>
                                <td><?= $reservation['total_price'] ?>€</td>
                                <td>
                                    <span class="badge bg-<?= $reservation['status'] == 'confirmed' ? 'success' : 
                                                          ($reservation['status'] == 'pending' ? 'warning' : 
                                                          ($reservation['status'] == 'cancelled' ? 'danger' : 'info')) ?>">
                                        <?= $reservation['status'] == 'confirmed' ? 'Confirmée' : 
                                           ($reservation['status'] == 'pending' ? 'En attente' : 
                                           ($reservation['status'] == 'cancelled' ? 'Annulée' : 'Terminée')) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php
}

function includeAdminDashboard() {
    if (!isAdmin()) return;
    
    $db = getDB();
    
    // Statistiques
    $totalAgencies = $db->query("SELECT COUNT(*) FROM agencies")->fetchColumn();
    $activeAgencies = $db->query("SELECT COUNT(*) FROM agencies WHERE status = 'active'")->fetchColumn();
    $pendingAgencies = $db->query("SELECT COUNT(*) FROM agencies WHERE status = 'pending'")->fetchColumn();
    $totalCars = $db->query("SELECT COUNT(*) FROM cars")->fetchColumn();
    $totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $porscheCount = $db->query("SELECT COUNT(*) FROM cars WHERE make = 'Porsche'")->fetchColumn();
    $totalReservations = $db->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
    
    // Récupérer les agences
    $agencies = $db->query("SELECT a.*, u.name as manager_name, u.email as manager_email FROM agencies a LEFT JOIN users u ON a.manager_id = u.id ORDER BY a.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les utilisateurs
    $users = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <h2 style="margin-bottom: 1rem;">Tableau de bord Administrateur</h2>
    
    <div class="row" style="margin-bottom: 2rem;">
        <div class="col-md-3">
            <div class="stat-card blue">
                <h3 style="font-size: 2rem;"><?= $totalAgencies ?></h3>
                <p>Agences</p>
                <small><?= $activeAgencies ?> actives</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card green">
                <h3 style="font-size: 2rem;"><?= $totalCars ?></h3>
                <p>Voitures</p>
                <small><?= $porscheCount ?> Porsches</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card purple">
                <h3 style="font-size: 2rem;"><?= $totalUsers ?></h3>
                <p>Utilisateurs</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card orange">
                <h3 style="font-size: 2rem;"><?= $totalReservations ?></h3>
                <p>Réservations</p>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="dashboard-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h4>Derniers utilisateurs</h4>
                </div>
                
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $user['name'] ?></td>
                                    <td><?= $user['email'] ?></td>
                                    <td><span class="badge bg-info"><?= $user['role'] ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="dashboard-card" style="margin-top: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Gestion des agences</h3>
            <button type="button" class="btn btn-success" onclick="showModal('addAgencyModalAdmin')">
                + Ajouter une agence
            </button>
        </div>
        
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Ville</th>
                        <th>Manager</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agencies as $agency): 
                        $carCount = $db->query("SELECT COUNT(*) FROM cars WHERE agency_id = " . $agency['id'])->fetchColumn();
                    ?>
                        <tr>
                            <td><?= $agency['id'] ?></td>
                            <td><?= $agency['name'] ?></td>
                            <td><?= $agency['city'] ?></td>
                            <td>
                                <?= $agency['manager_name'] ?>
                                <br><small><?= $agency['manager_email'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $agency['status'] == 'active' ? 'success' : ($agency['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                    <?= $agency['status'] == 'active' ? 'Active' : ($agency['status'] == 'pending' ? 'En attente' : 'Suspendue') ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <button type="button" class="btn btn-info" onclick="editAgencyAdmin(
                                        '<?= $agency['id'] ?>',
                                        '<?= addslashes($agency['name']) ?>',
                                        '<?= addslashes($agency['address']) ?>',
                                        '<?= addslashes($agency['city']) ?>',
                                        '<?= addslashes($agency['phone']) ?>',
                                        '<?= addslashes($agency['email']) ?>',
                                        '<?= $agency['status'] ?>'
                                    )">
                                        Modifier
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="deleteAgencyAdmin('<?= $agency['id'] ?>', '<?= addslashes($agency['name']) ?>')">
                                        Supprimer
                                    </button>
                                    <a href="?action=cars&agency=<?= $agency['id'] ?>" class="btn btn-primary">
                                        Voitures (<?= $carCount ?>)
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Modal d'ajout d'agence (Admin) -->
        <div class="modal" id="addAgencyModalAdmin">
            <div class="modal-content" style="max-width: 600px;">
                <div class="modal-header">
                    <h3>Ajouter une nouvelle agence</h3>
                    <span class="close" onclick="hideModal('addAgencyModalAdmin')">&times;</span>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <h4 style="margin-bottom: 1rem;">Informations de l'agence</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom de l'agence *</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ville *</label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse *</label>
                            <input type="text" name="address" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Statut *</label>
                                <select name="status" class="form-control" required>
                                <option value="active">Active</option>
                                <option value="pending">En attente</option>
                                <option value="suspended">Suspendue</option>
                            </select>
                        </div>
                        
                        <hr style="margin: 1.5rem 0;">
                        <h4 style="margin-bottom: 1rem;">Informations du manager</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom du manager *</label>
                                <input type="text" name="manager_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email du manager *</label>
                                <input type="email" name="manager_email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mot de passe *</label>
                                <input type="password" name="manager_password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmer le mot de passe *</label>
                                <input type="password" name="manager_password_confirm" class="form-control" required>
                            </div>
                        </div>
                        
                        <hr style="margin: 1.5rem 0;">
                        <h4 style="margin-bottom: 1rem;">Ajouter un mécanicien</h4>
                        <div class="mb-3">
                            <label style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="add_mechanic" value="yes" id="addMechanicCheckAdmin">
                                Ajouter un mécanicien pour cette agence
                            </label>
                        </div>
                        
                        <div id="mechanicFieldsAdmin" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nom du mécanicien</label>
                                    <input type="text" name="mechanic_name" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email du mécanicien</label>
                                    <input type="email" name="mechanic_email" class="form-control">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Mot de passe</label>
                                    <input type="password" name="mechanic_password" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirmer le mot de passe</label>
                                    <input type="password" name="mechanic_password_confirm" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                        <button type="button" class="btn btn-outline-secondary" onclick="hideModal('addAgencyModalAdmin')">Annuler</button>
                        <button type="submit" name="add_agency" class="btn btn-primary">Créer l'agence</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Modal de modification d'agence (Admin) -->
        <div class="modal" id="editAgencyModalAdmin">
            <div class="modal-content" style="max-width: 600px;">
                <div class="modal-header">
                    <h3>Modifier l'agence</h3>
                    <span class="close" onclick="hideModal('editAgencyModalAdmin')">&times;</span>
                </div>
                <form method="post">
                    <input type="hidden" name="agency_id" id="editAgencyIdAdmin">
                    <div class="modal-body">
                        <h4 style="margin-bottom: 1rem;">Informations de l'agence</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom de l'agence *</label>
                                <input type="text" name="name" id="editNameAdmin" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ville *</label>
                                <input type="text" name="city" id="editCityAdmin" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse *</label>
                            <input type="text" name="address" id="editAddressAdmin" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone *</label>
                                <input type="tel" name="phone" id="editPhoneAdmin" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" id="editEmailAdmin" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Statut *</label>
                            <select name="status" id="editStatusAdmin" class="form-control" required>
                                <option value="active">Active</option>
                                <option value="pending">En attente</option>
                                <option value="suspended">Suspendue</option>
                            </select>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                        <button type="button" class="btn btn-outline-secondary" onclick="hideModal('editAgencyModalAdmin')">Annuler</button>
                        <button type="submit" name="edit_agency" class="btn btn-primary">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Formulaire caché pour la suppression (Admin) -->
        <form method="post" id="deleteAgencyFormAdmin" style="display: none;">
            <input type="hidden" name="agency_id" id="deleteAgencyIdAdmin">
            <input type="hidden" name="delete_agency" value="1">
        </form>
        
        <script>
            document.getElementById('addMechanicCheckAdmin').addEventListener('change', function() {
                document.getElementById('mechanicFieldsAdmin').style.display = this.checked ? 'block' : 'none';
            });
            
            // Fonction pour pré-remplir le formulaire de modification d'agence (Admin)
            function editAgencyAdmin(agencyId, name, address, city, phone, email, status) {
                document.getElementById('editAgencyIdAdmin').value = agencyId;
                document.getElementById('editNameAdmin').value = name;
                document.getElementById('editAddressAdmin').value = address;
                document.getElementById('editCityAdmin').value = city;
                document.getElementById('editPhoneAdmin').value = phone;
                document.getElementById('editEmailAdmin').value = email;
                document.getElementById('editStatusAdmin').value = status;
                
                showModal('editAgencyModalAdmin');
            }
            
            // Fonction pour confirmer la suppression d'une agence (Admin)
            function deleteAgencyAdmin(agencyId, agencyName) {
                if (confirm(`Êtes-vous sûr de vouloir supprimer l'agence "${agencyName}" ? Cette action supprimera également toutes les voitures et employés associés.`)) {
                    document.getElementById('deleteAgencyIdAdmin').value = agencyId;
                    document.getElementById('deleteAgencyFormAdmin').submit();
                }
            }
        </script>
        <?php
}

function includeAgencyDashboard() {
    if (!isAgency()) return;
    
    $db = getDB();
    $agencyId = getCurrentUserAgencyId();
    
    // Récupérer les informations de l'agence
    $stmt = $db->prepare("SELECT a.*, u.name as manager_name FROM agencies a JOIN users u ON a.manager_id = u.id WHERE a.id = ?");
    $stmt->execute([$agencyId]);
    $agency = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Statistiques - SEULEMENT POUR L'AGENCE CONNECTÉE
    $totalCars = $db->query("SELECT COUNT(*) FROM cars WHERE agency_id = $agencyId")->fetchColumn();
    $availableCars = $db->query("SELECT COUNT(*) FROM cars WHERE agency_id = $agencyId AND available = 1")->fetchColumn();
    $porscheCount = $db->query("SELECT COUNT(*) FROM cars WHERE agency_id = $agencyId AND make = 'Porsche'")->fetchColumn();
    $totalReservations = $db->query("SELECT COUNT(*) FROM reservations r JOIN cars c ON r.car_id = c.id WHERE c.agency_id = $agencyId")->fetchColumn();
    
    // Récupérer les voitures de l'agence SEULEMENT
    $cars = $db->query("SELECT * FROM cars WHERE agency_id = $agencyId ORDER BY CASE WHEN make = 'Porsche' THEN 1 ELSE 2 END, available DESC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les réservations pour les voitures de l'agence
    $reservations = $db->query("SELECT r.*, c.make, c.model, c.plate_number, u.name as customer_name, r.customer_name as reservation_customer_name, r.customer_phone 
                                FROM reservations r 
                                JOIN cars c ON r.car_id = c.id 
                                LEFT JOIN users u ON r.customer_id = u.id 
                                WHERE c.agency_id = $agencyId 
                                ORDER BY r.created_at DESC 
                                LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <h2 style="margin-bottom: 1rem;">Tableau de bord - <?= $agency['name'] ?></h2>
    
    <div class="row" style="margin-bottom: 2rem;">
        <div class="col-md-3">
            <div class="stat-card blue">
                <h3 style="font-size: 2rem;"><?= $totalCars ?></h3>
                <p>Voitures totales</p>
                <small><?= $porscheCount ?> Porsches</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card green">
                <h3 style="font-size: 2rem;"><?= $availableCars ?></h3>
                <p>Voitures disponibles</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card purple">
                <h3 style="font-size: 2rem;"><?= $agency['city'] ?></h3>
                <p>Ville</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card orange">
                <h3 style="font-size: 2rem;"><?= $totalReservations ?></h3>
                <p>Réservations</p>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="dashboard-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Mes voitures</h3>
                    <button type="button" class="btn btn-success" onclick="toggleAddCarForm()">
                        + Ajouter
                    </button>
                </div>
                
                <!-- Formulaire d'ajout de voiture (caché par défaut) -->
                <div id="addCarForm" style="display: none; margin-bottom: 2rem;">
                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                        <h4 style="margin-bottom: 1rem;">Ajouter une nouvelle voiture</h4>
                        <form method="post" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Marque *</label>
                                    <input type="text" name="make" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Modèle *</label>
                                    <input type="text" name="model" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Année *</label>
                                    <input type="number" name="year" class="form-control" min="2000" max="2025" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Couleur</label>
                                    <input type="text" name="color" class="form-control">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Plaque d'immatriculation *</label>
                                    <input type="text" name="plate_number" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Prix par jour (€) *</label>
                                <input type="number" name="price_per_day" class="form-control" step="0.01" min="0" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Image de la voiture</label>
                                <input type="file" name="car_image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="mb-3">
                                <label style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" name="available" id="availableCheck" checked>
                                    Disponible à la location
                                </label>
                            </div>
                            
                            <button type="submit" name="add_car" class="btn btn-primary">Ajouter la voiture</button>
                        </form>
                    </div>
                </div>
                
                <script>
                    function toggleAddCarForm() {
                        const form = document.getElementById('addCarForm');
                        form.style.display = form.style.display === 'none' ? 'block' : 'none';
                    }
                </script>
                
                <?php if (empty($cars)): ?>
                    <div class="alert alert-info">
                        Vous n'avez pas encore ajouté de voitures.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($cars as $car): ?>
                            <div class="col-md-6">
                                <div class="card">
                                    <?php if ($car['image_path']): ?>
                                        <img src="<?= $car['image_path'] ?>" class="card-img-top" alt="<?= $car['make'] . ' ' . $car['model'] ?>">
                                    <?php else: ?>
                                        <div class="car-icon">🚗</div>
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h4 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                                            <?= $car['make'] . ' ' . $car['model'] ?>
                                            <?php if ($car['make'] == 'Porsche'): ?>
                                                <span class="badge bg-danger">Premium</span>
                                            <?php endif; ?>
                                        </h4>
                                        <p>
                                            <small><?= $car['year'] ?> • <?= $car['color'] ?></small><br>
                                            <strong><?= $car['price_per_day'] ?>€/jour</strong>
                                        </p>
                                        <p><?= substr($car['description'], 0, 100) ?>...</p>
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <?php if ($car['available']): ?>
                                                <span class="badge bg-success">Disponible</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Indisponible</span>
                                            <?php endif; ?>
                                            <div>
                                                <button type="button" class="btn btn-info" onclick="editCar(<?= $car['id'] ?>, '<?= addslashes($car['make']) ?>', '<?= addslashes($car['model']) ?>', <?= $car['year'] ?>, '<?= addslashes($car['color']) ?>', '<?= addslashes($car['plate_number']) ?>', <?= $car['price_per_day'] ?>, '<?= addslashes($car['description']) ?>', <?= $car['available'] ?>)">Modifier</button>
                                                <button type="button" class="btn btn-danger" onclick="deleteCar(<?= $car['id'] ?>, '<?= addslashes($car['make'] . ' ' . $car['model']) ?>')">Supprimer</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="dashboard-card">
                <h3 style="margin-bottom: 1rem;">Dernières réservations</h3>
                
                <?php if (empty($reservations)): ?>
                    <div class="alert alert-info">
                        Aucune réservation pour le moment.
                    </div>
                <?php else: ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($reservations as $reservation): 
                            $start = new DateTime($reservation['start_date']);
                            $end = new DateTime($reservation['end_date']);
                            $interval = $start->diff($end);
                            $days = $interval->days + 1;
                            $customerName = $reservation['reservation_customer_name'] ?: $reservation['customer_name'];
                        ?>
                            <div style="border: 1px solid #eee; border-radius: 6px; padding: 10px; margin-bottom: 10px;">
                                <strong><?= $reservation['make'] . ' ' . $reservation['model'] ?></strong><br>
                                <small>Client: <?= $customerName ?></small><br>
                                <small>Tél: <?= $reservation['customer_phone'] ?></small><br>
                                <small>Du <?= date('d/m/Y', strtotime($reservation['start_date'])) ?> au <?= date('d/m/Y', strtotime($reservation['end_date'])) ?></small><br>
                                <small><?= $days ?> jour(s) - <?= $reservation['total_price'] ?>€</small><br>
                                <span class="badge bg-<?= $reservation['status'] == 'confirmed' ? 'success' : 'warning' ?>" style="margin-top: 5px;">
                                    <?= $reservation['status'] == 'confirmed' ? 'Confirmée' : 'En attente' ?>
                                </span>
                                
                                <?php if ($reservation['status'] == 'pending'): ?>
                                <div style="margin-top: 8px; display: flex; gap: 5px;">
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="reservation_id" value="<?= $reservation['id'] ?>">
                                        <button type="submit" name="confirm_reservation" class="btn btn-success btn-sm">✓ Confirmer</button>
                                    </form>
                                    <!-- BOUTON SUPPRIMER À LA PLACE DE REFUSER -->
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="reservation_id" value="<?= $reservation['id'] ?>">
                                        <button type="submit" name="delete_reservation" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?')">🗑️ Supprimer</button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal de modification de voiture -->
    <div class="modal" id="editCarModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Modifier la voiture</h3>
                <span class="close" onclick="hideModal('editCarModal')">&times;</span>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="car_id" id="editCarId">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Marque *</label>
                            <input type="text" name="make" id="editMake" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Modèle *</label>
                            <input type="text" name="model" id="editModel" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Année *</label>
                            <input type="number" name="year" id="editYear" class="form-control" min="2000" max="2025" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Couleur</label>
                            <input type="text" name="color" id="editColor" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Plaque d'immatriculation *</label>
                            <input type="text" name="plate_number" id="editPlateNumber" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Prix par jour (€) *</label>
                        <input type="number" name="price_per_day" id="editPricePerDay" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editDescription" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Image de la voiture (laisser vide pour ne pas changer)</label>
                        <input type="file" name="car_image" class="form-control" accept="image/*">
                    </div>
                    
                    <div class="mb-3">
                        <label style="display: flex; align-items: center; gap: 8px;">
                            <input type="checkbox" name="available" id="editAvailable">
                            Disponible à la location
                        </label>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-outline-secondary" onclick="hideModal('editCarModal')">Annuler</button>
                    <button type="submit" name="edit_car" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Formulaire caché pour la suppression de voiture -->
    <form method="post" id="deleteCarForm" style="display: none;">
        <input type="hidden" name="car_id" id="deleteCarId">
        <input type="hidden" name="delete_car" value="1">
    </form>
    <?php
}

function includeMechanicDashboard() {
    if (!isMechanic()) return;
    
    $db = getDB();
    $agencyId = getCurrentUserAgencyId();
    $mechanicId = getCurrentUserId();
    
    // Récupérer les informations de l'agence
    $stmt = $db->prepare("SELECT name FROM agencies WHERE id = ?");
    $stmt->execute([$agencyId]);
    $agency = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les voitures de l'agence SEULEMENT
    $cars = $db->query("SELECT * FROM cars WHERE agency_id = $agencyId ORDER BY CASE WHEN make = 'Porsche' THEN 1 ELSE 2 END, available DESC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les maintenances effectuées par ce mécanicien
    $maintenances = $db->query("SELECT m.*, c.make, c.model, c.plate_number, c.color 
                                FROM maintenances m 
                                JOIN cars c ON m.car_id = c.id 
                                WHERE m.mechanic_id = $mechanicId 
                                ORDER BY m.maintenance_date DESC 
                                LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques pour le mécanicien
    $totalMaintenances = $db->query("SELECT COUNT(*) FROM maintenances WHERE mechanic_id = $mechanicId")->fetchColumn();
    $todayMaintenances = $db->query("SELECT COUNT(*) FROM maintenances WHERE mechanic_id = $mechanicId AND DATE(maintenance_date) = DATE('now')")->fetchColumn();
    ?>
    
    <h2 style="margin-bottom: 1rem;">Tableau de bord Mécanicien - <?= $agency['name'] ?></h2>
    
    <div class="row" style="margin-bottom: 2rem;">
        <div class="col-md-3">
            <div class="stat-card blue">
                <h3 style="font-size: 2rem;"><?= count($cars) ?></h3>
                <p>Voitures dans l'agence</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card green">
                <h3 style="font-size: 2rem;"><?= $totalMaintenances ?></h3>
                <p>Maintenances effectuées</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card orange">
                <h3 style="font-size: 2rem;"><?= $todayMaintenances ?></h3>
                <p>Maintenances aujourd'hui</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card purple">
                <h3 style="font-size: 2rem;">🔧</h3>
                <p>Mécanicien certifié</p>
            </div>
        </div>
    </div>
    
    <div class="tabs">
        <div class="tab active" data-tab="cars" onclick="switchTab('cars')">Voitures de l'agence</div>
        <div class="tab" data-tab="maintenances" onclick="switchTab('maintenances')">Historique des maintenances</div>
        <div class="tab" data-tab="addMaintenance" onclick="switchTab('addMaintenance')">Ajouter une maintenance</div>
    </div>
    
    <!-- Onglet 1: Voitures de l'agence -->
    <div id="carsTab" class="tab-content active">
        <div class="dashboard-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Véhicules de l'agence</h3>
            </div>
            
            <?php if (empty($cars)): ?>
                <div class="alert alert-info">
                    Aucune voiture dans cette agence.
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="background-color: #f8f9fa;">Voiture</th>
                                <th style="background-color: #f8f9fa;">Plaque</th>
                                <th style="background-color: #f8f9fa;">Année</th>
                                <th style="background-color: #f8f9fa;">Prix/jour</th>
                                <th style="background-color: #f8f9fa;">Statut</th>
                                <th style="background-color: #f8f9fa;">Dernière maintenance</th>
                                <th style="background-color: #f8f9fa;">Prochaine maintenance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cars as $car): 
                                // Vérifier l'état de la maintenance
                                $maintenanceStatus = 'ok';
                                $maintenanceMessage = 'À jour';
                                
                                if ($car['next_maintenance_date']) {
                                    $nextMaintenance = new DateTime($car['next_maintenance_date']);
                                    $today = new DateTime();
                                    $interval = $today->diff($nextMaintenance);
                                    
                                    if ($nextMaintenance < $today) {
                                        $maintenanceStatus = 'due';
                                        $maintenanceMessage = 'En retard';
                                    } elseif ($interval->days <= 7) {
                                        $maintenanceStatus = 'soon';
                                        $maintenanceMessage = 'Bientôt due';
                                    }
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= $car['make'] . ' ' . $car['model'] ?></strong>
                                        <br><small><?= $car['color'] ?></small>
                                    </td>
                                    <td><?= $car['plate_number'] ?></td>
                                    <td><?= $car['year'] ?></td>
                                    <td><?= $car['price_per_day'] ?>€</td>
                                    <td>
                                        <?php if ($car['available']): ?>
                                            <span class="badge bg-success">Disponible</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Indisponible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($car['last_maintenance_date']): ?>
                                            <?= date('d/m/Y', strtotime($car['last_maintenance_date'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Jamais</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($car['next_maintenance_date']): ?>
                                            <?= date('d/m/Y', strtotime($car['next_maintenance_date'])) ?>
                                            <br><span class="maintenance-badge maintenance-<?= $maintenanceStatus ?>"><?= $maintenanceMessage ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Non définie</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Onglet 2: Historique des maintenances -->
    <div id="maintenancesTab" class="tab-content">
        <div class="dashboard-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Historique de mes maintenances</h3>
            </div>
            
            <?php if (empty($maintenances)): ?>
                <div class="alert alert-info">
                    Vous n'avez pas encore effectué de maintenance.
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="background-color: #f8f9fa;">Date</th>
                                <th style="background-color: #f8f9fa;">Voiture</th>
                                <th style="background-color: #f8f9fa;">Type</th>
                                <th style="background-color: #f8f9fa;">Description</th>
                                <th style="background-color: #f8f9fa;">Coût</th>
                                <th style="background-color: #f8f9fa;">Prochaine</th>
                                <th style="background-color: #f8f9fa;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maintenances as $maintenance): 
                                $typeNames = [
                                    'oil_change' => 'Vidange d\'huile',
                                    'brake_replacement' => 'Remplacement freins',
                                    'tire_rotation' => 'Rotation pneus',
                                    'engine_check' => 'Contrôle moteur',
                                    'battery_replacement' => 'Remplacement batterie',
                                    'filter_replacement' => 'Remplacement filtre',
                                    'other' => 'Autre'
                                ];
                            ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($maintenance['maintenance_date'])) ?></td>
                                    <td>
                                        <?= $maintenance['make'] . ' ' . $maintenance['model'] ?>
                                        <br><small><?= $maintenance['plate_number'] ?></small>
                                    </td>
                                    <td><?= $typeNames[$maintenance['maintenance_type']] ?? $maintenance['maintenance_type'] ?></td>
                                    <td><?= substr($maintenance['description'] ?? '', 0, 50) ?>...</td>
                                    <td><?= $maintenance['cost'] ? $maintenance['cost'] . '€' : 'Gratuit' ?></td>
                                    <td>
                                        <?php if ($maintenance['next_maintenance_date']): ?>
                                            <?= date('d/m/Y', strtotime($maintenance['next_maintenance_date'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <button type="button" class="btn btn-info" onclick="editMaintenance(
                                                <?= $maintenance['id'] ?>,
                                                '<?= addslashes($maintenance['make'] . ' ' . $maintenance['model']) ?>',
                                                '<?= $maintenance['maintenance_type'] ?>',
                                                '<?= $maintenance['maintenance_date'] ?>',
                                                '<?= $maintenance['cost'] ?>',
                                                '<?= addslashes($maintenance['description'] ?? '') ?>',
                                                '<?= $maintenance['next_maintenance_date'] ?>',
                                                '<?= addslashes($maintenance['notes'] ?? '') ?>'
                                            )">
                                                Modifier
                                            </button>
                                            <button type="button" class="btn btn-danger" onclick="deleteMaintenance(<?= $maintenance['id'] ?>, '<?= addslashes($maintenance['make'] . ' ' . $maintenance['model']) ?>', '<?= $typeNames[$maintenance['maintenance_type']] ?? $maintenance['maintenance_type'] ?>')">
                                                Supprimer
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Onglet 3: Ajouter une maintenance -->
    <div id="addMaintenanceTab" class="tab-content">
        <div class="dashboard-card">
            <h3 style="margin-bottom: 1.5rem;">Ajouter une nouvelle maintenance</h3>
            
            <form method="post">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Voiture *</label>
                        <select name="car_id" class="form-control" required>
                            <option value="">Sélectionner une voiture</option>
                            <?php foreach ($cars as $car): ?>
                                <option value="<?= $car['id'] ?>">
                                    <?= $car['make'] . ' ' . $car['model'] ?> (<?= $car['plate_number'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Type de maintenance *</label>
                        <select name="maintenance_type" class="form-control" required>
                            <option value="">Sélectionner un type</option>
                            <option value="oil_change">Vidange d'huile</option>
                            <option value="brake_replacement">Remplacement des freins</option>
                            <option value="tire_rotation">Rotation des pneus</option>
                            <option value="engine_check">Contrôle moteur</option>
                            <option value="battery_replacement">Remplacement batterie</option>
                            <option value="filter_replacement">Remplacement filtre</option>
                            <option value="other">Autre</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Date de maintenance *</label>
                        <input type="date" name="maintenance_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Coût (€)</label>
                        <input type="number" name="cost" class="form-control" step="0.01" min="0" value="0">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Détails de la maintenance effectuée..."></textarea>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Prochaine maintenance recommandée</label>
                    <input type="date" name="next_maintenance_date" class="form-control">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Notes supplémentaires</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Remarques, pièces utilisées..."></textarea>
                </div>
                
                <button type="submit" name="add_maintenance" class="btn btn-primary">Enregistrer la maintenance</button>
            </form>
        </div>
    </div>
    <?php
}
?>