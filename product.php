<?php
include "db.php";
$id = intval($_GET['id']);
$product = mysqli_fetch_assoc(mysqli_query($con,"SELECT * FROM products WHERE id='$id'"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?=$product['name']?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
<h2><?=$product['name']?></h2>
<img src="<?=$product['image_url']?>" alt="<?=$product['name']?>" class="product-img">
<p><?=$product['description']?></p>
<p>Price: $<?=$product['price']?></p>
<p>SKU: <?=$product['sku']?></p>
<p>Quantity: <?=$product['quantity']?></p>
<a class="btn" href="cart.php?add=<?=$product['id']?>">Add to Cart</a>
</div>
</body>
</html>
