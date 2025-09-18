<?php
// admin_upload_product.php
session_start();
require_once 'db.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['product_image'])) {
    // Validate file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($_FILES['product_image']['type'], $allowedTypes)) {
        $error = "Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.";
    } elseif ($_FILES['product_image']['size'] > $maxFileSize) {
        $error = "File size exceeds 5MB limit.";
    } else {
        $targetDir = "uploads/products/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $fileExt = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('product_', true) . '.' . strtolower($fileExt);
        $targetFile = $targetDir . $fileName;
        
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetFile)) {
            // Save to database
            $stmt = $conn->prepare("INSERT INTO product_ads (image_path, uploaded_at) VALUES (?, NOW())");
            $stmt->bind_param("s", $targetFile);
            if ($stmt->execute()) {
                $success = "Product image uploaded successfully!";
            } else {
                $error = "Database error: " . $stmt->error;
                unlink($targetFile); // Clean up the uploaded file
            }
            $stmt->close();
        } else {
            $error = "Failed to upload image. Please try again.";
        }
    }
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // Verify the image exists and belongs to the system
    $stmt = $conn->prepare("SELECT image_path FROM product_ads WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->bind_result($imgPath);
    $stmt->fetch();
    $stmt->close();
    
    if ($imgPath && file_exists($imgPath)) {
        if (unlink($imgPath)) {
            // Delete from database
            $stmt = $conn->prepare("DELETE FROM product_ads WHERE id = ?");
            $stmt->bind_param("i", $delete_id);
            if ($stmt->execute()) {
                $delete_success = "Product image deleted successfully!";
            } else {
                $error = "Failed to delete database record.";
            }
            $stmt->close();
        } else {
            $error = "Failed to delete image file.";
        }
    } else {
        $error = "Image not found or already deleted.";
    }
}

// List all uploaded images
$res = $conn->query("SELECT id, image_path, uploaded_at FROM product_ads ORDER BY uploaded_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Image Management | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .upload-section {
            background: var(--light-gray);
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .product-card {
            transition: transform 0.2s;
            border: none;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .product-card:hover {
            transform: translateY(-5px);
        }
        
        .product-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        
        .product-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1rem;
            background: white;
            border-top: 1px solid #eee;
        }
        
        .btn-delete {
            color: var(--danger-color);
            background: none;
            border: none;
        }
        
        .btn-delete:hover {
            color: #c0392b;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1 class="mb-4"><i class="fas fa-images me-2"></i>Product Image Management</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($delete_success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($delete_success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="upload-section">
            <h2 class="h4 mb-3"><i class="fas fa-upload me-2"></i>Upload New Product Image</h2>
            <form method="POST" enctype="multipart/form-data" class="row g-3">
                <div class="col-md-8">
                    <input type="file" class="form-control" name="product_image" id="productImage" accept="image/*" required>
                    <div class="form-text">Allowed formats: JPG, PNG, GIF, WEBP (Max 5MB)</div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-cloud-upload-alt me-2"></i>Upload
                    </button>
                </div>
            </form>
        </div>
        
        <h2 class="h4 mb-3"><i class="fas fa-list me-2"></i>Uploaded Product Images</h2>
        
        <?php if ($res->num_rows > 0): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php while ($row = $res->fetch_assoc()): ?>
                    <div class="col">
                        <div class="product-card">
                            <img src="<?php echo htmlspecialchars($row['image_path']); ?>" class="product-img" alt="Product Image">
                            <div class="product-actions">
                                <small class="text-muted">
                                    <?php echo date('M j, Y g:i a', strtotime($row['uploaded_at'])); ?>
                                </small>
                                <a href="?delete=<?php echo $row['id']; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this image?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>No Product Images Found</h3>
                <p>Upload your first product image using the form above.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhance file input with preview
        document.getElementById('productImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    // Could add preview functionality here if needed
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>