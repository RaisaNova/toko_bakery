<?php
session_start();
include('database/db.php');

$query = mysqli_query(
    $conn,
    "SELECT p.*, c.name AS category_name
     FROM product p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 3"
);

$isLoggedIn = !empty($_SESSION['user_id']);
$dashboardUrl = (($_SESSION['user_role'] ?? 'customer') === 'admin')
    ? 'dashboard/admin_reports.php'
    : 'dashboard/dashboard_user.php';
?>

<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bake Borneo | Freshly Baked With Love</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
      rel="stylesheet"
    />

    <!-- Font Awesome -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    />

    <link rel="stylesheet" href="css/index.css" />
  </head>
  <body>
    <!-- NAVBAR -->
    <header class="navbar">
      <div class="nav-container">
        <a href="#" class="logo"> Bake <span>Borneo.</span> </a>

        <nav class="nav-menu" id="navMenu">
          <a href="#home" class="active">Home</a>
          <a href="#products">Our Menu</a>
          <a href="#story">Our Story</a>
          <a href="#contact">Contact</a>
        </nav>

        <?php if ($isLoggedIn): ?>
          <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="nav-button">
            Dashboard <i class="fa-solid fa-arrow-right"></i>
          </a>
        <?php else: ?>
          <a href="login.php" class="nav-button">
            Sign In <i class="fa-solid fa-arrow-right"></i>
          </a>
        <?php endif; ?>

        <button
          class="menu-toggle"
          id="menuToggle"
          aria-label="Open navigation"
        >
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </header>

    <main>
      <!-- HERO SECTION -->
      <section class="hero" id="home">
        <div class="hero-container">
          <div class="hero-content">
            <span class="eyebrow">
              <span class="eyebrow-line"></span>
              FRESHLY BAKED IN BORNEO
            </span>

            <h1>
              A Taste of
              <span>Warmth,</span>
              Baked with Love.
            </h1>

            <p class="hero-description">
              Discover the joy of freshly baked bread and delicious pastries.
              Every bite is made with love, quality ingredients, and a little
              sweetness from Borneo.
            </p>

            <div class="hero-actions">
              <a href="#products" class="btn-primary">
                Explore Our Menu
                <i class="fa-solid fa-arrow-right"></i>
              </a>

              <a href="#story" class="btn-text"> Discover Our Story </a>
            </div>

            <div class="hero-note">
              <i class="fa-solid fa-star"></i>
              <span>Freshly baked, every single day.</span>
            </div>
          </div>

          <div class="hero-visual">
            <div class="hero-image">
              <img src="image/image1.avif" alt="Fresh artisan bread" />
            </div>

            <div class="floating-card">
              <div class="floating-icon">
                <i class="fa-solid fa-wheat-awn"></i>
              </div>

              <div>
                <strong>Made with Love</strong>
                <span>Quality in every bite</span>
              </div>
            </div>

            <div class="hero-decoration">B</div>
          </div>
        </div>

        <div class="hero-bottom">
          <span>ARTISAN BAKERY</span>
          <span>EST. BORNEO</span>
          <span>MADE FRESH DAILY</span>
        </div>
      </section>

      <!-- BRAND HIGHLIGHTS -->
      <section class="highlights">
        <div class="highlight-item">
          <i class="fa-solid fa-bread-slice"></i>
          <div>
            <h3>Freshly Baked</h3>
            <p>Prepared fresh every day.</p>
          </div>
        </div>

        <div class="highlight-item">
          <i class="fa-solid fa-wheat-awn"></i>
          <div>
            <h3>Quality Ingredients</h3>
            <p>Only the finest ingredients.</p>
          </div>
        </div>

        <div class="highlight-item">
          <i class="fa-solid fa-heart"></i>
          <div>
            <h3>Made with Love</h3>
            <p>Crafted with care and passion.</p>
          </div>
        </div>
      </section>

      <!-- BEST SELLERS -->
      <section class="products" id="products">
        <div class="section-heading">
          <div>
            <span class="section-label">OUR FAVORITES</span>
            <h2>A Little Taste of Happiness.</h2>
            <p>Discover our freshly baked favorites, made just for you.</p>
          </div>

          <a href="#" class="view-all">
            View All Products
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>

     

    <div class="product-grid">
      <?php while ($row = mysqli_fetch_assoc($query)) : ?>
        <?php
        $waText = 'Halo Bake Borneo, saya ingin memesan produk "' . $row['name'] . '" (Rp' . number_format($row['price'], 0, ',', '.') . ').';
        $waUrl = 'https://wa.me/6281234567890?text=' . rawurlencode($waText);
        ?>

        <article class="product-card">

            <div class="product-image">
                <img
                    src="<?= htmlspecialchars($row['image']) ?>"
                    alt="<?= htmlspecialchars($row['name']) ?>"
                >

                <span class="product-tag">BEST SELLER</span>
            </div>

            <div class="product-info">
                <div>
                    <span class="product-category"><?= htmlspecialchars(strtoupper($row['category_name'] ?? 'PASTRY')) ?></span>

                    <h3>
                        <?= htmlspecialchars($row['name']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($row['description']) ?>
                    </p>
                </div>
            </div>

            <div class="product-footer">
                <span class="product-price">
                    Rp<?= number_format($row['price'], 0, ',', '.') ?>
                </span>

                <a
                    href="<?= htmlspecialchars($waUrl) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-wa-order"
                >
                    <i class="fa-brands fa-whatsapp"></i>
                    Pesan Produk
                </a>
            </div>

        </article>
        
<?php endwhile; ?> 
    </div>


      </section>

      <!-- OUR STORY -->
      <section class="story" id="story">
        <div class="story-container">
          <div class="story-visual">
            <img src="image/image5.avif" alt="Artisan bakery preparation" />

            <div class="story-badge">
              <span>BAKED</span>
              <strong>WITH LOVE</strong>
              <i class="fa-solid fa-heart"></i>
            </div>
          </div>

          <div class="story-content">
            <span class="section-label">OUR STORY</span>

            <h2>More Than Bread, It's a Little Piece of Home.</h2>

            <p>
              At Bake Borneo, we believe that good food brings people together.
              Inspired by the warmth and richness of Borneo, we create freshly
              baked treats that bring comfort and happiness to every table.
            </p>

            <p>
              From the first knead to the final bake, every product is prepared
              with care, passion, and a commitment to quality.
            </p>

            <a href="#contact" class="btn-primary">
              Get to Know Us
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </section>

      <!-- CONTACT SECTION -->
      <section class="contact" id="contact">
        <div class="contact-container">
          <div class="contact-info">
            <span class="section-label">GET IN TOUCH</span>

            <h2>Let's Make Your Day a Little Sweeter.</h2>

            <p class="contact-description">
              Have a question or want to place an order? We'd love to hear from
              you!
            </p>

            <div class="contact-details">
              <div class="contact-item">
                <div class="contact-icon">
                  <i class="fa-solid fa-phone"></i>
                </div>
                <div>
                  <h4>Phone Number</h4>
                  <p>+62 812 3456 7890</p>
                </div>
              </div>

              <div class="contact-item">
                <div class="contact-icon">
                  <i class="fa-solid fa-envelope"></i>
                </div>
                <div>
                  <h4>Email Address</h4>
                  <p>hello@bakeborneo.com</p>
                </div>
              </div>

              <div class="contact-item">
                <div class="contact-icon">
                  <i class="fa-solid fa-location-dot"></i>
                </div>
                <div>
                  <h4>Our Location</h4>
                  <p>East Kalimantan, Indonesia</p>
                </div>
              </div>
            </div>

            <a href="https://wa.me/6281234567890" class="btn-primary">
              <i class="fa-brands fa-whatsapp"></i>
              Chat With Us
            </a>
          </div>

          <div class="contact-visual">
            <div class="bakery-image">
              <img src="image/image6.avif" alt="Cozy bakery interior" />

              <div class="image-caption">
                <span>COME VISIT US</span>
                <h3>A Warm Place for Sweet Moments.</h3>
              </div>
            </div>

            <div class="opening-hours">
              <div class="hours-heading">
                <i class="fa-regular fa-clock"></i>
                <h3>Opening Hours</h3>
              </div>

              <div class="hours-row">
                <span>Monday - Friday</span>
                <span>08:00 - 20:00</span>
              </div>

              <div class="hours-row">
                <span>Saturday</span>
                <span>08:00 - 21:00</span>
              </div>

              <div class="hours-row">
                <span>Sunday</span>
                <span>09:00 - 18:00</span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
      <div class="footer-container">
        <div class="footer-brand">
          <a href="#" class="footer-logo"> Bake <span>Borneo.</span> </a>

          <p>
            Freshly baked with love, served with happiness. Making every moment
            a little sweeter.
          </p>

          <div class="social-links">
            <a href="#"><i class="fa-brands fa-instagram"></i></a>
            <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
            <a href="#"><i class="fa-brands fa-tiktok"></i></a>
          </div>
        </div>

        <div class="footer-links">
          <h3>Explore</h3>
          <a href="#home">Home</a>
          <a href="#products">Our Menu</a>
          <a href="#story">Our Story</a>
          <a href="#contact">Contact</a>
        </div>

        <div class="footer-links">
          <h3>Our Menu</h3>
          <a href="#products">Bread</a>
          <a href="#products">Pastries</a>
          <a href="#products">Cakes</a>
          <a href="#products">Cookies</a>
        </div>

        <div class="footer-newsletter">
          <h3>Stay in Touch!</h3>

          <p>Get updates about our latest treats and special offers.</p>

          <form class="newsletter-form">
            <input type="email" placeholder="Your email address" />
            <button type="submit" aria-label="Subscribe">
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </form>
        </div>
      </div>

      <div class="footer-bottom">
        <p>© 2026 Bake Borneo. All rights reserved.</p>
        <p>Made with <i class="fa-solid fa-heart"></i> in Borneo.</p>
      </div>
    </footer>

    <script src="main.js"></script>
  </body>
</html>
