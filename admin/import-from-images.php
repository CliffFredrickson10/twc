<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

requireAdminLogin();
requireAdminPermission('manage_dresses');

// This script scans the assets/images folder and populates the database with brands and dresses

$imagesBaseDir = __DIR__ . '/../assets/images';
$conn = getDBConnection();

echo "=== Wedding Collective - Database Import from Images ===\n\n";

// Step 1: Delete existing brands and dresses
echo "Step 1: Cleaning database...\n";
$conn->query("DELETE FROM dresses");
$conn->query("DELETE FROM brands");
$conn->query("ALTER TABLE dresses AUTO_INCREMENT = 1");
$conn->query("ALTER TABLE brands AUTO_INCREMENT = 1");
echo "✓ Deleted all existing brands and dresses\n\n";

// Step 2: Scan brands folder
echo "Step 2: Scanning image folders...\n";
$brandDirs = glob($imagesBaseDir . '/*', GLOB_ONLYDIR);
$totalBrands = 0;
$totalDresses = 0;

foreach ($brandDirs as $brandDir) {
    $brandName = basename($brandDir);
    
    // Skip Archive folder
    if ($brandName === 'Archive') {
        echo "- Skipping Archive folder\n";
        continue;
    }
    
    echo "\nProcessing brand: $brandName\n";
    
    // Insert brand
    $stmt = $conn->prepare("INSERT INTO brands (name, description, country, display_order, is_active) VALUES (?, ?, ?, ?, 1)");
    $description = "Exquisite bridal designs from $brandName, featuring elegant and timeless wedding gowns.";
    $country = '';
    $displayOrder = $totalBrands + 1;
    
    $stmt->bind_param("sssi", $brandName, $description, $country, $displayOrder);
    $stmt->execute();
    $brandId = $conn->insert_id;
    $stmt->close();
    
    $totalBrands++;
    echo "  ✓ Created brand ID: $brandId\n";
    
    // Scan for dresses
    $dressDirs = glob($brandDir . '/*', GLOB_ONLYDIR);
    $brandDressCount = 0;
    
    foreach ($dressDirs as $dressDir) {
        $dressName = basename($dressDir);
        
        // Check if this directory has images directly
        $images = glob($dressDir . '/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE);
        
        if (empty($images)) {
            // This might be a subcollection (like Moonlight Collection), check one level deeper
            $subDressDirs = glob($dressDir . '/*', GLOB_ONLYDIR);
            foreach ($subDressDirs as $subDressDir) {
                $subDressName = basename($subDressDir);
                $subImages = glob($subDressDir . '/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE);
                
                if (!empty($subImages)) {
                    // Create dress with subcollection info
                    $fullDressName = $subDressName;
                    $collection = basename($dressDir); // e.g., "Moonlight Collection"
                    $imageUrl = str_replace(__DIR__ . '/../assets', '/assets', $subImages[0]);
                    
                    insertDress($conn, $brandId, $fullDressName, $imageUrl, $collection);
                    $brandDressCount++;
                    $totalDresses++;
                }
            }
        } else {
            // Direct dress folder
            $imageUrl = str_replace(__DIR__ . '/../assets', '/assets', $images[0]);
            insertDress($conn, $brandId, $dressName, $imageUrl, null);
            $brandDressCount++;
            $totalDresses++;
        }
    }
    
    echo "  ✓ Added $brandDressCount dresses\n";
}

echo "\n=== Import Complete ===\n";
echo "Total brands imported: $totalBrands\n";
echo "Total dresses imported: $totalDresses\n";

$conn->close();

function insertDress($conn, $brandId, $dressName, $imageUrl, $collection = null) {
    // Clean up dress name (remove codes like "EB-00434 -")
    $cleanName = preg_replace('/^[A-Z]+-\d+\s*-\s*/', '', $dressName);
    $cleanName = trim($cleanName);
    
    // Generate description
    $description = "A stunning bridal gown featuring exquisite craftsmanship and timeless elegance.";
    if ($collection) {
        $description = "From the $collection, this gown showcases exceptional design and luxurious details.";
    }
    
    // Default values
    $style = 'Ball Gown'; // Default style
    $silhouette = 'A-Line'; // Default silhouette
    $fabric = 'Tulle, Lace';
    $neckline = 'Sweetheart';
    $priceMin = 15000.00; // Default min price R15,000
    $priceMax = 25000.00; // Default max price R25,000
    $sizeRange = '2-16';
    $color = 'Ivory';
    $isAvailable = 1;
    $featured = 0;
    
    $stmt = $conn->prepare("INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price_min, price_max, size_range, color, image_url, is_available, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssssddsssii", $brandId, $cleanName, $description, $style, $silhouette, $fabric, $neckline, $priceMin, $priceMax, $sizeRange, $color, $imageUrl, $isAvailable, $featured);
    $stmt->execute();
    $stmt->close();
    
    echo "    - Added dress: $cleanName\n";
}
?>
