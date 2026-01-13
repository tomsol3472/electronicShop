<?php
require_once "db_connect.php";

$message = "";

// Fetch categories for dropdown
$categories = [];
$catQuery = "SELECT id, name FROM categories WHERE is_active = 1";
$result = $conn->query($catQuery);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $category_id = intval($_POST['category_id']);

    // Validate inputs
    if (empty($name) || empty($price) || empty($category_id)) {
        $message = "❌ Please fill in all required fields!";
    } else {
        // Check if category exists
        $catCheck = $conn->prepare("SELECT id FROM categories WHERE id = ? AND is_active = 1");
        $catCheck->bind_param("i", $category_id);
        $catCheck->execute();
        $catCheck->store_result();
        
        if ($catCheck->num_rows === 0) {
            $message = "❌ Selected category does not exist!";
        } else {
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['image']['tmp_name'];
                $fileName = time() . "_" . basename($_FILES['image']['name']);
                $fileSize = $_FILES['image']['size'];
                $fileType = mime_content_type($fileTmp);

                if ($fileSize > 5 * 1024 * 1024) {
                    $message = "❌ Image must be less than 5MB!";
                } elseif (!in_array($fileType, ['image/jpeg', 'image/png', 'image/webp'])) {
                    $message = "❌ Invalid image format! Only JPG, PNG, or WEBP allowed.";
                } else {
                    // Create uploads directory structure matching your database pattern
                    $uploadDir = "assets/shared/images/products/";
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $uploadPath = $uploadDir . $fileName;

                    if (move_uploaded_file($fileTmp, $uploadPath)) {
                        // ✅ FIXED IMAGE PATH to include project folder
                        $imagePath = "/electronicShop/assets/shared/images/products/" . $fileName;
                        
                        // Generate SKU
                        $sku = "PROD" . time() . rand(100, 999);
                        
                        $sql = "INSERT INTO products (name, description, price, quantity, category_id, image_url, sku, is_active) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
                        $stmt = $conn->prepare($sql);
                        if ($stmt) {
                            // ✅ FIXED PARAM BIND COUNT
                            $stmt->bind_param("ssdiiss", $name, $description, $price, $quantity, $category_id, $imagePath, $sku);

                            if ($stmt->execute()) {
                                $message = "✅ Product added successfully!";
                                // Clear form after successful submission
                                echo '<script>
                                    setTimeout(function() {
                                        document.getElementById("productForm").reset();
                                        document.getElementById("fileName").textContent = "No file chosen";
                                    }, 1000);
                                </script>';
                            } else {
                                $message = "❌ Database error: " . $stmt->error;
                                error_log("Database error: " . $stmt->error);
                            }
                            $stmt->close();
                        } else {
                            $message = "❌ Database preparation error: " . $conn->error;
                            error_log("Database preparation error: " . $conn->error);
                        }
                    } else {
                        $message = "❌ Failed to upload image! Check directory permissions.";
                        error_log("Failed to upload image to: $uploadPath");
                    }
                }
            } else {
                $upload_error = $_FILES['image']['error'] ?? 'Unknown';
                $message = "❌ Please upload a product image! Error: " . $upload_error;
            }
        }
        $catCheck->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Product - GGAHTT Electronics</title>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f5f6fa;
    color: #333;
    line-height: 1.6;
}

.container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

.header h1 {
    font-size: 2.5em;
    margin-bottom: 10px;
    font-weight: 700;
}

.header p {
    font-size: 1.1em;
    opacity: 0.9;
}

.message {
    padding: 15px 20px;
    margin-bottom: 25px;
    border-radius: 8px;
    font-weight: 500;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 1em;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1em;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #0d6efd;
    background: white;
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.file-input-wrapper {
    position: relative;
    margin-bottom: 10px;
}

.file-input-button {
    display: inline-block;
    padding: 12px 25px;
    background: #0d6efd;
    color: white;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
    text-align: center;
    border: 2px solid #0d6efd;
}

.file-input-button:hover {
    background: #0b5ed7;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
}

.file-input-wrapper input[type="file"] {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.file-name {
    padding: 10px 15px;
    background: #e9ecef;
    border-radius: 6px;
    font-size: 0.9em;
    color: #6c757d;
    border: 1px dashed #dee2e6;
}

.submit-btn {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1em;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
}

.submit-btn:active {
    transform: translateY(0);
}

.back-link {
    display: inline-block;
    padding: 12px 25px;
    background: #6c757d;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s ease;
    font-weight: 500;
    text-align: center;
}

.back-link:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    color: white;
    text-decoration: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 15px;
    }
    
    .header h1 {
        font-size: 2em;
    }
    
    .card {
        padding: 20px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
}
</style>
</head>
<body>

<div class="container">
  <div class="header">
    <h1>Add New Product</h1>
    <p>Expand our electronics collection with the latest gadgets and tech</p>
  </div>

  <?php if ($message): ?>
    <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="card">
    <form method="POST" enctype="multipart/form-data" id="productForm">
      <div class="form-group">
        <label for="name">Product Name *</label>
        <input type="text" id="name" name="name" placeholder="e.g., Wireless Bluetooth Headphones" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
      </div>

      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" placeholder="Describe the product features and specifications"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
      </div>

      <div class="form-group">
        <label for="price">Price ($) *</label>
        <input type="number" id="price" name="price" step="0.01" min="0" placeholder="0.00" required value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>">
      </div>

      <div class="form-group">
        <label for="quantity">Quantity *</label>
        <input type="number" id="quantity" name="quantity" min="0" placeholder="0" required value="<?= isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : '' ?>">
      </div>

      <div class="form-group">
        <label for="category_id">Category *</label>
        <select id="category_id" name="category_id" required>
          <option value="">Select a Category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="image">Product Image *</label>
        <div class="file-input-wrapper">
          <div class="file-input-button">
            <span>Choose Product Image</span>
          </div>
          <input type="file" id="image" name="image" accept="image/*" required>
        </div>
        <div class="file-name" id="fileName">No file chosen</div>
        <small style="color: #6c757d; display: block; margin-top: 5px;">
          Supported formats: JPG, PNG, WEBP | Max size: 5MB
        </small>
      </div>

      <button type="submit" class="submit-btn">Add Product</button>
    </form>
  </div>
  
  <a href="admin.php" class="back-link">← Back to Dashboard</a>
</div>

<script>
  document.getElementById('image').addEventListener('change', function(e) {
    const fileName = e.target.files[0] ? e.target.files[0].name : 'No file chosen';
    document.getElementById('fileName').textContent = fileName;
  });

  // Form validation
  document.getElementById('productForm').addEventListener('submit', function(e) {
    const price = document.getElementById('price').value;
    const quantity = document.getElementById('quantity').value;
    const image = document.getElementById('image').files[0];
    
    if (price < 0) {
      alert('Price cannot be negative!');
      e.preventDefault();
      return;
    }
    
    if (quantity < 0) {
      alert('Quantity cannot be negative!');
      e.preventDefault();
      return;
    }
    
    if (image) {
      const fileSize = image.size / 1024 / 1024; // in MB
      if (fileSize > 5) {
        alert('Image size must be less than 5MB!');
        e.preventDefault();
        return;
      }
    }
  });

  // Show loading state on form submission
  document.getElementById('productForm').addEventListener('submit', function() {
    const submitBtn = this.querySelector('.submit-btn');
    submitBtn.textContent = 'Adding Product...';
    submitBtn.disabled = true;
  });
</script>

</body>
</html>
