<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Database Configuration (XAMPP Defaults)
$host = "localhost";
$db_name = "pos_db";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $exception) {
    echo json_encode(["error" => "Connection error: " . $exception->getMessage()]);
    exit();
}

// Simple API Router
$action = $_GET['action'] ?? '';

if ($action == 'get_products') {
    $stmt = $conn->prepare("SELECT * FROM products");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($products);
}

// Get all barcodes for a product (variants)
if ($action == 'get_product_barcodes') {
    $product_id = $_GET['product_id'] ?? null;
    if ($product_id) {
        $stmt = $conn->prepare("SELECT * FROM product_barcodes WHERE product_id = ? ORDER BY created_at ASC");
        $stmt->execute([$product_id]);
        $barcodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($barcodes);
    } else {
        echo json_encode(["error" => "product_id required"]);
    }
}

// Add a new barcode for a product
if ($action == 'add_product_barcode') {
    $data = json_decode(file_get_contents("php://input"), true);
    $product_id = $data['product_id'] ?? null;
    $barcode = $data['barcode'] ?? null;
    $variant_name = $data['variant_name'] ?? '';
    $variant_details = $data['variant_details'] ?? '';
    
    if ($product_id && $barcode) {
        try {
            $stmt = $conn->prepare("INSERT INTO product_barcodes (product_id, barcode, variant_name, variant_details) VALUES (?, ?, ?, ?)");
            $stmt->execute([$product_id, $barcode, $variant_name, $variant_details]);
            echo json_encode(["success" => true, "message" => "Barcode added successfully"]);
        } catch(PDOException $e) {
            echo json_encode(["error" => "Duplicate barcode or database error: " . $e->getMessage()]);
        }
    } else {
        echo json_encode(["error" => "product_id and barcode required"]);
    }
}

// Delete a barcode
if ($action == 'delete_product_barcode') {
    $data = json_decode(file_get_contents("php://input"), true);
    $barcode_id = $data['barcode_id'] ?? null;
    
    if ($barcode_id) {
        $stmt = $conn->prepare("DELETE FROM product_barcodes WHERE id = ?");
        $stmt->execute([$barcode_id]);
        echo json_encode(["success" => true, "message" => "Barcode deleted successfully"]);
    } else {
        echo json_encode(["error" => "barcode_id required"]);
    }
}

// Find product by scanning barcode (from product_barcodes table)
if ($action == 'get_product_by_barcode') {
    $barcode = $_GET['barcode'] ?? null;
    if ($barcode) {
        $stmt = $conn->prepare("SELECT p.*, pb.variant_name, pb.variant_details, pb.id as barcode_id FROM products p 
                                LEFT JOIN product_barcodes pb ON p.id = pb.product_id 
                                WHERE pb.barcode = ? OR p.barcode = ?");
        $stmt->execute([$barcode, $barcode]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            echo json_encode($result);
        } else {
            echo json_encode(["error" => "Product not found"]);
        }
    } else {
        echo json_encode(["error" => "barcode required"]);
    }
}

// Decrease stock for a product id
if ($action == 'decrease_stock') {
    $data = json_decode(file_get_contents("php://input"), true);
    $product_id = $data['product_id'] ?? null;
    $amount = isset($data['amount']) ? (int)$data['amount'] : 1;

    if ($product_id && $amount > 0) {
        try {
            $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                echo json_encode(["error" => "Product not found"]);
                exit;
            }

            if ($product['stock'] <= 0) {
                echo json_encode(["error" => "Product is already out of stock"]);
                exit;
            }

            $newStock = max(0, $product['stock'] - $amount);
            $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmt->execute([$newStock, $product_id]);
            echo json_encode(["success" => true, "stock" => $newStock]);
        } catch(PDOException $e) {
            echo json_encode(["error" => "Failed to update stock: " . $e->getMessage()]);
        }
    } else {
        echo json_encode(["error" => "product_id and amount required"]);
    }
}

// You can add 'add_sale', 'update_stock', etc. here
?>
