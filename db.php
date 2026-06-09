<?php
// Βασικά στοιχεία σύνδεσης με τη MySQL του XAMPP.
// Σε τοπικό περιβάλλον ο χρήστης root συνήθως δεν έχει κωδικό πρόσβασης.
$host = 'localhost';
$db   = 'machinery_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

// Το DSN περιγράφει σε ποιον server και σε ποια βάση θα συνδεθεί το PDO.
// Το charset=utf8mb4 είναι απαραίτητο για σωστή εμφάνιση ελληνικών χαρακτήρων.
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Ρυθμίσεις PDO για πιο ασφαλή και προβλέψιμη επικοινωνία με τη βάση.
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Εμφάνιση εξαιρέσεων σε σφάλματα
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Επιστροφή αποτελεσμάτων ως συσχετιστικός πίνακας
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Απενεργοποίηση προσομοίωσης έτοιμων δηλώσεων
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
];

try {
    // Δημιουργία της σύνδεσης. Το αντικείμενο $pdo χρησιμοποιείται από όλες τις σελίδες.
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Αν η σύνδεση αποτύχει, σταματάμε τη σελίδα και εμφανίζουμε μήνυμα για ευκολότερο έλεγχο.
    die("Σφάλμα σύνδεσης με τη βάση δεδομένων: " . $e->getMessage());
}
?>
