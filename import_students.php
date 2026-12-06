<?php
// One-time importer. Run from the command line, then delete this file:
//   php import_students.php            (XAMPP: C:\xampp\php\php.exe import_students.php)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line only.');
}

require_once __DIR__ . '/config/database.php';

$file = __DIR__ . '/students_25.json';
if (!is_file($file)) {
    exit("Missing file: students_25.json (put it in the project root)\n");
}

$rows = json_decode(file_get_contents($file), true);
if (!is_array($rows)) {
    exit("The JSON file is invalid.\n");
}

// Validate the whole file before touching the database.
$programs = ['BSIT', 'BSIS', 'BSCS'];
foreach ($rows as $i => $row) {
    $n = $i + 1;
    if (!is_array($row)
        || trim((string)($row['first_name'] ?? '')) === ''
        || trim((string)($row['last_name'] ?? '')) === ''
        || !in_array($row['program'] ?? null, $programs, true)
        || !in_array((int)($row['year_level'] ?? 0), [1, 2, 3, 4], true)
        || mb_strlen((string)($row['middle_initial'] ?? '')) > 1) {
        exit("Record #{$n} is invalid. Import cancelled.\n");
    }
}

// Duplicate protection: only import into an empty table.
if ((int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() > 0) {
    exit("The students table is not empty. Import cancelled.\n");
}

$stmt = $pdo->prepare(
    'INSERT INTO students
     (first_name, middle_initial, last_name, program, year_level)
     VALUES (:first_name, :middle_initial, :last_name, :program, :year_level)'
);

$pdo->beginTransaction();
try {
    foreach ($rows as $row) {
        $stmt->execute([
            'first_name'     => trim($row['first_name']),
            'middle_initial' => ($row['middle_initial'] ?? '') === '' ? null : $row['middle_initial'],
            'last_name'      => trim($row['last_name']),
            'program'        => $row['program'],
            'year_level'     => (int)$row['year_level'],
        ]);
    }
    $pdo->commit();
    echo 'Imported ' . count($rows) . " student records.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
