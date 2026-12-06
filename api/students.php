<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/env.php';
require_once __DIR__ . '/../src/http.php';
require_once __DIR__ . '/../src/validation.php';

loadEnv(__DIR__ . '/../.env');
applyCors();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$idRaw  = $_GET['id'] ?? null;
$id     = null;

if ($idRaw !== null) {
    $id = is_string($idRaw)
        ? filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($id === false) {
        respond(400, ['error' => 'id must be a positive integer']);
    }
}

const STUDENT_COLUMNS = 'id, first_name, middle_initial, last_name, program, year_level';

try {
    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare('SELECT ' . STUDENT_COLUMNS . ' FROM students WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $student = $stmt->fetch();
                if (!$student) {
                    respond(404, ['error' => 'Student not found']);
                }
                respond(200, ['data' => $student]);
            }

            // Collection: optional ?program=, ?q=, ?limit=, ?offset=
            $list = parseListParams($_GET);
            $sql  = 'SELECT ' . STUDENT_COLUMNS . ' FROM students ' . $list['where'] . ' ORDER BY id ASC';
            if ($list['limit'] !== null) {
                $sql .= ' LIMIT :limit OFFSET :offset';
            }
            $stmt = $pdo->prepare($sql);
            foreach ($list['params'] as $name => $value) {
                $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
            }
            if ($list['limit'] !== null) {
                $stmt->bindValue(':limit', $list['limit'], PDO::PARAM_INT);
                $stmt->bindValue(':offset', $list['offset'], PDO::PARAM_INT);
            }
            $stmt->execute();
            $response = ['data' => $stmt->fetchAll()];

            if ($list['limit'] !== null) {
                $count = $pdo->prepare('SELECT COUNT(*) FROM students ' . $list['where']);
                foreach ($list['params'] as $name => $value) {
                    $count->bindValue(':' . $name, $value, PDO::PARAM_STR);
                }
                $count->execute();
                $response['meta'] = [
                    'total'  => (int)$count->fetchColumn(),
                    'limit'  => $list['limit'],
                    'offset' => $list['offset'],
                ];
            }
            respond(200, $response);

        case 'POST':
            $student = validateStudent(readJsonBody());
            $stmt = $pdo->prepare(
                'INSERT INTO students
                 (first_name, middle_initial, last_name, program, year_level)
                 VALUES (:first_name, :middle_initial, :last_name, :program, :year_level)'
            );
            $stmt->execute($student);
            $student['id'] = (int)$pdo->lastInsertId();
            respond(201, ['message' => 'Student created', 'data' => $student]);

        case 'PUT':
            if ($id === null) {
                respond(400, ['error' => 'Provide id, e.g. ?id=3']);
            }
            $student = validateStudent(readJsonBody());
            $student['id'] = $id;

            $check = $pdo->prepare('SELECT id FROM students WHERE id = :id');
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                respond(404, ['error' => 'Student not found']);
            }

            $stmt = $pdo->prepare(
                'UPDATE students SET first_name = :first_name,
                 middle_initial = :middle_initial, last_name = :last_name,
                 program = :program, year_level = :year_level
                 WHERE id = :id'
            );
            $stmt->execute($student);
            respond(200, ['message' => 'Student updated', 'data' => $student]);

        case 'DELETE':
            if ($id === null) {
                respond(400, ['error' => 'Provide id, e.g. ?id=3']);
            }
            $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                respond(404, ['error' => 'Student not found']);
            }
            respond(200, ['message' => 'Student deleted', 'id' => $id]);

        default:
            header('Allow: GET, POST, PUT, DELETE, OPTIONS');
            respond(405, ['error' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'A database error occurred']);
}
