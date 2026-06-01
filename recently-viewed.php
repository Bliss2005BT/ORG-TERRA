<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Recently Viewed';

$recentlyViewed = getRecentlyViewedProperties(getCurrentUserId());
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<style>
:root{
  --surface:#ffffff;
  --muted:#64748b;
  --text:#0f172a;
  --accent:#0f766e;
  --card-radius:16px;
}
.properties-grid{display:grid;gap:20px;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));}
.listing-card{background:var(--surface);border-radius:var(--card-radius);overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,0.06);display:flex;flex-direction:column;border:1px solid rgba(15,23,42,0.04);transition:transform .18s ease,box-shadow .18s ease}
.listing-card:hover{transform:translateY(-6px);box-shadow:0 22px 40px rgba(15,23,42,0.08)}
.listing-media{position:relative;flex:0 0 auto}
.listing-media img{width:100%;height:200px;object-fit:cover;display:block;background:#f8fafc}
.price-badge{position:absolute;left:12px;bottom:12px;background:rgba(15,119,110,0.95);color:#fff;padding:8px 12px;border-radius:12px;font-weight:800;font-size:0.95rem}
.listing-content{padding:18px 18px 20px;display:flex;flex-direction:column;gap:10px}
.listing-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
.listing-title{font-size:1.05rem;margin:0;color:var(--text);font-weight:800}
.tag-recent{background:var(--accent);color:#fff;padding:6px 10px;border-radius:999px;font-weight:700;font-size:0.78rem}
.listing-meta{display:flex;gap:12px;flex-wrap:wrap;color:var(--muted);font-size:0.92rem}
.listing-location{color:var(--muted);font-size:0.95rem;margin:0}
.listing-text{color:#334155;margin:0;line-height:1.5}
.listing-actions{display:flex;gap:10px;margin-top:6px}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border-radius:10px;font-weight:700;text-decoration:none;border:1px solid transparent}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-outline{background:#fff;color:var(--text);border-color:rgba(15,23,42,0.08)}
.empty-thumb{height:200px;display:grid;place-items:center;background:#f1f5f9;color:var(--muted);font-weight:700}
.empty-copy{color:var(--muted);padding:28px;text-align:center}
@media (max-width:720px){.listing-media img,.empty-thumb{height:160px}.properties-grid{grid-template-columns:1fr}}
</style>

<main class="detail-container">
    <section class="detail-card">
        <div class="section-heading">
            <h1>Recently Viewed Properties</h1>
            <p class="page-subtext">Return quickly to properties you've recently explored.</p>
        </div>

        <div class="properties-grid">
            <?php if (empty($recentlyViewed)): ?>
                <p class="empty-copy">You haven't viewed any properties yet.</p>
            <?php else: ?>
                <?php foreach ($recentlyViewed as $listing): ?>
                    <?php $contactSellerUrl = buildContactSellerUrl('contact.php', $listing); ?>
                    <article class="listing-card recently-viewed-card" aria-label="Recently viewed listing">
                        <div class="listing-media">
                            <?php if ($listing['image'] !== ''): ?>
                                <img src="<?php echo esc($listing['image']); ?>" alt="<?php echo esc($listing['title']); ?>">
                            <?php else: ?>
                                <div class="empty-thumb">No image available</div>
                            <?php endif; ?>
                            <div class="price-badge"><?php echo esc(formatListingPrice((float) $listing['price'])); ?></div>
                        </div>

                        <div class="listing-content">
                            <div class="listing-head">
                                <h3 class="listing-title"><?php echo esc($listing['title']); ?></h3>
                                <div class="tag-recent">Recently viewed</div>
                            </div>
                            <div class="listing-meta">
                                <span class="listing-location"><?php echo esc(formatListingLocation($listing['location'])); ?></span>
                                <span><?php echo esc(formatListingArea((float) $listing['area'])); ?></span>
                                <span><?php echo esc($listing['property_type']); ?></span>
                                <span style="margin-left:auto;color:var(--muted);font-size:0.9rem">Last viewed <?php echo esc(date('d M Y', strtotime($listing['viewed_at']))); ?></span>
                            </div>

                            <?php if (trim((string) $listing['description']) !== ''): ?>
                                <p class="listing-text"><?php echo esc(textExcerpt(trim((string) $listing['description']), 120)); ?></p>
                            <?php endif; ?>

                            <div class="listing-actions">
                                <a class="btn btn-primary" href="pages/view-listing.php?id=<?php echo (int) $listing['id']; ?>">Continue Viewing</a>
                                <a class="btn btn-outline" href="<?php echo esc($contactSellerUrl); ?>">Contact Seller</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="contact-button-row contact-button-row-bottom">
            <a href="./search.php" class="btn-outline">Continue Searching</a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
