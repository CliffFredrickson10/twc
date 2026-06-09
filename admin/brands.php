<?php
require_once '../config/database.php';
require_once 'auth.php';
requireAdminLogin();
requireAdminPermission('manage_brands');

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getDBConnection();
    
    if ($action === 'add_brand') {
        $name = trim($_POST['name'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $displayOrder = intval($_POST['display_order'] ?? 0);
        
        $stmt = $conn->prepare("INSERT INTO brands (name, country, description, display_order) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $name, $country, $description, $displayOrder);
        
        if ($stmt->execute()) {
            $message = "Brand added successfully!";
            $messageType = "success";
        } else {
            $message = "Error adding brand.";
            $messageType = "error";
        }
        $stmt->close();
    }
    
    if ($action === 'update_brand') {
        $id = intval($_POST['brand_id']);
        $name = trim($_POST['name'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $displayOrder = intval($_POST['display_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE brands SET name = ?, country = ?, description = ?, display_order = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("sssiii", $name, $country, $description, $displayOrder, $isActive, $id);
        
        if ($stmt->execute()) {
            $message = "Brand updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating brand.";
            $messageType = "error";
        }
        $stmt->close();
    }
    
    if ($action === 'delete_brand') {
        $id = intval($_POST['brand_id']);
        $stmt = $conn->prepare("DELETE FROM brands WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = "Brand deleted successfully!";
            $messageType = "success";
        } else {
            $message = "Error deleting brand.";
            $messageType = "error";
        }
        $stmt->close();
    }
    
    $conn->close();
}

// Fetch all brands
$conn = getDBConnection();
$brandsResult = $conn->query("SELECT b.*, COUNT(d.id) as dress_count FROM brands b LEFT JOIN dresses d ON b.id = d.brand_id GROUP BY b.id ORDER BY b.display_order, b.name");
$brands = [];
while ($row = $brandsResult->fetch_assoc()) {
    $brands[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Brands - Admin</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>
    
    <div class="admin-container">
        <aside class="admin-sidebar">
            <?php include 'includes/admin-nav.php'; ?>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1>Manage Brands</h1>
                <button onclick="showAddBrandModal()" class="btn btn-primary">+ Add New Brand</button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Country</th>
                            <th>Description</th>
                            <th>Order</th>
                            <th>Dresses</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($brands as $brand): ?>
                            <tr>
                                <td><?php echo $brand['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($brand['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($brand['country']); ?></td>
                                <td><?php echo htmlspecialchars(substr($brand['description'], 0, 60)) . '...'; ?></td>
                                <td><?php echo $brand['display_order']; ?></td>
                                <td><?php echo $brand['dress_count']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $brand['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $brand['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="admin-actions">
                                    <button onclick='editBrand(<?php echo json_encode($brand); ?>)' class="btn-action btn-edit">Edit</button>
                                    <a href="dresses.php?brand_id=<?php echo $brand['id']; ?>" class="btn-action btn-view">Dresses</a>
                                    <button onclick="deleteBrand(<?php echo $brand['id']; ?>, '<?php echo htmlspecialchars($brand['name']); ?>')" class="btn-action btn-delete">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Brand Modal -->
    <div id="brandModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeBrandModal()">&times;</span>
            <h2 id="modalTitle">Add New Brand</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" id="modalAction" value="add_brand">
                <input type="hidden" name="brand_id" id="brandId">
                
                <div class="form-group">
                    <label for="name">Brand Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country">
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="display_order">Display Order</label>
                    <input type="number" id="display_order" name="display_order" value="0">
                </div>
                
                <div class="form-group" id="activeCheckboxGroup" style="display: none;">
                    <label>
                        <input type="checkbox" id="is_active" name="is_active" checked>
                        Active
                    </label>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeBrandModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Brand</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/admin-brands.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
