<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Recently Viewed';

$recentlyViewed = getRecentlyViewedProperties(getCurrentUserId());
$recentlyViewedCount = count($recentlyViewed);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<style>
.recent-page {
  --recent-ink: #0f172a;
  --recent-muted: #64748b;
  --recent-line: rgba(15, 23, 42, 0.1);
  --recent-soft: #f8fafc;
  --recent-accent: #0f766e;
  --recent-accent-dark: #115e59;
  --recent-accent-soft: #ccfbf1;
  --recent-shadow: 0 24px 70px rgba(15, 23, 42, 0.1);
  display: grid;
  gap: 24px;
  width: min(100%, 1180px);
  margin: 0 auto;
  padding: 10px 0 36px;
}

.recent-hero {
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 24px;
  align-items: end;
  padding: clamp(24px, 4vw, 42px);
  border: 1px solid rgba(255, 255, 255, 0.42);
  border-radius: 30px;
  background:
    radial-gradient(circle at 8% 5%, rgba(45, 212, 191, 0.26), transparent 28%),
    linear-gradient(135deg, #0f172a 0%, #134e4a 58%, #0f766e 100%);
  color: #fff;
  box-shadow: var(--recent-shadow);
}

.recent-hero::after {
  content: "";
  position: absolute;
  inset: auto -60px -130px auto;
  width: 320px;
  height: 320px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.12);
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
  border: 1px solid rgba(255, 255, 255, 0.22);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.12);
  color: #ccfbf1;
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
  color: rgba(255, 255, 255, 0.78);
  font-size: 1rem;
  line-height: 1.7;
}

.recent-stat-card {
  position: relative;
  z-index: 1;
  min-width: 180px;
  padding: 20px;
  border: 1px solid rgba(255, 255, 255, 0.24);
  border-radius: 24px;
  background: rgba(255, 255, 255, 0.14);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22);
  backdrop-filter: blur(14px);
}

.recent-stat-card span {
  display: block;
  color: rgba(255, 255, 255, 0.72);
  font-size: 0.84rem;
  font-weight: 700;
}

.recent-stat-card strong {
  display: block;
  margin-top: 8px;
  color: #fff;
  font-family: 'Montserrat', sans-serif;
  font-size: 2.6rem;
  line-height: 1;
}

.recent-panel {
  padding: clamp(18px, 3vw, 28px);
  border: 1px solid var(--recent-line);
  border-radius: 28px;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.07);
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
  color: var(--recent-ink);
  font-family: 'Montserrat', sans-serif;
  font-size: clamp(1.35rem, 3vw, 2rem);
  letter-spacing: -0.035em;
}

.recent-toolbar p {
  margin: 6px 0 0;
  color: var(--recent-muted);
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
  border: 1px solid var(--recent-line);
  border-radius: 24px;
  background: #fff;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.07);
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}

.recent-card:hover {
  transform: translateY(-4px);
  border-color: rgba(15, 118, 110, 0.32);
  box-shadow: 0 26px 55px rgba(15, 23, 42, 0.12);
}

.recent-media {
  position: relative;
  min-height: 228px;
  background: linear-gradient(135deg, #e2e8f0, #f8fafc);
}

.recent-media img,
.recent-empty-thumb {
  width: 100%;
  height: 228px;
  object-fit: cover;
  display: grid;
  place-items: center;
  color: var(--recent-muted);
  font-weight: 800;
}

.recent-media::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 42%, rgba(15, 23, 42, 0.62));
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
  background: rgba(255, 255, 255, 0.95);
  color: var(--recent-ink);
  font-weight: 900;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.18);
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
  background: rgba(15, 23, 42, 0.76);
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
  color: var(--recent-ink);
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
  color: var(--recent-muted);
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
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 999px;
  background: var(--recent-soft);
  color: #334155;
  font-size: 0.84rem;
  font-weight: 800;
}

.recent-description {
  margin: 0;
  color: #475569;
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
  border: 1px solid var(--recent-accent);
  background: var(--recent-accent);
  color: #fff;
  box-shadow: 0 12px 24px rgba(15, 118, 110, 0.2);
}

.recent-primary:hover {
  transform: translateY(-1px);
  background: var(--recent-accent-dark);
  border-color: var(--recent-accent-dark);
}

.recent-secondary {
  border: 1px solid var(--recent-line);
  background: #fff;
  color: var(--recent-ink);
}

.recent-secondary:hover {
  transform: translateY(-1px);
  border-color: rgba(15, 118, 110, 0.28);
  background: #f0fdfa;
}

.recent-empty {
  display: grid;
  place-items: center;
  min-height: 360px;
  padding: 42px 22px;
  border: 1px dashed rgba(15, 118, 110, 0.28);
  border-radius: 24px;
  background:
    radial-gradient(circle at 50% 0%, rgba(20, 184, 166, 0.12), transparent 34%),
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
  background: var(--recent-accent-soft);
  color: var(--recent-accent-dark);
  font-size: 1.7rem;
}

.recent-empty h2 {
  margin: 0;
  color: var(--recent-ink);
  font-family: 'Montserrat', sans-serif;
  font-size: 1.55rem;
}

.recent-empty p {
  max-width: 480px;
  margin: 10px auto 20px;
  color: var(--recent-muted);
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
</style>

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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
