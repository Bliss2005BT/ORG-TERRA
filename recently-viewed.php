<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Recently Viewed';

$recentlyViewed = getRecentlyViewedProperties(getCurrentUserId());
$recentlyViewedCount = count($recentlyViewed);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo csrfMetaTag(); ?>
    <title><?php echo isset($pageTitle) ? esc($pageTitle) . ' | ' . APP_NAME : APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="./assets/web icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@300;400;500;600&family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./css/search.css">
    <link rel="stylesheet" href="./assets/css/app.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/js/all.min.js" defer></script>
</head>
<body class="app-body">

<style>
.recent-page {
  --white: #ffffff;
  --surface: #f7f7f5;
  --black: #0d0d0d;
  --border: #e4e4e0;
  --muted: #5d5d59;
  --shadow-soft: 0 24px 60px rgba(13, 13, 13, 0.08);
  --radius-xl: 32px;
  --radius-lg: 20px;
  --radius-md: 16px;
  --radius-pill: 999px;
  --content-width: 1200px;
  display: grid;
  gap: 22px;
  width: min(92%, var(--content-width));
  margin: 0 auto;
  padding: 36px 0 48px;
}

body {
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(13, 13, 13, 0.035), transparent 30%),
    radial-gradient(circle at bottom right, rgba(13, 13, 13, 0.03), transparent 28%),
    var(--surface);
}

body.menu-open {
  overflow: hidden;
}

.recent-hero {
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 24px;
  align-items: end;
  padding: clamp(24px, 4vw, 42px);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background:
    radial-gradient(circle at 8% 10%, rgba(13, 13, 13, 0.035), transparent 24%),
    linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(247, 247, 245, 0.96));
  color: var(--black);
  box-shadow: var(--shadow-soft);
}

.recent-hero::after {
  content: "";
  position: absolute;
  inset: auto -60px -130px auto;
  width: 320px;
  height: 320px;
  border-radius: 50%;
  background: rgba(13, 13, 13, 0.03);
  pointer-events: none;
}

.recent-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  width: fit-content;
  min-height: 32px;
  margin: 0 0 14px;
  padding: 0 12px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.85);
  color: var(--black);
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.recent-hero h1 {
  max-width: 720px;
  margin: 0;
  font-family: 'Montserrat', sans-serif;
  font-size: clamp(2rem, 5vw, 4.1rem);
  line-height: 0.98;
  letter-spacing: -0.055em;
}

.recent-hero p {
  max-width: 620px;
  margin: 16px 0 0;
  color: var(--muted);
  font-size: 1rem;
  line-height: 1.7;
}

.recent-stat-card {
  position: relative;
  z-index: 1;
  min-width: 180px;
  padding: 20px;
  border: 1px solid var(--border);
  border-radius: 24px;
  background: var(--white);
  box-shadow: 0 12px 30px rgba(13, 13, 13, 0.06);
  backdrop-filter: blur(14px);
}

.recent-stat-card span {
  display: block;
  color: var(--muted);
  font-size: 0.84rem;
  font-weight: 700;
}

.recent-stat-card strong {
  display: block;
  margin-top: 8px;
  color: var(--black);
  font-family: 'Montserrat', sans-serif;
  font-size: 2.6rem;
  line-height: 1;
}

.recent-panel {
  padding: clamp(18px, 3vw, 28px);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: rgba(255, 255, 255, 0.92);
  box-shadow: var(--shadow-soft);
}

.recent-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: end;
  gap: 18px;
  margin-bottom: 20px;
}

.recent-toolbar h2 {
  margin: 0;
  color: var(--black);
  font-family: 'Montserrat', sans-serif;
  font-size: clamp(1.35rem, 3vw, 2rem);
  letter-spacing: -0.035em;
}

.recent-toolbar p {
  margin: 6px 0 0;
  color: var(--muted);
  line-height: 1.55;
}

.recent-toolbar .btn-outline,
.recent-empty .btn-dark {
  white-space: nowrap;
}

.recent-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 18px;
}

.recent-card {
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-rows: auto 1fr;
  border: 1px solid var(--border);
  border-radius: 24px;
  background: #fff;
  box-shadow: 0 16px 36px rgba(13, 13, 13, 0.07);
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}

.recent-card:hover {
  transform: translateY(-4px);
  border-color: rgba(13, 13, 13, 0.18);
  box-shadow: 0 26px 55px rgba(13, 13, 13, 0.12);
}

.recent-media {
  position: relative;
  min-height: 228px;
  background: linear-gradient(135deg, #ececea, #f7f7f5);
}

.recent-media img,
.recent-empty-thumb {
  width: 100%;
  height: 228px;
  object-fit: cover;
  display: grid;
  place-items: center;
  color: var(--muted);
  font-weight: 800;
}

.recent-media::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 42%, rgba(13, 13, 13, 0.55));
  pointer-events: none;
}

.recent-price {
  position: absolute;
  left: 16px;
  bottom: 16px;
  z-index: 1;
  display: inline-flex;
  align-items: center;
  min-height: 40px;
  padding: 0 14px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.96);
  color: var(--black);
  font-weight: 900;
  box-shadow: 0 12px 24px rgba(13, 13, 13, 0.14);
}

.recent-time {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 1;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  min-height: 34px;
  padding: 0 11px;
  border-radius: 999px;
  background: rgba(13, 13, 13, 0.82);
  color: #fff;
  font-size: 0.78rem;
  font-weight: 800;
  backdrop-filter: blur(10px);
}

.recent-content {
  display: grid;
  gap: 14px;
  padding: 20px;
}

.recent-card-title {
  margin: 0;
  color: var(--black);
  font-family: 'Montserrat', sans-serif;
  font-size: 1.18rem;
  line-height: 1.25;
  letter-spacing: -0.02em;
}

.recent-location {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin: 0;
  color: var(--muted);
  font-weight: 700;
  line-height: 1.45;
}

.recent-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.recent-facts span {
  display: inline-flex;
  align-items: center;
  min-height: 32px;
  padding: 0 11px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--black);
  font-size: 0.84rem;
  font-weight: 800;
}

.recent-description {
  margin: 0;
  color: var(--muted);
  line-height: 1.65;
}

.recent-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding-top: 4px;
}

.recent-primary,
.recent-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 44px;
  padding: 0 16px;
  border-radius: 999px;
  text-decoration: none;
  font-weight: 800;
  transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
}

.recent-primary {
  border: 1px solid var(--black);
  background: var(--black);
  color: #fff;
  box-shadow: 0 12px 24px rgba(13, 13, 13, 0.16);
}

.recent-primary:hover {
  transform: translateY(-1px);
  background: #1a1a1a;
  border-color: #1a1a1a;
}

.recent-secondary {
  border: 1px solid var(--border);
  background: #fff;
  color: var(--black);
}

.recent-secondary:hover {
  transform: translateY(-1px);
  border-color: rgba(13, 13, 13, 0.16);
  background: var(--surface);
}

.recent-empty {
  display: grid;
  place-items: center;
  min-height: 360px;
  padding: 42px 22px;
  border: 1px dashed rgba(13, 13, 13, 0.18);
  border-radius: 24px;
  background:
    radial-gradient(circle at 50% 0%, rgba(13, 13, 13, 0.04), transparent 34%),
    #fff;
  text-align: center;
}

.recent-empty-icon {
  display: grid;
  place-items: center;
  width: 72px;
  height: 72px;
  margin: 0 auto 18px;
  border-radius: 22px;
  background: var(--surface);
  color: var(--black);
  font-size: 1.7rem;
}

.recent-empty h2 {
  margin: 0;
  color: var(--black);
  font-family: 'Montserrat', sans-serif;
  font-size: 1.55rem;
}

.recent-empty p {
  max-width: 480px;
  margin: 10px auto 20px;
  color: var(--muted);
  line-height: 1.65;
}

@media (max-width: 760px) {
  .recent-page {
    padding-top: 0;
  }

  .recent-hero,
  .recent-toolbar {
    grid-template-columns: 1fr;
  }

  .recent-hero {
    align-items: start;
    border-radius: 24px;
  }

  .recent-stat-card {
    width: 100%;
  }

  .recent-toolbar {
    display: grid;
    align-items: stretch;
  }

  .recent-toolbar .btn-outline,
  .recent-actions a {
    width: 100%;
  }

  .recent-grid {
    grid-template-columns: 1fr;
  }
}

/* Header */
.header-wrapper {
  position: sticky;
  top: 0;
  z-index: 1000;
  display: flex;
  justify-content: center;
  padding: 16px 0 0;
}

.floating-navbar {
  width: min(90%, var(--content-width, 1200px));
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  padding: 12px 24px;
  background: rgba(255, 255, 255, 0.96);
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-radius: 999px;
  box-shadow: 0 12px 40px rgba(13, 13, 13, 0.06);
  backdrop-filter: blur(18px);
}

.nav-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}

.nav-logo img {
  width: auto;
  height: 32px;
}

.logo-text {
  color: var(--black);
  font-family: 'Montserrat', sans-serif;
  font-size: 1.08rem;
  font-weight: 600;
  letter-spacing: -0.02em;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 26px;
}

.nav-item {
  position: relative;
  color: var(--muted);
  text-decoration: none;
  font-size: 0.98rem;
  font-weight: 500;
  transition: color 0.25s ease;
}

.nav-item:hover,
.nav-item:focus-visible,
.nav-item[aria-current="page"] {
  color: var(--black);
  outline: none;
}

.nav-item[aria-current="page"]::after {
  content: "";
  position: absolute;
  left: 0;
  bottom: -8px;
  width: 100%;
  height: 2px;
  background: var(--black);
}

.nav-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
}

.btn-start {
  border-radius: 999px;
  padding: 10px 20px;
  color: var(--white);
  background: var(--black);
  box-shadow: 0 10px 24px rgba(13, 13, 13, 0.12);
  border: none;
  text-decoration: none;
  font-size: 0.95rem;
  font-weight: 500;
  transition: transform 0.25s ease, background 0.25s ease, color 0.25s ease, box-shadow 0.25s ease;
  cursor: pointer;
}

.btn-start:hover,
.btn-start:focus-visible {
  transform: translateY(-2px);
  box-shadow: 0 14px 28px rgba(13, 13, 13, 0.16);
  outline: none;
}

.hamburger,
.close-btn {
  display: none;
}

.hamburger {
  flex-direction: column;
  gap: 4px;
  background: transparent;
  border: 0;
  padding: 6px;
}

.hamburger span {
  display: block;
  width: 24px;
  height: 2px;
  background: var(--black);
  border-radius: 999px;
  transition: transform 0.25s ease, opacity 0.25s ease;
}

.hamburger.active span:nth-child(1) {
  transform: translateY(6px) rotate(45deg);
}

.hamburger.active span:nth-child(2) {
  opacity: 0;
}

.hamburger.active span:nth-child(3) {
  transform: translateY(-6px) rotate(-45deg);
}

.close-btn {
  position: absolute;
  top: 20px;
  right: 20px;
  width: 40px;
  height: 40px;
  border: 1px solid rgba(15, 23, 42, 0.1);
  border-radius: 50%;
  align-items: center;
  justify-content: center;
  background: #fff;
  color: var(--black);
  cursor: pointer;
}

.close-btn span {
  font-size: 1.7rem;
  line-height: 1;
}

@media (max-width: 760px) {
  .header-wrapper {
    padding-top: 0;
  }

  .floating-navbar {
    width: 100%;
    border-radius: 0;
    padding: 12px 16px;
  }

  .nav-links {
    display: none;
  }

  .nav-links.mobile-open {
    position: fixed;
    inset: 0 0 0 auto;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: center;
    width: min(320px, 84vw);
    height: 100vh;
    padding: 92px 24px 24px;
    background: rgba(255, 255, 255, 0.98);
    border-left: 1px solid rgba(15, 23, 42, 0.1);
    box-shadow: -18px 0 48px rgba(13, 13, 13, 0.08);
    z-index: 1001;
  }

  .nav-links.mobile-open .close-btn {
    display: inline-flex;
  }

  .nav-links.mobile-open .nav-item {
    width: 100%;
    padding: 10px 0;
    text-align: center;
  }

  .nav-links.mobile-open .nav-item[aria-current="page"]::after {
    left: 50%;
    width: 56px;
    transform: translateX(-50%);
  }

  .hamburger {
    display: inline-flex;
  }

  .btn-start {
    display: none;
  }
}
</style>

<header class="header-wrapper">
    <nav class="floating-navbar" aria-label="Primary">
        <div class="nav-logo">
            <img src="assets/logo_black.png" alt="Terra Invest Co.">
            <span class="logo-text">Terra Invest Co.</span>
        </div>

        <div class="nav-links" id="nav-links">
            <button class="close-btn" type="button" onclick="toggleMenu()" aria-label="Close navigation menu">
                <span>&times;</span>
            </button>
            <a href="index.php#about" class="nav-item">About</a>
            <a href="index.php#features" class="nav-item">Features</a>
            <a href="services.php" class="nav-item">Services</a>
            <a href="contact.php" class="nav-item">Contact US</a>
        </div>

        <div class="nav-actions">
            <button type="button" class="btn-start" onclick="history.back();">Back</button>
            <button class="hamburger" type="button" onclick="toggleMenu()" aria-expanded="false" aria-controls="nav-links" aria-label="Open navigation menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>
</header>

<main class="recent-page">
    <section class="recent-hero" aria-labelledby="recently-viewed-title">
        <div>
            <p class="recent-eyebrow"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Your browsing history</p>
            <h1 id="recently-viewed-title">Recently Viewed Properties</h1>
            <p>Pick up where you left off with a polished, organized view of the land opportunities you explored most recently.</p>
        </div>
        <div class="recent-stat-card" aria-label="Recently viewed property count">
            <span>Properties viewed</span>
            <strong><?php echo (int) $recentlyViewedCount; ?></strong>
        </div>
    </section>

    <section class="recent-panel" aria-label="Recently viewed listings">
        <div class="recent-toolbar">
            <div>
                <h2>Continue your shortlist</h2>
                <p>Compare location, area, type, and seller access without starting your search again.</p>
            </div>
            <a href="./search.php" class="btn-outline">Continue Searching</a>
        </div>

        <?php if (empty($recentlyViewed)): ?>
            <div class="recent-empty">
                <div>
                    <span class="recent-empty-icon"><i class="fa-regular fa-map" aria-hidden="true"></i></span>
                    <h2>No recently viewed properties yet</h2>
                    <p>Start exploring available plots and your recently viewed properties will appear here for quick follow-up.</p>
                    <a href="./search.php" class="btn-dark">Browse Properties</a>
                </div>
            </div>
        <?php else: ?>
            <div class="recent-grid">
                <?php foreach ($recentlyViewed as $listing): ?>
                    <?php
                    $contactSellerUrl = buildContactSellerUrl('contact.php', $listing);
                    $viewedDate = date('d M Y', strtotime($listing['viewed_at']));
                    ?>
                    <article class="recent-card" aria-label="Recently viewed listing: <?php echo esc($listing['title']); ?>">
                        <div class="recent-media">
                            <?php if ($listing['image'] !== ''): ?>
                                <img src="<?php echo esc($listing['image']); ?>" alt="<?php echo esc($listing['title']); ?>">
                            <?php else: ?>
                                <div class="recent-empty-thumb">No image available</div>
                            <?php endif; ?>
                            <span class="recent-price"><?php echo esc(formatListingPrice((float) $listing['price'])); ?></span>
                            <span class="recent-time"><i class="fa-regular fa-eye" aria-hidden="true"></i> <?php echo esc($viewedDate); ?></span>
                        </div>

                        <div class="recent-content">
                            <div>
                                <h3 class="recent-card-title"><?php echo esc($listing['title']); ?></h3>
                                <p class="recent-location"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?php echo esc(formatListingLocation($listing['location'])); ?></p>
                            </div>

                            <div class="recent-facts" aria-label="Listing details">
                                <span><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i>&nbsp;<?php echo esc(formatListingArea((float) $listing['area'])); ?></span>
                                <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i>&nbsp;<?php echo esc($listing['property_type']); ?></span>
                                <span><i class="fa-solid fa-circle-check" aria-hidden="true"></i>&nbsp;Recently viewed</span>
                            </div>

                            <?php if (trim((string) $listing['description']) !== ''): ?>
                                <p class="recent-description"><?php echo esc(textExcerpt(trim((string) $listing['description']), 118)); ?></p>
                            <?php endif; ?>

                            <div class="recent-actions">
                                <a class="recent-primary" href="pages/view-listing.php?id=<?php echo (int) $listing['id']; ?>">Continue Viewing <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                <a class="recent-secondary" href="<?php echo esc($contactSellerUrl); ?>">Contact Seller</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
    function toggleMenu() {
        const navLinks = document.getElementById("nav-links");
        const hamburger = document.querySelector(".hamburger");

        if (!navLinks || !hamburger) {
            return;
        }

        const isOpen = navLinks.classList.contains("mobile-open");
        navLinks.classList.toggle("mobile-open", !isOpen);
        hamburger.classList.toggle("active", !isOpen);
        hamburger.setAttribute("aria-expanded", String(!isOpen));
        document.body.classList.toggle("menu-open", !isOpen);
    }

    document.addEventListener("DOMContentLoaded", () => {
        const navLinks = document.getElementById("nav-links");
        const hamburger = document.querySelector(".hamburger");

        document.querySelectorAll(".nav-item").forEach((link) => {
            link.addEventListener("click", () => {
                if (navLinks.classList.contains("mobile-open")) {
                    toggleMenu();
                }
            });
        });

        document.addEventListener("click", (event) => {
            if (
                navLinks.classList.contains("mobile-open")
                && !navLinks.contains(event.target)
                && !hamburger.contains(event.target)
            ) {
                toggleMenu();
            }
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && navLinks.classList.contains("mobile-open")) {
                toggleMenu();
            }
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
