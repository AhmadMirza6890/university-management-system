<?php
/**
 * Database Connection & Migration Manager
 * Supports MySQL (Production / AWS RDS / XAMPP) and SQLite fallback (Local zero-config)
 */

class Database {
    private static ?PDO $instance = null;
    private static string $driverUsed = 'mysql';

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            self::connect();
            self::ensureTables();
        }
        return self::$instance;
    }

    public static function getDriver(): string {
        return self::$driverUsed;
    }

    private static function connect(): void {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $dbname = getenv('DB_NAME') ?: 'am_university_db';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

        // Try MySQL first
        try {
            $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$dbname}`");

            self::$instance = $pdo;
            self::$driverUsed = 'mysql';
            return;
        } catch (PDOException $e) {
            // If MySQL is not reachable locally, fall back seamlessly to SQLite
            $sqliteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
            if (!is_dir($sqliteDir)) {
                mkdir($sqliteDir, 0777, true);
            }
            $sqliteFile = $sqliteDir . DIRECTORY_SEPARATOR . 'university.sqlite';
            
            $pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("PRAGMA foreign_keys = ON;");
            
            self::$instance = $pdo;
            self::$driverUsed = 'sqlite';
        }
    }

    private static function ensureTables(): void {
        $pdo = self::$instance;
        $driver = self::$driverUsed;

        $autoId = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTOINCREMENT PRIMARY KEY';
        if ($driver === 'mysql') {
            $autoId = 'INT AUTO_INCREMENT PRIMARY KEY';
        }

        // 1. Users table (Admin, Students, Faculty)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id $autoId,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(120) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'student',
                roll_number VARCHAR(50) DEFAULT NULL,
                department VARCHAR(100) DEFAULT NULL,
                phone VARCHAR(30) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 2. Admissions table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admissions (
                id $autoId,
                tracking_id VARCHAR(50) NOT NULL UNIQUE,
                full_name VARCHAR(100) NOT NULL,
                email VARCHAR(120) NOT NULL,
                phone VARCHAR(30) NOT NULL,
                cnic VARCHAR(30) NOT NULL,
                program VARCHAR(100) NOT NULL,
                matric_marks VARCHAR(50) NOT NULL,
                inter_marks VARCHAR(50) NOT NULL,
                address TEXT DEFAULT NULL,
                status VARCHAR(30) DEFAULT 'Pending',
                notes TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 3. Contact & Reviews
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS contact_reviews (
                id $autoId,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(120) NOT NULL,
                age INT DEFAULT NULL,
                phone VARCHAR(30) DEFAULT NULL,
                education VARCHAR(50) DEFAULT NULL,
                profession VARCHAR(100) DEFAULT NULL,
                hear_source VARCHAR(50) DEFAULT NULL,
                visit_again VARCHAR(20) DEFAULT NULL,
                comments TEXT NOT NULL,
                email_updates INT DEFAULT 0,
                rating INT DEFAULT 5,
                is_published INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 4. Announcements
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS announcements (
                id $autoId,
                title VARCHAR(200) NOT NULL,
                category VARCHAR(50) DEFAULT 'General',
                date_text VARCHAR(50) NOT NULL,
                details TEXT NOT NULL,
                is_active INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 5. Events
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS events (
                id $autoId,
                title VARCHAR(200) NOT NULL,
                date_text VARCHAR(50) NOT NULL,
                event_status VARCHAR(30) NOT NULL DEFAULT 'Upcoming',
                image_url VARCHAR(255) DEFAULT 'images/event1.jpg',
                description TEXT NOT NULL,
                rsvp_count INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 6. Event RSVPs
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS event_rsvps (
                id $autoId,
                event_id INT NOT NULL,
                student_name VARCHAR(100) NOT NULL,
                student_email VARCHAR(120) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 7. Student Courses & Grades
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS student_courses (
                id $autoId,
                user_id INT NOT NULL,
                course_code VARCHAR(30) NOT NULL,
                course_title VARCHAR(150) NOT NULL,
                credit_hours INT NOT NULL DEFAULT 3,
                attendance_percentage INT DEFAULT 85,
                grade VARCHAR(5) DEFAULT 'A',
                semester VARCHAR(20) DEFAULT 'Fall 2026'
            );
        ");

        // 8. Fee Vouchers
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS fee_vouchers (
                id $autoId,
                user_id INT NOT NULL,
                challan_no VARCHAR(50) NOT NULL UNIQUE,
                semester VARCHAR(50) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                due_date VARCHAR(30) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Unpaid'
            );
        ");

        // Seed initial data if empty
        self::seedData();
    }

    private static function seedData(): void {
        $pdo = self::$instance;

        // Check if users already seeded
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users");
        if ($stmt->fetch()['cnt'] > 0) {
            return;
        }

        // 1. Seed Admin & Students
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $studentPass = password_hash('student123', PASSWORD_DEFAULT);

        $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, roll_number, department, phone)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute(['Administrator', 'admin@amuniversity.edu.pk', $adminPass, 'admin', 'ADMIN-001', 'Administration', '0300-1112233']);

        $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, roll_number, department, phone)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute(['Ahmad Riaz', 'inft231101090@amuniversity.edu.pk', $studentPass, 'student', 'INFT231101090', 'Information Technology', '0300-9876543']);

        $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, roll_number, department, phone)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute(['Rana Asad Abbas', 'inft231101101@amuniversity.edu.pk', $studentPass, 'student', 'INFT231101101', 'Information Technology', '0300-1234567']);

        // 2. Seed Announcements (matching index.html)
        $notices = [
            ['Fall Admissions Open', 'Admissions', '15 Nov 2026', 'Students can submit online forms through the admissions portal.'],
            ['Portal Demonstration', 'Academic', '20 Nov 2026', 'Live demo session scheduled for all newly enrolled students.'],
            ['Library Books Return', 'Library', '01 Dec 2026', 'Last date to renew or return semester books without fine.'],
            ['Mid-Term Examination Schedule', 'Exams', '10 Dec 2026', 'Date sheets published on the student portal. Review examination slots.'],
        ];
        $stmt = $pdo->prepare("INSERT INTO announcements (title, category, date_text, details) VALUES (?, ?, ?, ?)");
        foreach ($notices as $n) {
            $stmt->execute($n);
        }

        // 3. Seed Events (matching events.html)
        $events = [
            ['Student Portal Launch', '20 November 2026', 'Upcoming', 'images/event1.jpg', 'Official launch of the UniManage student portal. Students will receive their logins and a short demonstration.', 42],
            ['Admissions Open House', '10 December 2026', 'Upcoming', 'images/event2.jpg', 'Prospective students and parents can tour the campus and meet the admissions team.', 18],
            ['Orientation Day', '15 September 2026', 'Completed', 'images/event3.jpg', 'New students were introduced to the campus, the departments and the online system.', 120],
            ['Faculty Training Workshop', '2 October 2026', 'Completed', 'images/event4.jpg', 'Teachers learned how to mark attendance and enter marks in the system.', 35],
        ];
        $stmt = $pdo->prepare("INSERT INTO events (title, date_text, event_status, image_url, description, rsvp_count) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($events as $ev) {
            $stmt->execute($ev);
        }

        // 4. Seed Reviews (matching contact.html)
        $reviews = [
            ['Zainab Fatima', 'zainab@example.com', 21, '0301-4455667', 'bachelors', 'BS Software Engineering Student', 'social', 'yes', 'The campus environment, library, and faculty support are top notch. The online portal makes tracking grades so easy!', 1, 5, 1],
            ['Hamza Ali', 'hamza@example.com', 23, '0302-8899112', 'intermediate', 'Prospective Student', 'friend', 'yes', 'The online admissions process was smooth and straightforward. The fee breakdown is very clear.', 1, 5, 1],
            ['Sara Noor', 'sara@example.com', 20, '0304-1122334', 'bachelors', 'BS IT Student', 'search', 'yes', 'Great initiative with the university management system. Clean interface and fast navigation.', 1, 5, 1],
        ];
        $stmt = $pdo->prepare("INSERT INTO contact_reviews (name, email, age, phone, education, profession, hear_source, visit_again, comments, email_updates, rating, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($reviews as $rev) {
            $stmt->execute($rev);
        }

        // 5. Seed sample Admissions
        $admissions = [
            ['AMU-2026-7841', 'Usman Tariq', 'usman@gmail.com', '0312-3456789', '35201-1234567-1', 'BS Computer Science', '980/1100 (89%)', '920/1100 (83%)', 'Lahore, Pakistan', 'Approved', 'Merit verified. Welcome to AM University!'],
            ['AMU-2026-9214', 'Ayesha Khan', 'ayesha@gmail.com', '0321-7654321', '35202-7654321-2', 'BS Software Engineering', '950/1100 (86%)', '890/1100 (81%)', 'Islamabad, Pakistan', 'Pending', 'Documents under administrative review.'],
        ];
        $stmt = $pdo->prepare("INSERT INTO admissions (tracking_id, full_name, email, phone, cnic, program, matric_marks, inter_marks, address, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($admissions as $adm) {
            $stmt->execute($adm);
        }

        // 6. Seed Student Courses for Ahmad Riaz (user_id = 2)
        $courses = [
            [2, 'CS-401', 'Web Engineering & Development', 3, 94, 'A', 'Fall 2026'],
            [2, 'IT-302', 'Cloud Computing & Infrastructure', 3, 88, 'A-', 'Fall 2026'],
            [2, 'SE-405', 'Software Quality Assurance', 3, 91, 'A', 'Fall 2026'],
            [2, 'CS-408', 'Artificial Intelligence & ML', 4, 85, 'B+', 'Fall 2026'],
            [2, 'MG-201', 'Entrepreneurship & Tech Ventures', 2, 96, 'A+', 'Fall 2026'],
        ];
        $stmt = $pdo->prepare("INSERT INTO student_courses (user_id, course_code, course_title, credit_hours, attendance_percentage, grade, semester) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($courses as $c) {
            $stmt->execute($c);
        }

        // 7. Seed Fee Vouchers for student
        $vouchers = [
            [2, 'AMU-FEE-2026-01', 'Fall Semester 2026', 55000.00, '25 Nov 2026', 'Paid'],
            [2, 'AMU-FEE-2027-02', 'Spring Semester 2027', 55000.00, '15 Feb 2027', 'Unpaid'],
        ];
        $stmt = $pdo->prepare("INSERT INTO fee_vouchers (user_id, challan_no, semester, amount, due_date, status) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($vouchers as $v) {
            $stmt->execute($v);
        }
    }
}
