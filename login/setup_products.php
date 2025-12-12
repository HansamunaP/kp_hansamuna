<?php
// setup_products.php
include "db.php";

echo "<h3>Setup Produk Sample...</h3>";

// Hapus produk yang sudah ada (optional)
$conn->query("DELETE FROM products");

// Data produk sample
$products = [
    [
        'name' => 'Jus Jeruk Segar',
        'description' => 'Jus jeruk murni tanpa gula tambahan, kaya vitamin C',
        'price' => 15000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1613478223719-2ab802602423?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 50
    ],
    [
        'name' => 'Jus Mangga Manis',
        'description' => 'Jus mangga segar dengan rasa manis alami',
        'price' => 18000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1598171707953-13d4bbf781ec?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 35
    ],
    [
        'name' => 'Jus Alpukat Creamy',
        'description' => 'Jus alpukat lembut dengan susu dan madu',
        'price' => 20000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1626701824850-1f5a975ffb2c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 25
    ],
    [
        'name' => 'Jus Stroberi Segar',
        'description' => 'Jus stroberi merah dengan rasa asam manis',
        'price' => 17000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1603561591411-07134e71a2a9?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 40
    ],
    [
        'name' => 'Jus Nanas Tropis',
        'description' => 'Jus nanas segar dengan sensasi tropis',
        'price' => 16000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1587017539504-67cfbddac569?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 30
    ],
    [
        'name' => 'Jus Semangka Dingin',
        'description' => 'Jus semangka menyegarkan, perfect untuk cuaca panas',
        'price' => 14000,
        'category' => 'Jus Buah',
        'image' => 'https://images.unsplash.com/photo-1625994531274-2c340b30a539?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 45
    ],
    [
        'name' => 'Jus Wortel Sehat',
        'description' => 'Jus wortel kaya vitamin A untuk kesehatan mata',
        'price' => 13000,
        'category' => 'Jus Sayur',
        'image' => 'https://images.unsplash.com/photo-1626701824850-1f5a975ffb2c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 20
    ],
    [
        'name' => 'Jus Tomat Segar',
        'description' => 'Jus tomat dengan rasa segar dan menyehatkan',
        'price' => 12000,
        'category' => 'Jus Sayur',
        'image' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=500&q=80',
        'stock' => 15
    ]
];

// Insert produk sample
$successCount = 0;
foreach ($products as $product) {
    $stmt = $conn->prepare("INSERT INTO products (name, description, price, category, image, stock) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdssi", 
        $product['name'],
        $product['description'], 
        $product['price'],
        $product['category'],
        $product['image'],
        $product['stock']
    );
    
    if ($stmt->execute()) {
        $successCount++;
        echo "<p style='color: green;'>✅ {$product['name']} berhasil ditambahkan</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambah {$product['name']}: " . $conn->error . "</p>";
    }
    $stmt->close();
}

echo "<h3 style='color: green;'>✅ {$successCount} produk berhasil ditambahkan!</h3>";
echo "<p><a href='beranda.php'>Lihat Beranda</a></p>";
?>