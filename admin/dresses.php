<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdminLogin();

$db = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_dress') {
            $stmt = $db->prepare("INSERT INTO dresses (brand_id, name, description, price_min, price_max, size_range, color, style, is_available, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $is_available = isset($_POST['is_available']) ? 1 : 0;
            $featured = isset($_POST['featured']) ? 1 : 0;
            $stmt->bind_param("issddsssii", $_POST['brand_id'], $_POST['name'], $_POST['description'], 
                $_POST['price_min'], $_POST['price_max'], $_POST['size_range'], $_POST['color'], $_POST['style'], $is_available, $featured);
            $stmt->execute();
            $stmt->close();
            $success = "Dress added successfully!";
        } elseif ($_POST['action'] === 'update_dress') {
            $stmt = $db->prepare("UPDATE dresses SET brand_id = ?, name = ?, description = ?, price_min = ?, price_max = ?, size_range = ?, color = ?, style = ?, is_available = ?, featured = ? WHERE id = ?");
            $is_available = isset($_POST['is_available']) ? 1 : 0;
            $featured = isset($_POST['featured']) ? 1 : 0;
            $stmt->bind_param("issddsssiii", $_POST['brand_id'], $_POST['name'], $_POST['description'], 
                $_POST['price_min'], $_POST['price_max'], $_POST['size_range'], $_POST['color'], $_POST['style'], $is_available, $featured, $_POST['dress_id']);
            $stmt->execute();
            $stmt->close();
            $success = "Dress updated successfully!";
        } elseif ($_POST['action'] === 'delete_dress') {
            $stmt = $db->prepare("DELETE FROM dresses WHERE id = ?");
            $stmt->bind_param("i", $_POST['dress_id']);
            $stmt->execute();
            $stmt->close();
            $success = "Dress deleted successfully!";
        }
    }
}

// Get filter parameters
$brand_filter = isset($_GET['brand']) ? intval($_GET['brand']) : 0;
$availability_filter = isset($_GET['availability']) ? $_GET['availability'] : '';

// Build query
$query = "SELECT d.*, b.name as brand_name 
          FROM dresses d 
          JOIN brands b ON d.brand_id = b.id 
          WHERE 1=1";

if ($brand_filter) {
    $query .= " AND d.brand_id = ?";
}

if ($availability_filter !== '') {
    $query .= " AND d.is_available = ?";
}

$query .= " ORDER BY b.name, d.name";

$stmt = $db->prepare($query);

if ($brand_filter && $availability_filter !== '') {
    $avail = intval($availability_filter);
    $stmt->bind_param("ii", $brand_filter, $avail);
} elseif ($brand_filter) {
    $stmt->bind_param("i", $brand_filter);
} elseif ($availability_filter !== '') {
    $avail = intval($availability_filter);
    $stmt->bind_param("i", $avail);
}

$stmt->execute();
$result = $stmt->get_result();
$dresses = [];
while ($row = $result->fetch_assoc()) {
    $dresses[] = $row;
}
$stmt->close();

// Get all brands for dropdowns
$brandsResult = $db->query("SELECT * FROM brands WHERE is_active = 1 ORDER BY display_order, name");
$brands = [];
while ($row = $brandsResult->fetch_assoc()) {
    $brands[] = $row;
}
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Dresses - Admin</title>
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
                <h1>Manage Dresses</h1>
                <button class="btn btn-primary" onclick="showAddDressModal()">Add New Dress</button>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters-bar">
                <form method="GET" class="filters-form">
                    <select name="brand" onchange="this.form.submit()">
                        <option value="">All Brands</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>" <?php echo $brand_filter == $brand['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="availability" onchange="this.form.submit()">
                        <option value="">All Availability</option>
                        <option value="1" <?php echo $availability_filter === '1' ? 'selected' : ''; ?>>Available</option>
                        <option value="0" <?php echo $availability_filter === '0' ? 'selected' : ''; ?>>Not Available</option>
                    </select>
                    
                    <?php if ($brand_filter || $availability_filter !== ''): ?>
                        <a href="dresses.php" class="btn btn-secondary">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Dresses Table -->
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Brand</th>
                            <th>Dress Name</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size Range</th>
                            <th>Price Range</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dresses)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center;">No dresses found. Add your first dress!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dresses as $dress): ?>
                                <tr>
                                    <td><?php echo $dress['id']; ?></td>
                                    <td>
                                        <?php if ($dress['image_url']): ?>
                                            <img src="<?php echo SITE_URL . htmlspecialchars($dress['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($dress['name']); ?>" 
                                                 class="dress-thumbnail">
                                        <?php else: ?>
                                            <div class="no-image">👗</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($dress['brand_name']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($dress['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($dress['style']); ?></td>
                                    <td><?php echo htmlspecialchars($dress['color']); ?></td>
                                    <td><?php echo htmlspecialchars($dress['size_range']); ?></td>
                                    <td>
                                        <?php if ($dress['price_min'] == $dress['price_max']): ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?>
                                        <?php else: ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?> - R<?php echo number_format($dress['price_max'], 0); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $dress['is_available'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $dress['is_available'] ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-secondary" onclick='editDress(<?php echo json_encode($dress); ?>)'>Edit</button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteDress(<?php echo $dress['id']; ?>, '<?php echo htmlspecialchars($dress['name']); ?>')">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Add/Edit Dress Modal -->
    <div id="dressModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Add New Dress</h2>
            <form method="POST" id="dressForm">
                <input type="hidden" name="action" id="formAction" value="add_dress">
                <input type="hidden" name="dress_id" id="dressId">
                
                <div class="form-group">
                    <label for="brand_id">Brand *</label>
                    <select name="brand_id" id="brand_id" required>
                        <option value="">Select Brand</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="name">Dress Name *</label>
                    <input type="text" name="name" id="name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea name="description" id="description" rows="4" required></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price_min">Min Price (ZAR) *</label>
                        <input type="number" name="price_min" id="price_min" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price_max">Max Price (ZAR) *</label>
                        <input type="number" name="price_max" id="price_max" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="size_range">Size Range *</label>
                        <input type="text" name="size_range" id="size_range" placeholder="e.g., 4-16" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="color">Color *</label>
                        <input type="text" name="color" id="color" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="style">Style *</label>
                        <select name="style" id="style" required>
                            <option value="">Select Style</option>
                            <option value="Ball Gown">Ball Gown</option>
                            <option value="A-Line">A-Line</option>
                            <option value="Mermaid">Mermaid</option>
                            <option value="Trumpet">Trumpet</option>
                            <option value="Sheath">Sheath</option>
                            <option value="Empire">Empire</option>
                            <option value="Tea Length">Tea Length</option>
                            <option value="Short">Short</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_available" id="is_available" value="1" checked>
                        Available for Try-On
                    </label>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="featured" id="featured" value="1">
                        Featured Dress (Show first)
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Dress</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?php echo SITE_URL; ?>/assets/js/admin-dresses.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
