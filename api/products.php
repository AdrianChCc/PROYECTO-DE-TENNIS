<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../database-config.php';

$db = new DatabaseConfig();
$pdo = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        // Get all products or specific product
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $product = $stmt->fetch();
            echo json_encode($product ?: ['error' => 'Product not found']);
        } else {
            $category = $_GET['category'] ?? null;
            $active = $_GET['active'] ?? null;
            
            $sql = "SELECT * FROM products WHERE 1=1";
            $params = [];
            
            if ($category) {
                $sql .= " AND category = ?";
                $params[] = $category;
            }
            
            if ($active !== null) {
                $sql .= " AND is_active = ?";
                $params[] = $active ? 1 : 0;
            }
            
            $sql .= " ORDER BY created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            echo json_encode($products);
        }
        break;
        
    case 'POST':
        // Create new product
        $required_fields = ['name', 'description', 'price'];
        foreach ($required_fields as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Field $field is required"]);
                exit;
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO products (name, description, price, image_url, category, stock, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $input['name'],
            $input['description'],
            $input['price'],
            $input['image_url'] ?? '',
            $input['category'] ?? 'general',
            $input['stock'] ?? 0,
            $input['is_active'] ?? true
        ]);
        
        if ($result) {
            $productId = $pdo->lastInsertId();
            echo json_encode(['success' => true, 'product_id' => $productId]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create product']);
        }
        break;
        
    case 'PUT':
        // Update product
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Product ID is required']);
            exit;
        }
        
        $productId = $_GET['id'];
        $updateFields = [];
        $values = [];
        
        if (isset($input['name'])) {
            $updateFields[] = "name = ?";
            $values[] = $input['name'];
        }
        if (isset($input['description'])) {
            $updateFields[] = "description = ?";
            $values[] = $input['description'];
        }
        if (isset($input['price'])) {
            $updateFields[] = "price = ?";
            $values[] = $input['price'];
        }
        if (isset($input['image_url'])) {
            $updateFields[] = "image_url = ?";
            $values[] = $input['image_url'];
        }
        if (isset($input['category'])) {
            $updateFields[] = "category = ?";
            $values[] = $input['category'];
        }
        if (isset($input['stock'])) {
            $updateFields[] = "stock = ?";
            $values[] = $input['stock'];
        }
        if (isset($input['is_active'])) {
            $updateFields[] = "is_active = ?";
            $values[] = $input['is_active'] ? 1 : 0;
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No fields to update']);
            exit;
        }
        
        $values[] = $productId;
        $sql = "UPDATE products SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($values)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update product']);
        }
        break;
        
    case 'DELETE':
        // Delete product
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Product ID is required']);
            exit;
        }
        
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$_GET['id']])) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete product']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
?>

