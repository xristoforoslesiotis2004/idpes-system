-- Δημιουργία Βάσης Δεδομένων
CREATE DATABASE IF NOT EXISTS `machinery_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `machinery_db`;

-- 1. Πίνακας Μηχανημάτων (machines)
CREATE TABLE IF NOT EXISTS `machines` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `serial_number` VARCHAR(50) UNIQUE NOT NULL,
    `type` VARCHAR(50) NOT NULL, -- e.g. CNC, Ρομποτική, Πρέσα, Λέβητας, Γερανός
    `status` ENUM('Active', 'Maintenance', 'Decommissioned') DEFAULT 'Active',
    `location` VARCHAR(100) NOT NULL, -- e.g. Τομέας Α, Τομέας Β, Τομέας Γ
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Πίνακας Χειριστών (operators)
CREATE TABLE IF NOT EXISTS `operators` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `license_number` VARCHAR(50) UNIQUE NOT NULL,
    `license_type` VARCHAR(100) NOT NULL, -- e.g. CNC, Ρομποτική, Πρέσα, Λέβητας, Γερανός
    `license_expiry_date` DATE NOT NULL,
    `status` ENUM('Active', 'Expired', 'Suspended') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Πίνακας Αδειών Λειτουργίας (permits)
CREATE TABLE IF NOT EXISTS `permits` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `machine_id` INT NOT NULL,
    `permit_number` VARCHAR(50) UNIQUE NOT NULL,
    `issue_date` DATE NOT NULL,
    `expiry_date` DATE NOT NULL,
    `inspector_name` VARCHAR(100) NOT NULL,
    `status` ENUM('Active', 'Expired', 'Warning') DEFAULT 'Active',
    FOREIGN KEY (`machine_id`) REFERENCES `machines`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Πίνακας Αναθέσεων Χειριστών σε Μηχανήματα (operator_assignments)
CREATE TABLE IF NOT EXISTS `operator_assignments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `machine_id` INT NOT NULL UNIQUE, -- Κάθε μηχάνημα μπορεί να έχει το πολύ έναν χειριστή
    `operator_id` INT NOT NULL UNIQUE, -- Κάθε χειριστής μπορεί να είναι ανατεθειμένος σε το πολύ ένα μηχάνημα
    `assigned_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`machine_id`) REFERENCES `machines`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`operator_id`) REFERENCES `operators`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Εισαγωγή Δειγματικών Δεδομένων (Seed Data)

-- Εισαγωγή Μηχανημάτων (με απλοποιημένους τύπους και τομείς)
INSERT INTO `machines` (`id`, `name`, `serial_number`, `type`, `status`, `location`) VALUES
(1, 'CNC Lathe NLX 2500', 'SN-CNC-001', 'CNC', 'Active', 'Τομέας Α'),
(2, 'Robotic Arm KUKA KR 10', 'SN-ROB-042', 'Ρομποτική', 'Active', 'Τομέας Β'),
(3, 'Βιομηχανικός Λέβητας Babcock', 'SN-BLR-009', 'Λέβητας', 'Maintenance', 'Τομέας Γ'),
(4, 'Γερανογέφυρα Demag EKKE', 'SN-CRN-118', 'Γερανός', 'Active', 'Τομέας Α'),
(5, 'Πρέσα Κοπής Amada EM', 'SN-PRS-055', 'Πρέσα', 'Active', 'Τομέας Β');

-- Εισαγωγή Χειριστών (με τύπο άδειας που αντιστοιχεί στους τύπους μηχανημάτων)
INSERT INTO `operators` (`id`, `first_name`, `last_name`, `license_number`, `license_type`, `license_expiry_date`, `status`) VALUES
(1, 'Γεώργιος', 'Παπαδόπουλος', 'LIC-CNC-998', 'Χειριστής CNC', '2028-12-31', 'Active'),
(2, 'Δημήτριος', 'Γεωργίου', 'LIC-ROB-104', 'Τεχνικός Ρομποτικής', '2027-09-15', 'Active'),
(3, 'Ιωάννης', 'Κωνσταντίνου', 'LIC-BLR-003', 'Χειριστής Λέβητα', '2027-03-20', 'Active'), 
(4, 'Μαρία', 'Νικολάου', 'LIC-CRN-554', 'Χειριστής Γερανού', '2028-06-30', 'Active'),
(5, 'Κωνσταντίνος', 'Βασιλείου', 'LIC-CNC-211', 'Χειριστής CNC', '2027-05-18', 'Active'),
(6, 'Ελένη', 'Αντωνίου', 'LIC-PRS-310', 'Χειριστής Πρέσας', '2028-02-20', 'Active'),
(7, 'Νικόλαος', 'Σταθόπουλος', 'LIC-ROB-220', 'Τεχνικός Ρομποτικής', '2027-11-05', 'Active'),
(8, 'Αναστασία', 'Μαρκάκη', 'LIC-CRN-781', 'Χειριστής Γερανού', '2029-01-12', 'Active'),
(9, 'Παναγιώτης', 'Λάμπρου', 'LIC-BLR-441', 'Χειριστής Λέβητα', '2026-08-30', 'Active'),
(10, 'Σοφία', 'Δημητρίου', 'LIC-CNC-532', 'Χειριστής CNC', '2028-10-10', 'Active');

-- Εισαγωγή Αδειών Λειτουργίας (Permits)
INSERT INTO `permits` (`id`, `machine_id`, `permit_number`, `issue_date`, `expiry_date`, `inspector_name`, `status`) VALUES
(1, 1, 'PRM-2025-010', '2025-01-10', '2028-01-10', 'Νικόλαος Φωτίου', 'Active'),
(2, 2, 'PRM-2025-015', '2025-02-15', '2027-02-15', 'Ανδρέας Μακρής', 'Active'),
(3, 3, 'PRM-2024-002', '2024-03-20', '2025-03-20', 'Ευάγγελος Ράπτης', 'Expired'),
(4, 4, 'PRM-2023-088', '2023-06-01', '2026-06-01', 'Νικόλαος Φωτίου', 'Active'),
(5, 5, 'PRM-2024-112', '2024-07-15', '2026-07-15', 'Ανδρέας Μακρής', 'Active');

-- Εισαγωγή Αναθέσεων (αρχικά 3 αναθέσεις)
INSERT INTO `operator_assignments` (`id`, `machine_id`, `operator_id`, `assigned_date`) VALUES
(1, 1, 1, '2025-01-12 08:30:00'),
(2, 2, 2, '2025-02-16 09:00:00'),
(3, 4, 4, '2023-06-02 07:45:00');
