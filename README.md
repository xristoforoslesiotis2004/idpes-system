# Σύστημα Διαχείρισης Αδειών Μηχανημάτων (IDPES)
Ολοκληρωμένη εργασία που συνδυάζει **δυναμική web εφαρμογή** με **κυκλική δικτυακή τοπολογία 5 δρομολογητών** με πρωτόκολλο **RIP v2**.
---
## Πίνακας Περιεχομένων
1. [Σενάριο](#1-σενάριο)
2. [Αρχιτεκτονική Εφαρμογής](#2-αρχιτεκτονική-εφαρμογής)
3. [Δομή Βάσης Δεδομένων](#3-δομή-βάσης-δεδομένων)
4. [Βήματα Υλοποίησης Εφαρμογής](#4-βήματα-υλοποίησης-εφαρμογής)
5. [Δικτυακή Αρχιτεκτονική](#5-δικτυακή-αρχιτεκτονική)
6. [Παραμετροποίηση RIP v2](#6-παραμετροποίηση-rip-v2)
7. [Προβλήματα και Αντιμετώπιση](#7-προβλήματα-και-αντιμετώπιση)
8. [Επαλήθευση](#8-επαλήθευση)
9. [Οδηγίες Εγκατάστασης](#9-οδηγίες-εγκατάστασης)
10. [Screenshots](#10-screenshots)
---
## 1. Σενάριο
Στη σύγχρονη ψηφιακή βιομηχανία (Industry 4.0), η ασφάλεια και η συμμόρφωση με τους κανονισμούς λειτουργίας είναι κρίσιμης σημασίας. Βιομηχανικά μηχανήματα (CNC, ρομποτικοί βραχίονες, λέβητες, γερανογέφυρες, πρέσες) απαιτούν ειδικές άδειες λειτουργίας και εξειδικευμένους χειριστές με ενεργές επαγγελματικές πιστοποιήσεις.
Το σύστημα **IDPES** επιτρέπει:
- Καταχώρηση και παρακολούθηση βιομηχανικών μηχανημάτων
- Έκδοση και παρακολούθηση αδειών λειτουργίας (Active, Warning, Expired)
- Διαχείριση πιστοποιημένων χειριστών και επαγγελματικών αδειών
- Ανάθεση χειριστών σε μηχανήματα (σχέση 1:1)
- Live search με debounce, δυναμικά φίλτρα και υπολογισμό καταστάσεων σε πραγματικό χρόνο
Το δικτυακό σκέλος διασφαλίζει ότι η εφαρμογή είναι προσβάσιμη από όλους τους hosts μέσω **κυκλικής τοπολογίας** με εφεδρικές διαδρομές (redundancy).
---
## 2. Αρχιτεκτονική Εφαρμογής
### Τεχνολογίες
| Επίπεδο | Τεχνολογία |
|---|---|
| Web Server | Apache (XAMPP) |
| Βάση Δεδομένων | MySQL |
| Backend | PHP 8.x με PDO (prepared statements) |
| Frontend | HTML5, Vanilla CSS3 (CSS Variables, Flexbox, Grid, Glassmorphism) |
| Ασφάλεια | Prepared statements (SQL injection protection), htmlspecialchars (XSS protection), server-side whitelist validation |
### Δομή Αρχείων
industry_project/ │ ├── database/ │ └── machinery_db.sql # Σχήμα και seed data της βάσης │ ├── css/ │ └── style.css # Custom CSS (dark theme, glassmorphism, responsive) │ ├── db.php # Σύνδεση PDO με MySQL ├── index.php # Dashboard — στατιστικά, αναζήτηση, φίλτρα, πίνακας ├── add_machine.php # Φόρμα καταχώρησης νέου μηχανήματος ├── add_permit.php # Φόρμα άδειας λειτουργίας + φόρμα εγγραφής χειριστή ├── operators.php # Φόρμα εγγραφής χειριστή + φόρμα ανάθεσης σε μηχάνημα ├── topology.pkt # Αρχείο τοπολογίας Cisco Packet Tracer ├── screenshots/ # Screenshots εφαρμογής και δικτύου └── README.md # Η παρούσα τεκμηρίωση



### Διάγραμμα Ροής Σελίδων


                ┌─────────────┐
                │  index.php  │  Dashboard
                │  Στατιστικά │  Πίνακας μηχανημάτων
                │  Φίλτρα     │  Live search
                └──────┬──────┘
                       │
       ┌───────────────┼───────────────┐
       ▼               ▼               ▼
┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│add_machine  │ │add_permit   │ │operators    │
│.php         │ │.php         │ │.php         │
│             │ │             │ │             │
│Νέο          │ │Άδεια        │ │Εγγραφή      │
│Μηχάνημα     │ │Λειτουργίας  │ │Χειριστή     │
│             │ │+ Εγγραφή    │ │+ Ανάθεση    │
│             │ │Χειριστή     │ │σε Μηχάνημα  │
└─────────────┘ └─────────────┘ └─────────────┘


---
## 3. Δομή Βάσης Δεδομένων
Η βάση `machinery_db` αποτελείται από 4 πίνακες.
### Διάγραμμα Σχέσεων (ER Diagram)
┌──────────────┐ ┌──────────────────────┐ ┌──────────────┐ │ machines │ 1───N │ permits │ │ operators │ │ │ │ │ │ │ │ id (PK) │ │ id (PK) │ │ id (PK) │ │ name │ │ machine_id (FK) │ │ first_name │ │ serial_number│ │ permit_number (UNQ) │ │ last_name │ │ type │ │ issue_date │ │ license_no │ │ status │ │ expiry_date │ │ license_type │ │ location │ │ inspector_name │ │ expiry_date │ │ created_at │ │ status │ │ status │ └──────┬───────┘ └──────────────────────┘ └──────┬───────┘ │ │ │ ┌──────────────────────┐ │ │ 1───1 │ operator_assignments │ 1─────────────────────┘ └────── │ │ │ id (PK) │ │ machine_id (FK, UNQ) │ │ operator_id (FK, UNQ)│ │ assigned_date │ └──────────────────────┘



### Πίνακας `machines` (Μηχανήματα)
| Στήλη | Τύπος | Περιορισμοί | Περιγραφή |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Μοναδικό αναγνωριστικό |
| name | VARCHAR(100) | NOT NULL | Όνομα/Μοντέλο |
| serial_number | VARCHAR(50) | UNIQUE, NOT NULL | Σειριακός αριθμός |
| type | VARCHAR(50) | NOT NULL | CNC, Ρομποτική, Πρέσα, Λέβητας, Γερανός |
| status | ENUM | DEFAULT 'Active' | Active, Maintenance, Decommissioned |
| location | VARCHAR(100) | NOT NULL | Τομέας Α, Β, Γ |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Ημερομηνία καταχώρησης |
### Πίνακας `operators` (Χειριστές)
| Στήλη | Τύπος | Περιορισμοί | Περιγραφή |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Μοναδικό αναγνωριστικό |
| first_name | VARCHAR(50) | NOT NULL | Όνομα |
| last_name | VARCHAR(50) | NOT NULL | Επώνυμο |
| license_number | VARCHAR(50) | UNIQUE, NOT NULL | Αριθμός επαγγελματικής άδειας |
| license_type | VARCHAR(100) | NOT NULL | Τύπος πιστοποίησης |
| license_expiry_date | DATE | NOT NULL | Ημερομηνία λήξης άδειας |
| status | ENUM | DEFAULT 'Active' | Active, Expired, Suspended |
### Πίνακας `permits` (Άδειες Λειτουργίας)
| Στήλη | Τύπος | Περιορισμοί | Περιγραφή |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Μοναδικό αναγνωριστικό |
| machine_id | INT | FK → machines(id), ON DELETE CASCADE | Σύνδεση με μηχάνημα |
| permit_number | VARCHAR(50) | UNIQUE, NOT NULL | Αριθμός άδειας καταλληλότητας |
| issue_date | DATE | NOT NULL | Ημερομηνία έκδοσης |
| expiry_date | DATE | NOT NULL | Ημερομηνία λήξης |
| inspector_name | VARCHAR(100) | NOT NULL | Ονοματεπώνυμο επιθεωρητή |
| status | ENUM | DEFAULT 'Active' | Active, Expired, Warning |
### Πίνακας `operator_assignments` (Αναθέσεις)
| Στήλη | Τύπος | Περιορισμοί | Περιγραφή |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Μοναδικό αναγνωριστικό |
| machine_id | INT | FK, UNIQUE, ON DELETE CASCADE | Σύνδεση με μηχάνημα |
| operator_id | INT | FK, UNIQUE, ON DELETE CASCADE | Σύνδεση με χειριστή |
| assigned_date | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Ημερομηνία ανάθεσης |
**Σχέσεις:**
- **machines ↔ permits**: 1 προς πολλά — ένα μηχάνημα μπορεί να έχει πολλές άδειες (ιστορικό)
- **machines ↔ operators**: 1 προς 1 μέσω του `operator_assignments` — κάθε μηχάνημα έχει έναν υπεύθυνο χειριστή, κάθε χειριστής είναι υπεύθυνος για ένα μηχάνημα
---
## 4. Βήματα Υλοποίησης Εφαρμογής
### Βήμα 1 — Σχεδιασμός και Δημιουργία Βάσης
Δημιουργήθηκε το αρχείο `machinery_db.sql` που περιέχει:
- `CREATE DATABASE` με charset `utf8mb4_unicode_ci` για πλήρη υποστήριξη ελληνικών
- 4 πίνακες με PRIMARY KEYS, FOREIGN KEYS, UNIQUE constraints και ON DELETE CASCADE
- Seed data: 5 μηχανήματα, 10 χειριστές, 5 άδειες λειτουργίας, 3 αναθέσεις
### Βήμα 2 — Σύνδεση PHP-MySQL (db.php)
Υλοποιήθηκε ασφαλής σύνδεση με PDO:
- DSN με charset `utf8mb4`
- `ERRMODE_EXCEPTION` για μετατροπή SQL errors σε exceptions
- `FETCH_ASSOC` ως default fetch mode
- `ATTR_EMULATE_PREPARES = false` για πραγματικά prepared statements
- Try-catch για graceful error handling
### Βήμα 3 — Σχεδιασμός UI (style.css)
Δημιουργήθηκε custom CSS με:
- **CSS Variables** (`:root`) για εύκολη συντήρηση χρωμάτων
- **Dark theme** (bg: `#0f172a`, cards: ημιδιάφανο `rgba(30,41,59,0.7)`)
- **Glassmorphism** (`backdrop-filter: blur()`)
- **CSS Grid** για στατιστικές κάρτες και φόρμες
- **Responsive design** με `@media` queries για tablet και κινητά
- **Badges** κατάστασης (Active/πράσινο, Warning/κίτρινο, Danger/κόκκινο) με CSS `::before` δείκτες
- **Micro-interactions** (hover lift, focus glow, button press effect)
### Βήμα 4 — Dashboard (index.php)
- **4 στατιστικές κάρτες**: Σύνολο μηχανημάτων, Ενεργές άδειες, Λήγουν σύντομα, Ληγμένες — υπολογίζονται με COUNT queries από τη βάση
- **Κύριος πίνακας**: LEFT JOIN 4 πινάκων (machines, permits, operator_assignments, operators) ώστε να εμφανίζονται και μηχανήματα χωρίς χειριστή ή άδεια
- **Δυναμικά φίλτρα**: Αναζήτηση (search), dropdown τύπου μηχανήματος, dropdown κατάστασης άδειας
- **Δυναμικός υπολογισμός badge**: Η κατάσταση υπολογίζεται σε πραγματικό χρόνο από την ημερομηνία λήξης — καμία χειροκίνητη ενημέρωση
- **Live search**: JavaScript debounce 500ms — αποστολή φόρμας μόνο όταν ο χρήστης σταματήσει να πληκτρολογεί
- **Sticky filters**: Οι επιλογές διατηρούνται μέσω URL query parameters
### Βήμα 5 — Καταχώρηση Μηχανήματος (add_machine.php)
- **Server-side validation** με ιεραρχία ελέγχων (if-elseif αλυσίδα)
- **Whitelist** για type και location (dropdowns από προκαθορισμένα arrays)
- **Έλεγχος μοναδικότητας** σειριακού αριθμού πριν το INSERT — φιλικό μήνυμα αντί για SQL error
- **Sticky form**: Τα πεδία διατηρούν τις τιμές τους μετά από validation error
- **Καθαρισμός POST** μετά από επιτυχία για αποφυγή διπλής υποβολής
### Βήμα 6 — Άδειες & Χειριστές (add_permit.php)
- **Δύο ανεξάρτητες φόρμες** σε μία σελίδα (διαχωρισμός με hidden `action` field)
- **Φόρμα άδειας**: Αυτόματος υπολογισμός status από ημερομηνία λήξης, αντικατάσταση παλιάς άδειας (DELETE → INSERT)
- **Φόρμα χειριστή**: Whitelist για license_type, υπολογισμός status (Expired/Active)
- **Πίνακας χειριστών** στο κάτω μέρος με δυναμικά badges
### Βήμα 7 — Ανάθεση Χειριστών (operators.php)
- **Δύο ανεξάρτητες φόρμες** (ίδια λογική με add_permit.php)
- **Φόρμα ανάθεσης**: Σύνδεση machine_id ↔ operator_id μέσω του πίνακα `operator_assignments`
- **Αντικατάσταση προηγούμενης ανάθεσης**: DELETE παλιάς εγγραφής για το machine_id πριν το INSERT
- **Έλεγχος διπλότυπης ανάθεσης**: Φιλικό μήνυμα αν ο ίδιος χειριστής ανατεθεί ξανά στο ίδιο μηχάνημα
---
## 5. Δικτυακή Αρχιτεκτονική
### Τοπολογία
PC1(FA0) ─── SW1(FA0/1) │ SW1(FA0/2) │ R1(G0/0) ╱ ╲ R1(G0/1) R1(G0/2) │ │ R2(G0/1) R5(G0/1) │ │ R2(G0/0) R5(G0/0) │ │ R3(G0/0) R4(G0/2) │ │ R3(G0/1) R4(G0/1) ╲ ╱ R4(G0/0) │ SW2(FA0/2) │ PC2(FA0) ─── SW2(FA0/1)

SERVER(FA0) ─── R2(G0/2)



### Φυσικές Συνδέσεις
| Από | Interface | Προς | Interface |
|---|---|---|---|
| PC1 | FA0 | SW1 | FA0/1 |
| SW1 | FA0/2 | R1 | G0/0 |
| R1 | G0/1 | R2 | G0/1 |
| R1 | G0/2 | R5 | G0/1 |
| R2 | G0/0 | R3 | G0/0 |
| R2 | G0/2 | SERVER | FA0 |
| R3 | G0/1 | R4 | G0/1 |
| R5 | G0/0 | R4 | G0/2 |
| R4 | G0/0 | SW2 | FA0/2 |
| SW2 | FA0/1 | PC2 | FA0 |
### IP Addressing
#### Point-to-Point δίκτυα (/30)
| Ζεύξη | Δίκτυο | Router A | Router B |
|---|---|---|---|
| R1–R2 | 10.0.12.0/30 | R1 G0/1: 10.0.12.1 | R2 G0/1: 10.0.12.2 |
| R1–R5 | 10.0.15.0/30 | R1 G0/2: 10.0.15.1 | R5 G0/1: 10.0.15.2 |
| R2–R3 | 10.0.23.0/30 | R2 G0/0: 10.0.23.1 | R3 G0/0: 10.0.23.2 |
| R3–R4 | 10.0.34.0/30 | R3 G0/1: 10.0.34.1 | R4 G0/1: 10.0.34.2 |
| R4–R5 | 10.0.45.0/30 | R5 G0/0: 10.0.45.1 | R4 G0/2: 10.0.45.2 |
#### LAN δίκτυα (/24)
| LAN | Δίκτυο | Router Interface | Gateway |
|---|---|---|---|
| PC1 LAN | 192.168.1.0/24 | R1 G0/0 | 192.168.1.1 |
| PC2 LAN | 192.168.2.0/24 | R4 G0/0 | 192.168.2.1 |
| SERVER LAN | 192.168.3.0/24 | R2 G0/2 | 192.168.3.1 |
#### Hosts
| Συσκευή | IP | Subnet Mask | Default Gateway |
|---|---|---|---|
| PC1 | 192.168.1.10 | 255.255.255.0 | 192.168.1.1 |
| PC2 | 192.168.2.10 | 255.255.255.0 | 192.168.2.1 |
| SERVER | 192.168.3.10 | 255.255.255.0 | 192.168.3.1 |
---
## 6. Παραμετροποίηση RIP v2
Το πρωτόκολλο δυναμικής δρομολόγησης **RIP v2** επιλέχθηκε για την απλότητα και την αξιοπιστία του σε μικρές τοπολογίες.
### Βασικές εντολές (για κάθε router)
enable configure terminal hostname [R1|R2|R3|R4|R5]

interface GigabitEthernet0/[X] ip address [IP] [MASK] no shutdown exit

router rip version 2 network [ΣΥΝΔΕΔΕΜΕΝΟ_ΔΙΚΤΥΟ] no auto-summary passive-interface [LAN_INTERFACE] end

write memory



### Γιατί αυτές οι εντολές
| Εντολή | Σκοπός |
|---|---|
| `version 2` | RIPv2 υποστηρίζει VLSM/CIDR και στέλνει updates μέσω multicast (224.0.0.9) |
| `no auto-summary` | Απενεργοποιεί την αυτόματη σύνοψη σε classful boundaries — κρίσιμο για τα /30 subnets |
| `passive-interface` | Στα LAN interfaces σταματά την αποστολή RIP updates (ασφάλεια), αλλά το δίκτυο συνεχίζει να διαφημίζεται |
---
## 7. Προβλήματα και Αντιμετώπιση
| # | Πρόβλημα | Αιτία | Λύση |
|---|---|---|---|
| 1 | Απόρριψη εντολών (`% Invalid input`) | Λάθος mode (user αντί για config) | `enable → configure terminal` |
| 2 | Ασυμφωνία IP με φυσικές συνδέσεις | Οι IP των R2 και R5 δεν ταίριαζαν με τις συνδέσεις | Ανταλλαγή IP μεταξύ G0/0 και G0/1 στους R2 και R5 |
| 3 | Duplicate IP στο 10.0.45.0/30 | R4 και R5 είχαν και οι δύο .2 | Αλλαγή του R5 G0/0 σε 10.0.45.1 |
| 4 | Υπολείμματα OSPF | Προηγούμενη άσκηση είχε αφήσει OSPF ενεργό | `no router ospf 1` στον R4 |
| 5 | Λάθος default gateway (.254) | Τα PC είχαν gateway .254 αντί για .1 | Διόρθωση και στα 3 hosts |
| 6 | Ανάποδες IP σε PC2 και SERVER | Το PC2 είχε IP του SERVER και αντίστροφα | Ανταλλαγή IP μεταξύ PC2 και SERVER |
| 7 | Αποτυχία ping από PC | Ένα PC διορθώθηκε, τα άλλα όχι | Διόρθωση gateway και IP σε όλα τα hosts ταυτόχρονα |
---
## 8. Επαλήθευση
### Συνδεσιμότητα μεταξύ routers
| Ping | Αποτέλεσμα |
|---|---|
| R1 → 10.0.12.2 (R2) | !!!!! 100% |
| R1 → 10.0.15.2 (R5) | !!!!! 100% |
| R2 → 10.0.23.2 (R3) | !!!!! 100% |
| R5 → 10.0.45.2 (R4) | !!!!! 100% |
### Συνδεσιμότητα end-to-end
| Ping | Αποτέλεσμα |
|---|---|
| PC1 → 192.168.1.1 (R1) | !!!!! 100% |
| PC1 → 192.168.2.10 (PC2) | !!!!!, TTL=125 |
| PC1 → 192.168.3.10 (SERVER) | !!!!!, TTL=126 |
### Πίνακας δρομολόγησης RIP (R1)
R 192.168.2.0/24 [120/2] via 10.0.15.2, GigabitEthernet0/2 R 192.168.3.0/24 [120/1] via 10.0.12.2, GigabitEthernet0/1



### HTTP πρόσβαση
- SERVER → Services → HTTP → ON
- PC1 → Web Browser → `[192.168.3.10](http://192.168.3.10)` → ✅ Η σελίδα φορτώνει
### Redundancy — Εφεδρικές διαδρομές
| Διαδρομή | Πρωτεύον (hops) | Εφεδρικό (hops) |
|---|---|---|
| PC1 → PC2 | R1→R5→R4 (2) | R1→R2→R3→R4 (3) |
| PC1 → SERVER | R1→R2 (1) | R1→R5→R4→R3→R2 (4) |
| PC2 → SERVER | R4→R3→R2 (2) | R4→R5→R1→R2 (3) |
---
## 9. Οδηγίες Εγκατάστασης
### Προαπαιτούμενα
- XAMPP (Apache + MySQL)
- Cisco Packet Tracer 8.x
- Web browser
### Εγκατάσταση Εφαρμογής
1. Αντιγράψτε το φάκελο `industry_project` στο `C:\xampp\htdocs\`
2. Εκκινήστε Apache και MySQL από το XAMPP Control Panel
3. Ανοίξτε το phpMyAdmin (`[localhost](http://localhost/phpmyadmin)`)
4. Εκτελέστε το αρχείο `database/machinery_db.sql`
5. Ανοίξτε `[localhost](http://localhost/industry_project/index.php)`
### Άνοιγμα Τοπολογίας
1. Ανοίξτε το Cisco Packet Tracer
2. File → Open → `topology.pkt`
3. Όλοι οι routers είναι προπαραμετροποιημένοι με RIP v2
---
## 10. Screenshots
### Λειτουργία Εφαρμογής
- `screenshots/dashboard.png` — Dashboard με στατιστικές κάρτες και πίνακα μηχανημάτων
- `screenshots/add_machine.png` — Φόρμα καταχώρησης νέου μηχανήματος
- `screenshots/add_permit.png` — Φόρμα άδειας λειτουργίας και εγγραφής χειριστή
- `screenshots/operators.png` — Φόρμα ανάθεσης χειριστή σε μηχάνημα
### Δικτυακή Τοπολογία
- `screenshots/topology.png` — Πλήρης τοπολογία στο Cisco Packet Tracer
- `screenshots/routing_table.png` — `show ip route rip` (ενδεικτικά R1)
- `screenshots/ping_pc1_pc2.png` — Ping από PC1 προς PC2
- `screenshots/ping_pc1_server.png` — Ping από PC1 προς SERVER
- `screenshots/http_access.png` — Web browser από PC1 στο `[192.168.3.10](http://192.168.3.10)`
---
## Άδεια
Η εργασία εκπονήθηκε για εκπαιδευτικούς σκοπούς στο πλαίσιο του μαθήματος **"Τεχνολογία Διαδικτύου στην Ψηφιακή Βιομηχανία"** του Πανεπιστημίου Δυτικής Αττικής (ΠΑ.Δ.Α.), Τμήμα Μηχανικών Βιομηχανικής Σχεδίασης και Παραγωγής.
---
&copy; 2026 IDPES — Σύστημα Διαχείρισης Αδειών Μηχανημάτων
