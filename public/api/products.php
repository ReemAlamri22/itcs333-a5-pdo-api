<?php
declare(strict_types=1);

include __DIR__ . '/../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

function validate($input) {
    $errors = [];

    if (!isset($input['name']) || !is_string($input['name'])
        || trim($input['name']) === '' || mb_strlen($input['name']) > 100) {
        $errors['name'] = 'required, 1-100 chars';
    }

    if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
        $errors['price'] = 'required, number >= 0';
    }

    if (isset($input['stock'])) {
        if (!is_numeric($input['stock']) || $input['stock'] < 0 || (int)$input['stock'] != $input['stock']) {
            $errors['stock'] = 'int >= 0';
        }
    }

    return $errors;
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    $id = $_GET['id'] ?? null;
    if ($id !== null && !ctype_digit((string)$id)) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = [];
    }

    switch ($method) {

        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    echo json_encode($row);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'not found']);
                }
            } else {
                $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id");
                $stmt->execute();
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $errors = validate($input);
            if ($errors) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }
            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([trim($input['name']), $input['price'], $input['stock'] ?? 0]);

            $newId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$newId]);
            http_response_code(201);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            break;

        case 'PUT':
            $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$id]);
            if ($id === null || !$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }
            $errors = validate($input);
            if ($errors) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([trim($input['name']), $input['price'], $input['stock'] ?? 0, $id]);

            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            break;

        case 'DELETE':
            if ($id === null) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['deleted' => true]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'method not allowed']);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'server error']);
}
?>
