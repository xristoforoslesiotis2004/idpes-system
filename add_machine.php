<?php
require_once 'db.php';

$error = '';
$success = '';

// Οι λίστες αυτές περιορίζουν τις επιλογές του χρήστη σε συγκεκριμένες τιμές.
// Έτσι αποφεύγονται διαφορετικές γραφές του ίδιου πράγματος, π.χ. "CNC" και "cnc".
$allowed_types = ['CNC', 'Ρομποτική', 'Πρέσα', 'Λέβητας', 'Γερανός'];
$allowed_locations = ['Τομέας Α', 'Τομέας Β', 'Τομέας Γ'];

// Η φόρμα στέλνεται με POST. Όταν ανοίγει απλώς η σελίδα, αυτό το μπλοκ δεν εκτελείται.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Παίρνουμε τις τιμές της φόρμας και αφαιρούμε κενά από την αρχή και το τέλος.
    // Το trim βοηθά ώστε μια τιμή όπως " CNC " να αντιμετωπίζεται σαν "CNC".
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $serial_number = isset($_POST['serial_number']) ? trim($_POST['serial_number']) : '';
    $type = isset($_POST['type']) ? trim($_POST['type']) : '';
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'Active';
    $location = isset($_POST['location']) ? trim($_POST['location']) : '';

    // Έλεγχοι εγκυρότητας πριν γίνει εισαγωγή στη βάση.
    // Αν κάτι δεν είναι σωστό, εμφανίζεται μήνυμα και δεν εκτελείται INSERT.
    if (empty($name) || empty($serial_number) || empty($type) || empty($location)) {
        $error = 'Όλα τα πεδία είναι υποχρεωτικά.';
    } elseif (strlen($name) < 3) {
        $error = 'Το Όνομα Μηχανήματος πρέπει να είναι τουλάχιστον 3 χαρακτήρες.';
    } elseif (!preg_match('/^[A-Za-z0-9\-_]+$/', $serial_number)) {
        $error = 'Ο Σειριακός Αριθμός πρέπει να περιέχει μόνο γράμματα, αριθμούς, παύλες (-) ή κάτω παύλες (_).';
    } elseif (!in_array($type, $allowed_types)) {
        $error = 'Ο επιλεγμένος Τύπος Μηχανήματος δεν είναι έγκυρος.';
    } elseif (!in_array($location, $allowed_locations)) {
        $error = 'Η επιλεγμένη Τοποθεσία δεν είναι έγκυρη.';
    } elseif (!in_array($status, ['Active', 'Maintenance', 'Decommissioned'])) {
        $error = 'Η κατάσταση λειτουργίας δεν είναι έγκυρη.';
    } else {
        try {
            // Ο σειριακός αριθμός πρέπει να είναι μοναδικός, γιατί ταυτοποιεί το κάθε μηχάνημα.
            // Ο έλεγχος γίνεται πριν το INSERT ώστε να εμφανιστεί πιο φιλικό μήνυμα στον χρήστη.
            $check_serial = $pdo->prepare("SELECT COUNT(*) FROM machines WHERE serial_number = ?");
            $check_serial->execute([$serial_number]);
            if ($check_serial->fetchColumn() > 0) {
                throw new Exception("Ο Σειριακός Αριθμός '$serial_number' είναι ήδη καταχωρημένος στο σύστημα.");
            }

            // Αν περάσουν όλοι οι έλεγχοι, αποθηκεύουμε το νέο μηχάνημα στον πίνακα machines.
            $stmt = $pdo->prepare("INSERT INTO machines (name, serial_number, type, status, location) VALUES (:name, :serial_number, :type, :status, :location)");
            $stmt->execute([
                'name' => $name,
                'serial_number' => $serial_number,
                'type' => $type,
                'status' => $status,
                'location' => $location
            ]);

            $success = "Το μηχάνημα καταχωρήθηκε με επιτυχία!";
            
            // Καθαρίζουμε το POST για να αδειάσουν τα πεδία μετά από επιτυχημένη καταχώρηση.
            // Έτσι μειώνεται και η πιθανότητα διπλής υποβολής από ανανέωση της σελίδας.
            $_POST = array();
            $name = $serial_number = $type = $location = '';

        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Καταχώρηση Νέου Μηχανήματος</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header>
        <div class="nav-container">
            <a href="index.php" class="logo">
                IDPES
            </a>
            <nav>
                <ul>
                    <li><a href="index.php">Αρχική</a></li>
                    <li><a href="add_machine.php" class="active">Νέο Μηχάνημα</a></li>
                    <li><a href="add_permit.php">Άδειες & Χειριστές</a></li>
                    <li><a href="operators.php">Ανάθεση Χειριστή</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>

        <div class="page-header">
            <h1>Καταχώρηση Νέου Εξοπλισμού</h1>
            <p>Εισαγωγή νέου μηχανήματος στην παραγωγική διαδικασία με αυτόματο έλεγχο εγκυρότητας στοιχείων.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-msg alert-danger">
                ❌ <strong>Σφάλμα Εγκυρότητας:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert-msg alert-success">
                ✅ <strong>Επιτυχής Καταχώρηση:</strong> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="form-layout">

            <div class="form-card">
                <form action="add_machine.php" method="POST">
                    
                    <div class="form-title">Στοιχεία Μηχανήματος</div>
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="name">Όνομα Μηχανήματος *</label>
                            <input type="text" id="name" name="name" required placeholder="π.χ. CNC Lathe NLX 2500" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="serial_number">Σειριακός Αριθμός *</label>
                            <input type="text" id="serial_number" name="serial_number" required placeholder="π.χ. SN-CNC-002" value="<?php echo htmlspecialchars($_POST['serial_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="type">Τύπος Μηχανήματος *</label>
                            <select id="type" name="type" required>
                                <option value="">Επιλέξτε Τύπο...</option>
                                <?php foreach ($allowed_types as $t): ?>
                                    <option value="<?php echo $t; ?>" <?php echo (($_POST['type'] ?? '') === $t) ? 'selected' : ''; ?>><?php echo $t; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="location">Τοποθεσία (Τομέας) *</label>
                            <select id="location" name="location" required>
                                <option value="">Επιλέξτε Τοποθεσία...</option>
                                <?php foreach ($allowed_locations as $l): ?>
                                    <option value="<?php echo $l; ?>" <?php echo (($_POST['location'] ?? '') === $l) ? 'selected' : ''; ?>><?php echo $l; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Κατάσταση Λειτουργίας</label>
                            <select id="status" name="status">
                                <option value="Active" <?php echo (($_POST['status'] ?? '') === 'Active') ? 'selected' : ''; ?>>Ενεργό σε Παραγωγή</option>
                                <option value="Maintenance" <?php echo (($_POST['status'] ?? '') === 'Maintenance') ? 'selected' : ''; ?>>Σε Συντήρηση</option>
                                <option value="Decommissioned" <?php echo (($_POST['status'] ?? '') === 'Decommissioned') ? 'selected' : ''; ?>>Εκτός Λειτουργίας</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: flex-end;">
                        <a href="index.php" class="btn btn-secondary">Ακύρωση</a>
                        <button type="submit" class="btn">💾 Καταχώρηση Μηχανήματος</button>
                    </div>

                </form>
            </div>

            <div class="info-sidebar-card">
                <h3>Έλεγχοι Εγκυρότητας</h3>
                <ul>
                    <li><strong>Όνομα:</strong> Πρέπει να περιέχει τουλάχιστον 3 χαρακτήρες (π.χ. "Πρέσα Amada").</li>
                    <li><strong>Σειριακός Αριθμός:</strong> Πρέπει να είναι μοναδικός και να περιέχει μόνο λατινικούς χαρακτήρες, νούμερα, παύλες (-) και κάτω παύλες (_).</li>
                    <li><strong>Τύπος & Τοποθεσία:</strong> Επιλέγονται αποκλειστικά από προκαθορισμένες λίστες (dropdown) για τη διασφάλιση της ομοιομορφίας των δεδομένων.</li>
                    <li><strong>Κατάσταση:</strong> Καθορίζει αν το μηχάνημα είναι άμεσα διαθέσιμο για παραγωγή ή βρίσκεται σε συντήρηση.</li>
                </ul>
            </div>

        </div>

    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> IDPES - Σύστημα Διαχείρισης Αδειών Μηχανημάτων.</p>
    </footer>

</body>
</html>
