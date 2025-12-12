<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

// Koneksi database
include "db.php";

// Ambil data produk
$productQuery = $conn->query("SELECT * FROM products");
$products = $productQuery->fetch_all(MYSQLI_ASSOC);

// Ambil komentar dari database
$comments = [];
$commentQuery = $conn->query("SELECT c.*, u.name as user_name FROM comments c JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC");
if ($commentQuery) {
    $comments = $commentQuery->fetch_all(MYSQLI_ASSOC);
}

// Handle penambahan komentar baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $name = trim($_POST['nama']);
    $pesan = trim($_POST['pesan']);
    
    if (!empty($name) && !empty($pesan)) {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO comments (user_id, name, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $name, $pesan);
        
        if ($stmt->execute()) {
            header("Location: dashboard.php#komentar");
            exit;
        } else {
            $comment_error = "Gagal menyimpan komentar: " . $conn->error;
        }
    } else {
        $comment_error = "Nama dan komentar harus diisi!";
    }
}

// Handle pemesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $nama_pemesan = $_SESSION['user'];
    $alamat = $conn->real_escape_string(trim($_POST['alamat'] ?? ''));
    $metode_pembayaran = $conn->real_escape_string(trim($_POST['metode_pembayaran'] ?? 'Cash'));
    $total_harga = floatval($_POST['total_harga'] ?? 0);
    
    // Validasi data
    if (empty($alamat)) {
        echo "<script>alert('Alamat pengiriman harus diisi!');</script>";
    } elseif ($total_harga <= 0) {
        echo "<script>alert('Keranjang belanja kosong!');</script>";
    } else {
        // Simpan pesanan ke database
        $orderQuery = $conn->prepare("INSERT INTO orders (user_id, nama_pemesan, alamat, metode_pembayaran, total_harga, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $orderQuery->bind_param("isssd", $user_id, $nama_pemesan, $alamat, $metode_pembayaran, $total_harga);
        
        if ($orderQuery->execute()) {
            $order_id = $conn->insert_id;
            
            // Simpan detail pesanan
            if (isset($_POST['cart_items'])) {
                $cart_items = json_decode($_POST['cart_items'], true);
                foreach ($cart_items as $item) {
                    $product_name = $conn->real_escape_string($item['name']);
                    $quantity = intval($item['qty']);
                    $price = floatval($item['price']);
                    $subtotal = floatval($item['qty'] * $item['price']);
                    
                    $detailQuery = $conn->prepare("INSERT INTO order_details (order_id, product_name, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $detailQuery->bind_param("isidd", $order_id, $product_name, $quantity, $price, $subtotal);
                    $detailQuery->execute();
                }
            }
            
            // Redirect ke order tracking
            echo "<script>
                localStorage.removeItem('cart');
                window.location.href = 'order_tracking.php?order_id=$order_id';
            </script>";
            exit;
        } else {
            echo "<script>alert('Gagal membuat pesanan: " . $conn->error . "');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard - Juice Shop</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    html { scroll-behavior: smooth; }
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    .modal {
      display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
      background: rgba(0,0,0,0.4); z-index: 1000; align-items: center; justify-content: center;
    }
    .modal-content {
      background: #fff; border-radius: 12px; width: 400px; max-width: 90%;
      padding: 28px 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.13);
    }
    .author-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: bold;
    }
  </style>
</head>
<body class="bg-gradient-to-b from-orange-50 to-yellow-100">

<!-- Navbar -->
<nav class="fixed top-0 left-0 w-full flex justify-between items-center px-6 py-4 bg-black/40 backdrop-blur-md z-50">
  <div class="text-2xl font-bold text-white flex items-center gap-2">🍹 Juice Shop</div>
  <ul class="hidden md:flex space-x-10 text-white font-medium">
    <li><a href="#beranda" class="hover:text-yellow-300">Beranda</a></li>
    <li><a href="#menu" class="hover:text-yellow-300">Menu</a></li>
    <li><a href="order_tracking.php" class="hover:text-yellow-300">
        <i class="fas fa-shipping-fast"></i> Lacak Pesanan
    </a></li>
    <li><a href="product_reviews.php" class="hover:text-yellow-300">
        <i class="fas fa-star"></i> Beri Rating
    </a></li>
    <li><a href="#komentar" class="hover:text-yellow-300">Komentar</a></li>
    <li><a href="#laporan" class="hover:text-yellow-300">Hubungi Kami</a></li>
    <li><a href="logout.php" class="hover:text-yellow-300">Log Out</a></li>
  </ul>
</nav>

<!-- Icon Keranjang -->
<div id="cart-icon" onclick="openCart()" 
     class="fixed bottom-5 right-5 bg-orange-500 text-white px-4 py-3 rounded-full shadow-lg cursor-pointer z-50 flex items-center gap-2 hover:bg-orange-600 transition">
  <i class="fas fa-shopping-cart"></i>
  <span id="cart-count">0</span>
</div>

<!-- Hero Section -->
<header id="beranda" class="min-h-screen flex flex-col md:flex-row justify-center items-center px-6 bg-gradient-to-r from-orange-400 to-yellow-300 text-white pt-20">
  <div class="max-w-md text-center md:text-left">
    <h1 class="text-4xl md:text-5xl font-bold mb-4">
      Kesegaran Alami, <span class="text-yellow-300">Langsung di Gelasmu!</span>
    </h1>
    <p class="mb-6 text-lg">Nikmati sensasi jus buah alami, tanpa pengawet dan tanpa tambahan gula!</p>
    <div class="flex gap-4">
      <a href="#menu" class="bg-orange-500 hover:bg-orange-600 px-6 py-3 rounded-lg shadow-md font-semibold transition inline-block">
        Pesan Sekarang
      </a>
      <a href="order_tracking.php" class="bg-white text-orange-500 hover:bg-gray-100 px-6 py-3 rounded-lg shadow-md font-semibold transition inline-block">
        <i class="fas fa-shipping-fast mr-2"></i>Lacak Pesanan
      </a>
    </div>
  </div>
  <img src="beranda%20utama%202.png" alt="Ilustrasi jus buah utama" class="w-72 mt-8 md:mt-0 md:ml-12 rounded-lg shadow-lg">
</header>

<!-- Menu Section -->
<section id="menu" class="py-16 bg-gray-900 text-white">
  <h2 class="text-3xl font-bold text-center mb-6">Menu Recommended</h2>

  <!-- 🔍 Search Produk -->
  <div class="max-w-md mx-auto mb-10 px-4">
    <input type="text" id="searchInput" onkeyup="searchProduct()" 
           placeholder="Cari produk jus..." 
           class="w-full p-3 rounded-lg text-black border border-gray-300 focus:ring-2 focus:ring-orange-500">
  </div>

  <div id="product-list" class="flex flex-wrap justify-center gap-8">
    <?php foreach ($products as $product): ?>
    <div class="bg-white text-gray-900 rounded-lg shadow-lg p-4 w-60 transition-transform hover:scale-105" data-name="<?php echo htmlspecialchars($product['name']); ?>">
      <img src="<?php echo $product['image'] ?: 'default-juice.jpg'; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="rounded-lg mb-4 w-full h-40 object-cover">
      <h3 class="text-xl font-semibold"><?php echo htmlspecialchars($product['name']); ?></h3>
      <p class="text-sm mb-2 text-gray-600"><?php echo htmlspecialchars($product['description']); ?></p>
      <p class="text-lg font-bold mb-4 text-orange-600">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
      
      <button onclick="addToCart('<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)" 
              class="w-full bg-orange-500 text-white px-4 py-2 rounded-lg hover:bg-orange-600 transition font-semibold">
        <i class="fas fa-cart-plus mr-2"></i>Tambah ke Keranjang
      </button>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Modal keranjang -->
  <div id="cart-modal" class="hidden fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white text-black p-6 rounded-lg shadow-xl w-80 z-50">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-xl font-semibold">Keranjang Belanja</h3>
      <button onclick="closeCart()" class="text-gray-500 hover:text-gray-700">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div id="cart-items" class="mb-4 max-h-60 overflow-y-auto space-y-2"></div>
    <div id="cart-total" class="font-semibold text-right mb-4 text-lg"></div>
    <button onclick="checkout()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg mb-2 font-semibold">
      <i class="fas fa-credit-card mr-2"></i>Checkout
    </button>
    <button onclick="closeCart()" class="w-full bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold">
      <i class="fas fa-times mr-2"></i>Tutup
    </button>
  </div>
</section>

<!-- Modal Checkout -->
<div id="checkout-modal" class="modal">
  <div class="modal-content">
    <h3 class="text-xl font-semibold mb-4">Checkout Pesanan</h3>
    <form method="POST" action="">
      <input type="hidden" name="cart_items" id="cart-items-data">
      <input type="hidden" name="total_harga" id="total-harga">
      
      <div class="mb-4">
        <label class="block mb-1 font-medium">Nama Pemesan</label>
        <input type="text" value="<?php echo $_SESSION['user']; ?>" class="w-full p-2 border rounded bg-gray-50" readonly>
      </div>
      
      <div class="mb-4">
        <label class="block mb-1 font-medium">Alamat Pengiriman*</label>
        <textarea name="alamat" required class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-500" rows="3" placeholder="Masukkan alamat lengkap pengiriman"></textarea>
      </div>
      
      <div class="mb-4">
        <label class="block mb-1 font-medium">Metode Pembayaran*</label>
        <select name="metode_pembayaran" required class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-500">
          <option value="">Pilih Metode</option>
          <option value="Cash" selected>Cash (Bayar di Tempat)</option>
          <option value="OVO">OVO</option>
          <option value="DANA">DANA</option>
          <option value="Gopay">Gopay</option>
          <option value="QRIS">QRIS</option>
          <option value="Transfer Bank">Transfer Bank</option>
        </select>
      </div>
      
      <div class="flex gap-2">
        <button type="button" onclick="closeCheckout()" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold">
          Batal
        </button>
        <button type="submit" name="place_order" class="flex-1 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold">
          <i class="fas fa-check mr-2"></i>Konfirmasi Pesanan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Komentar Section -->
<section id="komentar" class="py-16 bg-yellow-100">
  <h2 class="text-3xl font-bold text-center mb-8 text-orange-500">Apa Kata Mereka?</h2>
  <div id="comment-list" class="flex space-x-6 overflow-x-auto px-6 pb-4 scrollbar-hide">
    <?php if (count($comments) > 0): ?>
      <?php foreach ($comments as $comment): ?>
        <div class="bg-white shadow-lg rounded-xl p-6 w-72 flex-shrink-0">
          <p class="text-gray-700 mb-4">"<?php echo htmlspecialchars($comment['message']); ?>"</p>
          <div class="flex items-center gap-3">
            <div class="author-avatar"><?php echo strtoupper(substr($comment['user_name'], 0, 1)); ?></div>
            <div>
              <span class="font-semibold"><?php echo htmlspecialchars($comment['user_name']); ?></span>
              <p class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($comment['created_at'])); ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="bg-white shadow-lg rounded-xl p-6 w-72 flex-shrink-0">
        <p class="text-gray-700 mb-4">"Belum ada komentar. Jadilah yang pertama memberikan komentar!"</p>
        <div class="flex items-center gap-3">
          <div class="author-avatar">A</div>
          <span class="font-semibold">Admin</span>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Form Tambah Komentar -->
  <div class="mt-10 max-w-md mx-auto bg-white p-6 rounded-lg shadow-lg">
    <h3 class="text-xl font-semibold mb-4 text-center text-orange-500">Tulis Komentar Anda</h3>
    <?php if (isset($comment_error)): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <i class="fas fa-exclamation-circle mr-2"></i><?php echo $comment_error; ?>
      </div>
    <?php endif; ?>
    <form method="POST" action="" class="space-y-4">
      <input type="text" id="nama" name="nama" placeholder="Nama Anda" required 
             value="<?php echo isset($_SESSION['user']) ? $_SESSION['user'] : ''; ?>" 
             class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
      <textarea id="pesan" name="pesan" placeholder="Komentar Anda" rows="3" required 
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"></textarea>
      <button type="submit" name="add_comment" class="w-full bg-orange-500 hover:bg-orange-600 text-white p-3 rounded-lg font-semibold transition">
        <i class="fas fa-paper-plane mr-2"></i>Kirim Komentar
      </button>
    </form>
  </div>
</section>

<!-- Hubungi Kami Section -->
<section id="laporan" class="py-16 bg-gray-100">
  <h2 class="text-3xl font-bold text-center mb-8 text-orange-500">Hubungi Kami</h2>
  <div class="max-w-lg mx-auto bg-white p-6 rounded-lg shadow-lg">
    <form id="laporanForm" action="https://formsubmit.co/your-email@gmail.com" method="POST" class="space-y-4">
      <input type="hidden" name="_subject" value="Laporan dari Pelanggan - Juice Shop">
      <input type="hidden" name="_template" value="table">
      <input type="hidden" name="_next" value="#laporan">
      
      <div>
        <label for="laporanNama" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
        <input type="text" id="laporanNama" name="nama" placeholder="Nama Anda" required 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
      </div>
      
      <div>
        <label for="laporanEmail" class="block text-sm font-medium text-gray-700 mb-1">Alamat Email</label>
        <input type="email" id="laporanEmail" name="email" placeholder="Email Anda" required 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
      </div>
      
      <div>
        <label for="laporanJenis" class="block text-sm font-medium text-gray-700 mb-1">Jenis Pesan</label>
        <select id="laporanJenis" name="jenis-pesan" required 
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
          <option value="">Pilih Jenis Pesan</option>
          <option value="keluhan">Keluhan</option>
          <option value="kritik">Kritik</option>
          <option value="saran">Saran</option>
          <option value="pujian">Pujian</option>
          <option value="lainnya">Lainnya</option>
        </select>
      </div>
      
      <div>
        <label for="laporanPesan" class="block text-sm font-medium text-gray-700 mb-1">Pesan Anda</label>
        <textarea id="laporanPesan" name="pesan" rows="4" placeholder="Tulis pesan, keluhan, atau saran Anda di sini..." required 
                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"></textarea>
      </div>
      
      <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white p-3 rounded-lg font-semibold transition">
        <i class="fas fa-paper-plane mr-2"></i>Kirim Pesan
      </button>
      
      <p id="laporanStatus" class="text-center text-sm mt-2"></p>
    </form>
  </div>
</section>

<!-- Footer -->
<footer class="bg-gray-900 text-white py-8 text-center">
  <div class="max-w-6xl mx-auto px-4">
    <p class="text-lg mb-2">&copy; 2024 Juice Shop - Segarkan Harimu dengan Jus Alami</p>
    <p class="text-gray-400">Dibuat dengan <span class="text-red-500">❤️</span> untuk kesehatan Anda</p>
  </div>
</footer>

<script>
  let cart = JSON.parse(localStorage.getItem('cart')) || [];

  function addToCart(name, price) {
    let found = cart.find(c => c.name === name);
    if (found) {
      found.qty++;
    } else {
      cart.push({ name, price, qty: 1 });
    }
    updateCartCount();
    saveCartToLocalStorage();
    
    // Show notification
    showNotification(`"${name}" ditambahkan ke keranjang!`);
  }

  function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
    notification.innerHTML = `
      <i class="fas fa-check-circle mr-2"></i>${message}
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
      notification.remove();
    }, 3000);
  }

  function increaseQty(index) {
    cart[index].qty++;
    renderCart();
    saveCartToLocalStorage();
  }

  function decreaseQty(index) {
    if (cart[index].qty > 1) {
      cart[index].qty--;
    } else {
      cart.splice(index, 1);
    }
    renderCart();
    saveCartToLocalStorage();
  }

  function removeItem(index) {
    cart.splice(index, 1);
    renderCart();
    saveCartToLocalStorage();
  }

  function updateCartCount() {
    const count = cart.reduce((a, b) => a + b.qty, 0);
    document.getElementById('cart-count').textContent = count;
  }

  function renderCart() {
    let list = document.getElementById('cart-items');
    list.innerHTML = '';
    let total = 0;
    
    if (cart.length === 0) {
      list.innerHTML = '<p class="text-gray-500 text-center py-4">Keranjang kosong</p>';
    } else {
      cart.forEach((item, index) => {
        total += item.price * item.qty;
        let li = document.createElement('div');
        li.className = "flex justify-between items-center border-b py-2";
        li.innerHTML = `
          <div class="flex-1">
            <span class="font-medium">${item.name}</span>
            <p class="text-sm text-gray-600">Rp ${item.price.toLocaleString()}</p>
          </div>
          <div class="flex items-center gap-2">
            <button onclick="decreaseQty(${index})" class="w-6 h-6 bg-gray-300 rounded flex items-center justify-center hover:bg-gray-400">-</button>
            <span class="font-medium w-8 text-center">${item.qty}</span>
            <button onclick="increaseQty(${index})" class="w-6 h-6 bg-gray-300 rounded flex items-center justify-center hover:bg-gray-400">+</button>
            <button onclick="removeItem(${index})" class="ml-2 text-red-500 hover:text-red-700">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        `;
        list.appendChild(li);
      });
    }
    
    document.getElementById("cart-total").innerHTML = `
      <div class="border-t pt-2">
        <strong>Total: Rp ${total.toLocaleString()}</strong>
      </div>
    `;
    updateCartCount();
  }

  function saveCartToLocalStorage() {
    localStorage.setItem('cart', JSON.stringify(cart));
  }

  function openCart() {
    renderCart();
    document.getElementById('cart-modal').classList.remove('hidden');
  }

  function closeCart() {
    document.getElementById('cart-modal').classList.add('hidden');
  }

  function checkout() {
    if (cart.length === 0) {
      alert("Keranjang masih kosong!");
      return;
    }
    
    // Simpan data keranjang ke form
    document.getElementById('cart-items-data').value = JSON.stringify(cart);
    
    // Hitung total harga
    const total = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    document.getElementById('total-harga').value = total;
    
    // Tampilkan modal checkout
    document.getElementById('checkout-modal').style.display = 'flex';
    closeCart();
  }

  function closeCheckout() {
    document.getElementById('checkout-modal').style.display = 'none';
  }

  // 🔍 Search Produk
  function searchProduct() {
    const input = document.getElementById("searchInput").value.toLowerCase();
    const products = document.querySelectorAll("#product-list > div");
    products.forEach(product => {
      const name = product.getAttribute("data-name").toLowerCase();
      if (name.includes(input)) {
        product.style.display = "block";
      } else {
        product.style.display = "none";
      }
    });
  }

  // Close modal when clicking outside
  window.onclick = function(event) {
    const checkoutModal = document.getElementById('checkout-modal');
    if (event.target === checkoutModal) {
      closeCheckout();
    }
  };

  // Load cart from localStorage on page load
  document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
  });
</script>
</body>
</html>