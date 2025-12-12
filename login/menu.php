<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Juice Bar - Menu Jus Buah Eksklusif</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Base Styles */
        :root {
            --primary: #2E8B57;
            --primary-dark: #1f6e45;
            --secondary: #F8A13F;
            --secondary-dark: #e08a2a;
            --accent: #FF6B6B;
            --accent-dark: #e55a5a;
            --light: #F7F9FB;
            --dark: #2D3436;
            --text: #2D3436;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 15px 35px rgba(0, 0, 0, 0.15);
            --gradient: linear-gradient(135deg, #2E8B57 0%, #7BC67B 100%);
            --gradient-secondary: linear-gradient(135deg, #F8A13F 0%, #FFC107 100%);
            --gradient-accent: linear-gradient(135deg, #FF6B6B 0%, #FF8A8A 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: var(--light);
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        /* Header Styles */
        header {
            background: var(--gradient);
            color: white;
            padding: 25px 0;
            text-align: center;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        
        .header-content {
            position: relative;
            z-index: 2;
        }
        
        .logo {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            letter-spacing: 2px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .logo span {
            color: var(--secondary);
        }
        
        .tagline {
            font-style: italic;
            margin-bottom: 20px;
            font-size: 1.3rem;
            opacity: 0.9;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Decorative Elements */
        .fruit-decoration {
            position: absolute;
            font-size: 12rem;
            opacity: 0.1;
            z-index: 1;
            transition: all 0.5s ease;
        }
        
        .fruit-1 {
            top: -40px;
            left: 10%;
            transform: rotate(-20deg);
        }
        
        .fruit-2 {
            bottom: -60px;
            right: 15%;
            transform: rotate(15deg);
        }
        
        .fruit-decoration:hover {
            opacity: 0.15;
            transform: scale(1.1) rotate(5deg);
        }
        
        /* Navigation */
        nav {
            background-color: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        nav ul {
            display: flex;
            justify-content: center;
            list-style: none;
            flex-wrap: wrap;
        }
        
        nav ul li {
            margin: 0 12px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 30px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            transition: all 0.4s ease;
            z-index: -1;
        }
        
        nav ul li a:hover::before {
            left: 0;
        }
        
        nav ul li a i {
            margin-right: 8px;
            transition: all 0.3s ease;
        }
        
        nav ul li a:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
        }
        
        nav ul li a:hover i {
            transform: rotate(15deg);
        }
        
        /* Container */
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        /* Section Headings */
        .section-title {
            text-align: center;
            margin: 60px 0 50px;
            color: var(--primary);
            font-size: 2.8rem;
            position: relative;
            font-weight: 800;
        }
        
        .section-title::after {
            content: "";
            display: block;
            width: 100px;
            height: 5px;
            background: var(--gradient);
            margin: 20px auto;
            border-radius: 3px;
        }
        
        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 50px;
            font-size: 1.1rem;
            color: #666;
        }
        
        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 35px;
            margin-bottom: 80px;
        }
        
        /* Menu Card */
        .menu-card {
            background-color: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.4s ease;
            position: relative;
        }
        
        .menu-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: var(--shadow-hover);
        }
        
        .menu-image {
            height: 250px;
            background-size: cover;
            background-position: center;
            position: relative;
            transition: all 0.5s ease;
        }
        
        .menu-card:hover .menu-image {
            transform: scale(1.05);
        }
        
        .menu-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--accent);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            z-index: 2;
        }
        
        .badge-premium {
            background: var(--gradient-secondary);
        }
        
        .badge-new {
            background: var(--gradient-accent);
        }
        
        .badge-bestseller {
            background: var(--gradient);
        }
        
        .menu-content {
            padding: 30px;
            position: relative;
        }
        
        .menu-title {
            font-size: 1.7rem;
            margin-bottom: 15px;
            color: var(--primary);
            font-weight: 700;
            position: relative;
            display: inline-block;
        }
        
        .menu-title::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--secondary);
            transition: all 0.4s ease;
            border-radius: 2px;
        }
        
        .menu-card:hover .menu-title::after {
            width: 100%;
        }
        
        .menu-description {
            color: #666;
            margin-bottom: 25px;
            font-size: 1rem;
            line-height: 1.7;
        }
        
        .menu-ingredients {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .ingredient-tag {
            background: rgba(46, 139, 87, 0.1);
            color: var(--primary);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .menu-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .menu-price {
            font-weight: 800;
            color: var(--accent);
            font-size: 1.6rem;
            display: flex;
            flex-direction: column;
        }
        
        .price-label {
            font-size: 0.8rem;
            color: #888;
            font-weight: 500;
        }
        
        .menu-button {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .menu-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.6s ease;
        }
        
        .menu-button:hover::before {
            left: 100%;
        }
        
        .menu-button i {
            margin-left: 8px;
            transition: all 0.3s ease;
        }
        
        .menu-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.3);
        }
        
        .menu-button:hover i {
            transform: translateX(5px);
        }
        
        /* Nutrition Info */
        .nutrition-info {
            position: absolute;
            bottom: 15px;
            left: 30px;
            display: flex;
            gap: 15px;
            opacity: 0.7;
        }
        
        .nutrition-item {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: #666;
        }
        
        .nutrition-item i {
            margin-right: 5px;
            color: var(--primary);
        }
        
        /* Promo Banner */
        .promo-banner {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            color: white;
            text-align: center;
            padding: 60px 40px;
            border-radius: 20px;
            margin: 80px 0;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .promo-content {
            position: relative;
            z-index: 2;
        }
        
        .promo-title {
            font-size: 2.8rem;
            margin-bottom: 25px;
            font-weight: 800;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .promo-text {
            font-size: 1.3rem;
            margin-bottom: 35px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }
        
        .btn {
            display: inline-block;
            background-color: white;
            color: var(--accent);
            padding: 16px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            font-size: 1.1rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 107, 107, 0.1);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s ease;
            z-index: -1;
        }
        
        .btn:hover::before {
            transform: scaleX(1);
            transform-origin: left;
        }
        
        .btn:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        /* Testimonials */
        .testimonials {
            background: white;
            padding: 70px 0;
            margin: 80px 0;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        
        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 35px;
            margin-top: 50px;
        }
        
        .testimonial-card {
            background: var(--light);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }
        
        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 15px;
            left: 20px;
            font-size: 4rem;
            color: rgba(46, 139, 87, 0.1);
            font-family: Georgia, serif;
            line-height: 1;
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 25px;
            line-height: 1.8;
            position: relative;
            z-index: 2;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
        }
        
        .author-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 15px;
            font-size: 1.2rem;
        }
        
        .author-name {
            font-weight: 700;
            color: var(--primary);
        }
        
        .author-title {
            font-size: 0.9rem;
            color: #888;
        }
        
        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 70px 0 30px;
            text-align: center;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 50px;
            max-width: 1200px;
            margin: 0 auto 50px;
            padding: 0 20px;
        }
        
        .footer-section h3 {
            margin-bottom: 25px;
            font-size: 1.5rem;
            color: var(--secondary);
            position: relative;
            display: inline-block;
        }
        
        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--secondary);
        }
        
        .footer-section p {
            margin-bottom: 12px;
            opacity: 0.8;
        }
        
        .social-icons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
        }
        
        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }
        
        .social-icons a:hover {
            background: var(--primary);
            transform: translateY(-5px) rotate(5deg);
        }
        
        .footer-bottom {
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Floating Action Button */
        .floating-cart {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 5px 20px rgba(46, 139, 87, 0.3);
            cursor: pointer;
            z-index: 99;
            transition: all 0.3s ease;
        }
        
        .floating-cart:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.4);
        }
        
        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--accent);
            color: white;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
        }
        
        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--gradient-secondary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(248, 161, 63, 0.3);
            cursor: pointer;
            z-index: 98;
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s ease;
            transform: translateY(20px);
        }
        
        .back-to-top.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .back-to-top:hover {
            background: var(--secondary-dark);
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(248, 161, 63, 0.4);
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
                gap: 30px;
            }
        }
        
        @media (max-width: 768px) {
            .logo {
                font-size: 2.5rem;
            }
            
            .tagline {
                font-size: 1.1rem;
                padding: 0 15px;
            }
            
            nav ul li {
                margin: 5px;
            }
            
            .section-title {
                font-size: 2.2rem;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .promo-title {
                font-size: 2rem;
            }
            
            .promo-text {
                font-size: 1.1rem;
            }
            
            .testimonial-grid {
                grid-template-columns: 1fr;
            }
            
            .fruit-decoration {
                font-size: 8rem;
            }
            
            .back-to-top {
                bottom: 90px;
                right: 20px;
                width: 45px;
                height: 45px;
            }
        }
        
        @media (max-width: 480px) {
            .logo {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
            
            .menu-content {
                padding: 20px;
            }
            
            .menu-title {
                font-size: 1.5rem;
            }
            
            .menu-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .menu-button {
                width: 100%;
                justify-content: center;
            }
            
            .nutrition-info {
                position: static;
                margin-top: 15px;
            }
            
            .back-to-top {
                bottom: 80px;
                right: 15px;
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
        }
        
        /* Animation */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
            100% { transform: translateY(0px); }
        }
        
        .floating {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 3s ease-in-out infinite;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <header>
        <div class="fruit-decoration fruit-1">🍉</div>
        <div class="fruit-decoration fruit-2">🍍</div>
        <div class="fruit-decoration" style="top: 30%; left: 5%; font-size: 8rem;">🥭</div>
        <div class="fruit-decoration" style="bottom: 20%; right: 5%; font-size: 9rem;">🍓</div>
        
        <div class="header-content">
            <div class="logo">Fresh<span>Fruit</span> Bar</div>
            <div class="tagline">Experience the Premium Taste of Nature's Finest - 100% Fresh, No Added Sugar</div>
        </div>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-mortar-pestle"></i> Beranda</a></li>
            <li><a href="#classic"><i class="fas fa-lemon"></i> Jus Klasik</a></li>
            <li><a href="#signature"><i class="fas fa-crown"></i> Signature</a></li>
            <li><a href="#testimonials"><i class="fas fa-star"></i> Testimoni</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <section id="classic">
            <h2 class="section-title">Jus Klasik Premium</h2>
            <p class="section-subtitle">Rasa klasik yang selalu dirindukan, dibuat dengan buah pilihan kualitas terbaik dan teknik penyajian premium</p>
            
            <div class="menu-grid">
                <div class="menu-card floating">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('jus stroberi.png')">
                        <div class="menu-badge badge-bestseller">BESTSELLER</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Jus Stroberi </h3>
                        <p class="menu-description">Dibuat dari Stroberi Bijin-hime pilihan yang dipetik di puncak kematangan. Disajikan dengan es batu dari air murni dan tambahan madu organik.</p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Buah Stoberi Bijin-Hime</span>
                            <span class="ingredient-tag">Madu Organik</span>
                            <span class="ingredient-tag">Es Kristal</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 18.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 120 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 5 min</div>
                        </div>
                    </div>
                </div>
                
                <div class="menu-card">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('jus\ jeruk.png')">
                        <div class="menu-badge badge-new">NEW</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Jus Jeruk </h3>
                        <p class="menu-description">buah dari tanaman genus Citrus yang dicirikan oleh kulit luar yang tebal, kulit dalam yang berair, dan daging buah yang terbagi menjadi segmen-segmen berisi cairan manis hingga asam segar</p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Buah Jeruk</span>
                            <span class="ingredient-tag">Gula</span>
                            <span class="ingredient-tag">Es Kristal</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 15.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 90 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 7 min</div>
                        </div>
                    </div>
                </div>
                
                <div class="menu-card">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('jus mangga.png')">
                        <div class="menu-badge badge-premium">PREMIUM</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Jus Mangga</h3>
                        <p class="menu-description">Minuman yang terbuat dari buah mangga yang sudah matang, diekstrak dan diolah menjadi minuman yang segar dan lezat. Jus mangga memiliki rasa manis alami dan kaya akan vitamin serta nutrisi yang baik untuk kesehatan. </p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Buah Mangga</span>
                            <span class="ingredient-tag">Madu</span>
                            <span class="ingredient-tag">Es Kristal</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 20.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 110 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 6 min</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <section id="signature">
            <h2 class="section-title">Jus Signature</h2>
            <p class="section-subtitle">Kreasi unik dan eksklusif dengan kombinasi buah-buahan premium yang dirancang oleh juice master kami</p>
            
            <div class="menu-grid">
                <div class="menu-card">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=870&q=80')">
                        <div class="menu-badge badge-bestseller">FAVORITE</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Tropical Paradise</h3>
                        <p class="menu-description">Kombinasi nanas, mangga, pisang cavendish, dan kelapa muda asli Bali. Dipadukan dengan yogurt alami dan es krim vanilla.</p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Nanas</span>
                            <span class="ingredient-tag">Mangga</span>
                            <span class="ingredient-tag">Pisang Cavendish</span>
                            <span class="ingredient-tag">Kelapa Muda</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 45.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 180 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 8 min</div>
                        </div>
                    </div>
                </div>
                
                <div class="menu-card floating">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('https://images.unsplash.com/photo-1553530666-ba11a7da3888?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=870&q=80')">
                        <div class="menu-badge badge-new">NEW</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Sunrise Blast</h3>
                        <p class="menu-description">Perpaduan jeruk, wortel organik, jahe, dan kunyit. Memberikan energi alami untuk memulai hari dengan semangat maksimal.</p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Jeruk</span>
                            <span class="ingredient-tag">Wortel Organik</span>
                            <span class="ingredient-tag">Jahe</span>
                            <span class="ingredient-tag">Kunyit</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 42.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 130 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 7 min</div>
                        </div>
                    </div>
                </div>
                
                <div class="menu-card">
                    <div class="menu-image" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('https://images.unsplash.com/photo-1610969523965-34b6c2d4ed0f?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=870&q=80')">
                        <div class="menu-badge badge-premium">PREMIUM</div>
                    </div>
                    <div class="menu-content">
                        <h3 class="menu-title">Berry Delight</h3>
                        <p class="menu-description">Campuran stroberi, blueberry, raspberry, blackberry dengan yogurt Yunani dan madu. Kaya antioksidan dan rasanya lezat.</p>
                        
                        <div class="menu-ingredients">
                            <span class="ingredient-tag">Stroberi</span>
                            <span class="ingredient-tag">Blueberry</span>
                            <span class="ingredient-tag">Raspberry</span>
                            <span class="ingredient-tag">Yogurt Yunani</span>
                        </div>
                        
                        <div class="menu-meta">
                            <div class="menu-price">
                                <span class="price-label">Harga</span>
                                Rp 48.000
                            </div>
                            <button class="menu-button">Pesan <i class="fas fa-arrow-right"></i></button>
                        </div>
                        
                        <div class="nutrition-info">
                            <div class="nutrition-item"><i class="fas fa-fire"></i> 150 cal</div>
                            <div class="nutrition-item"><i class="fas fa-clock"></i> 6 min</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <div class="promo-banner">
            <div class="promo-content">
                <h2 class="promo-title">PROMO SPESIAL AKHIR TAHUN!</h2>
                <p class="promo-text">Dapatkan diskon 25% untuk pembelian 2 jus atau lebih. Dan gratis delivery untuk pembelian di atas Rp 100.000</p>
                <a href="#" class="btn">Pesan Sekarang <i class="fas fa-gift"></i></a>
            </div>
        </div>
        
        <section id="testimonials">
            <h2 class="section-title">Testimonial</h2>
            <p class="section-subtitle">Apa kata pelanggan tentang pengalaman menikmati jus premium kami</p>
            
            <div class="testimonial-grid">
                <div class="testimonial-card">
                    <p class="testimonial-text">"Jus di sini benar-benar fresh dan natural. Rasanya jauh berbeda dengan jus kemasan atau yang dijual di tempat lain. Highly recommended!"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">R</div>
                        <div class="author-info">
                            <div class="author-name">Rina Susanti</div>
                            <div class="author-title">Customer Setia</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <p class="testimonial-text">"Saya sudah mencoba banyak juice bar, tapi yang ini benar-benar spesial. Bahannya premium dan rasanya terasa sekali kualitasnya."</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">A</div>
                        <div class="author-info">
                            <div class="author-name">Andi Wijaya</div>
                            <div class="author-title">Food Vlogger</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <p class="testimonial-text">"Tempatnya cozy, pelayannya ramah, dan yang paling penting jusnya benar-benar terasa fresh dan natural. Jadi langganan sejak buka!"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">D</div>
                        <div class="author-info">
                            <div class="author-name">Dewi Lestari</div>
                            <div class="author-title">Karyawan Kantoran</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>Alamat</h3>
                <p>Jl. Kebon Jeruk Raya No. 99</p>
                <p>Jakarta Barat</p>
                <p>Indonesia</p>
            </div>
            
            <div class="footer-section">
                <h3>Jam Operasional</h3>
                <p>Senin - Jumat: 08:00 - 22:00</p>
                <p>Sabtu - Minggu: 09:00 - 23:00</p>
            </div>
            
            <div class="footer-section">
                <h3>Kontak</h3>
                <p>Telepon: (+62) 82127673780</p>
                <p>Email: ditzzya10@gmail.com</p>
                <div class="social-icons">
                    <a href="https://www.instagram.com/ditzz_cyprizine?igsh=cXp1aDBrb2Vna2Zi"><i class="fab fa-instagram"></i></a>
                    <a href="https://wa.me/6282127673780"><i class="fab fa-whatsapp"></i></a>
                    <a href="https://www.facebook.com/share/1FAL27SUcB/"><i class="fab fa-facebook"></i></a>
                    <a href="https://www.tiktok.com/@xyrooo_vir?_t=ZS-8yobpX7Pu1R&_r=1"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 Menu Juice shop - All Rights Reserved</p>
        </div>
    </footer>

    <div class="floating-cart">
        <i class="fas fa-shopping-cart"></i>
        <div class="cart-count"></div>
    </div>

    <!-- Tombol Kembali ke Atas -->
    <div class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <script>
        // Enhanced animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.menu-card');
            
            cards.forEach((card, index) => {
                // Add delay for staggered animation
                card.style.transitionDelay = `${index * 0.1}s`;
            });
            
            // Add floating animation to random cards
            const floatingCards = document.querySelectorAll('.floating');
            floatingCards.forEach(card => {
                card.style.animationDelay = `${Math.random() * 2}s`;
            });
            
            // Add to cart functionality
            const cartButtons = document.querySelectorAll('.menu-button');
            const cartCount = document.querySelector('.cart-count');
            let count = 0;
            
            cartButtons.forEach(button => {
                button.addEventListener('click', function() {
                    count++;
                    cartCount.textContent = count;
                    
                    // Animation effect
                    cartCount.classList.add('pulse');
                    setTimeout(() => {
                        cartCount.classList.remove('pulse');
                    }, 1000);
                    
                    // Show confirmation
                    const juiceName = this.closest('.menu-content').querySelector('.menu-title').textContent;
                    showNotification(`Ditambahkan ke keranjang: ${juiceName}`);
                });
            });
            
            // Back to top functionality
            const backToTopButton = document.getElementById('backToTop');
            
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTopButton.classList.add('show');
                } else {
                    backToTopButton.classList.remove('show');
                }
            });
            
            backToTopButton.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
            
            // Notification function
            function showNotification(message) {
                const notification = document.createElement('div');
                notification.textContent = message;
                notification.style.position = 'fixed';
                notification.style.bottom = '100px';
                notification.style.right = '30px';
                notification.style.backgroundColor = 'var(--primary)';
                notification.style.color = 'white';
                notification.style.padding = '15px 25px';
                notification.style.borderRadius = '30px';
                notification.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
                notification.style.zIndex = '1000';
                notification.style.opacity = '0';
                notification.style.transform = 'translateY(20px)';
                notification.style.transition = 'all 0.3s ease';
                
                document.body.appendChild(notification);
                
                // Animate in
                setTimeout(() => {
                    notification.style.opacity = '1';
                    notification.style.transform = 'translateY(0)';
                }, 10);
                
                // Animate out after 3 seconds
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateY(20px)';
                    setTimeout(() => {
                        document.body.removeChild(notification);
                    }, 300);
                }, 3000);
            }
        });
    </script>
</body>
</html>