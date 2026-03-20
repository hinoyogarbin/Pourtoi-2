<?php
/**
 * PourToi — Products API
 * api/products.php
 *
 * GET  ?action=list[&category=&search=&featured=1]
 * GET  ?action=get&id=N
 * POST action=create  (admin)
 * POST action=update  (admin)
 * POST action=delete  (admin)
 */
require_once __DIR__ . '/../config/database.php';
startSession();

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'list';

switch ($action) {
    // ── Public: list products ─────────────────────────────
    case 'list':
        $where  = ['1=1'];
        $params = [];

        if (!empty($_GET['category'])) {
            $where[]  = 'category = ?';
            $params[] = $_GET['category'];
        }
        if (!empty($_GET['search'])) {
            $where[]  = '(name LIKE ? OR description LIKE ?)';
            $s        = '%' . $_GET['search'] . '%';
            $params[] = $s;
            $params[] = $s;
        }
        if (!empty($_GET['featured'])) {
            $where[]  = 'is_featured = 1';
        }

        $sql  = 'SELECT * FROM products WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    // ── Public: single product ────────────────────────────
    case 'get':
        $id   = (int) ($_GET['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM products WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        $row  = $stmt->fetch();
        if (!$row) { echo json_encode(['success' => false, 'message' => 'Not found']); break; }

        // Log product view
        if (isLoggedIn()) {
            logAction('view_product', "Product ID: $id");
        }
        echo json_encode(['success' => true, 'data' => $row]);
        break;

    // ── Admin: create ─────────────────────────────────────
    case 'create':
        if (!isAdmin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
        $data = [
            trim($_POST['name']        ?? ''),
            trim($_POST['category']    ?? 'Top'),
            trim($_POST['size']        ?? 'M'),
            trim($_POST['description'] ?? ''),
            (float) ($_POST['price']   ?? 0),
            handleUpload(),
            trim($_POST['model_path']  ?? ''),
            (int)  ($_POST['is_featured'] ?? 0),
        ];
        if (!$data[0]) { echo json_encode(['success'=>false,'message'=>'Name required']); break; }
        $stmt = db()->prepare('INSERT INTO products (name,category,size,description,price,image_path,model_path,is_featured) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute($data);
        logAction('admin_create_product', "Created: {$data[0]}");
        echo json_encode(['success'=>true,'id'=>db()->lastInsertId()]);
        break;

    // ── Admin: update ─────────────────────────────────────
    case 'update':
        if (!isAdmin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
        $id   = (int) ($_POST['id'] ?? 0);
        $img  = handleUpload();
        // Only update image if a new file was uploaded
        if ($img) {
            $stmt = db()->prepare('UPDATE products SET name=?,category=?,size=?,description=?,price=?,image_path=?,model_path=?,is_featured=? WHERE id=?');
            $stmt->execute([trim($_POST['name']),trim($_POST['category']),trim($_POST['size']),trim($_POST['description']),(float)$_POST['price'],$img,trim($_POST['model_path']),(int)$_POST['is_featured'],$id]);
        } else {
            $stmt = db()->prepare('UPDATE products SET name=?,category=?,size=?,description=?,price=?,model_path=?,is_featured=? WHERE id=?');
            $stmt->execute([trim($_POST['name']),trim($_POST['category']),trim($_POST['size']),trim($_POST['description']),(float)$_POST['price'],trim($_POST['model_path']),(int)$_POST['is_featured'],$id]);
        }
        logAction('admin_update_product', "Updated ID: $id");
        echo json_encode(['success'=>true]);
        break;

    // ── Admin: delete ─────────────────────────────────────
    case 'delete':
        if (!isAdmin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
        $id   = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM products WHERE id=?');
        $stmt->execute([$id]);
        logAction('admin_delete_product', "Deleted ID: $id");
        echo json_encode(['success'=>true]);
        break;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action']);
}

/* ── Image upload helper ─────────────────────────────────── */
function handleUpload(): string {
    if (empty($_FILES['image']['tmp_name'])) return '';
    $allowed = ['image/jpeg','image/png','image/webp'];
    $mime    = mime_content_type($_FILES['image']['tmp_name']);
    if (!in_array($mime, $allowed)) return '';
    $ext  = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $name = 'product_' . uniqid() . '.' . $ext;
    $dest = UPLOAD_DIR . $name;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    move_uploaded_file($_FILES['image']['tmp_name'], $dest);
    return 'assets/images/products/' . $name;
}
