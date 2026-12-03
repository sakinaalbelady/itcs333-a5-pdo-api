<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

function respond(int $status, mixed $data): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function validateProduct(array $data): array
{
    $errors = [];

    if (!isset($data['name']) || !is_string($data['name'])) {
        $errors['name'] = 'Name is required.';
    } else {
        $name = trim($data['name']);

        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Name must be between 1 and 100 characters.';
        }
    }

    if (!isset($data['price']) ||
        !is_numeric($data['price']) ||
        !is_finite((float)$data['price']) ||
        (float)$data['price'] < 0) {
        $errors['price'] = 'Price must be a number greater than or equal to 0.';
    }
    if (array_key_exists('stock', $data) &&
        (!is_int($data['stock']) || $data['stock'] < 0)) {
        $errors['stock'] = 'Stock must be a non-negative integer.';
    }

    return $errors;
}

function readJson(): array|false
{
    $data = json_decode(file_get_contents('php://input'));

    if (!is_object($data)) {
        return false;
    }

    return get_object_vars($data);
}

try {
    switch ($method) {

        case 'GET':
            if (isset($_GET['id'])) {
                $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

                if ($id === false || $id < 1) {
                    respond(404, ['error' => 'not found']);
                }

                $stmt = $pdo->prepare(
                    'SELECT * FROM products WHERE id = :id'
                );
                $stmt->execute(['id' => $id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    respond(404, ['error' => 'not found']);
                }

                respond(200, $product);
            }

            $stmt = $pdo->prepare('SELECT * FROM products ORDER BY id');
            $stmt->execute();

            respond(200, $stmt->fetchAll(PDO::FETCH_ASSOC));

        case 'POST':
            $data = readJson();

            if ($data === false) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => ['_json' => 'Invalid JSON']
                ]);
            }

            $errors = validateProduct($data);

            if ($errors) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => $errors
                ]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO products (name, price, stock)
                 VALUES (:name, :price, :stock)'
            );

            $stmt->execute([
                'name' => trim($data['name']),
                'price' => $data['price'],
                'stock' => $data['stock'] ?? 0
            ]);

            $id = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
            $stmt->execute(['id' => $id]);

            respond(201, $stmt->fetch(PDO::FETCH_ASSOC));

        case 'PUT':
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if ($id === false || $id === null || $id < 1) {
                respond(404, ['error' => 'not found']);
            }

            $stmt = $pdo->prepare('SELECT id FROM products WHERE id = :id');
            $stmt->execute(['id' => $id]);

            if (!$stmt->fetch()) {
                respond(404, ['error' => 'not found']);
            }

            $data = readJson();

            if ($data === false) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => ['_json' => 'Invalid JSON']
                ]);
            }

            $errors = validateProduct($data);

            if ($errors) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => $errors
                ]);
            }

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET name = :name, price = :price, stock = :stock
                 WHERE id = :id'
            );

            $stmt->execute([
                'name' => trim($data['name']),
                'price' => $data['price'],
                'stock' => $data['stock'] ?? 0,
                'id' => $id
            ]);

            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
            $stmt->execute(['id' => $id]);

            respond(200, $stmt->fetch(PDO::FETCH_ASSOC));

        case 'DELETE':
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if ($id === false || $id === null || $id < 1) {
                respond(404, ['error' => 'not found']);
            }

            $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() === 0) {
                respond(404, ['error' => 'not found']);
            }

            respond(200, ['deleted' => true]);

        default:
            respond(405, ['error' => 'method not allowed']);
    }

} catch (Throwable $e) {
    respond(500, ['error' => 'internal server error']);
}
