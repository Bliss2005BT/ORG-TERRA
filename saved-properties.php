<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Saved Properties';

$savedProperties = getSavedProperties(getCurrentUserId());
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="detail-container">
    <section class="detail-card">
        <div class="section-heading">
            <h1>Saved Properties</h1>
            <p class="page-subtext">Review the listings you've added to your wishlist.</p>
        </div>

        <div class="properties-grid">
            <?php if (empty($savedProperties)): ?>
                <p class="empty-copy">You haven't saved any properties yet.</p>
            <?php else: ?>
                <?php foreach ($savedProperties as $listing): ?>
                    <?php $contactSellerUrl = buildContactSellerUrl('contact.php', $listing); ?>
                    <article class="listing-card saved-listing-card">
                        <?php if ($listing['image'] !== ''): ?>
                            <img src="<?php echo esc($listing['image']); ?>" alt="<?php echo esc($listing['title']); ?>">
                        <?php else: ?>
                            <div class="empty-thumb">No image uploaded</div>
                        <?php endif; ?>

                        <div class="listing-content">
                            <div class="listing-card-top"><h2><?php echo esc($listing['title']); ?></h2><span class="listing-badge"><?php echo esc($listing['badge_label']); ?></span></div>
                            <div class="listing-badges"><span>Verified</span><span>Saved</span></div>
                            <p class="listing-price"><?php echo esc(formatListingPrice((float) $listing['price'])); ?></p>
                            <p class="listing-location"><?php echo esc(formatListingLocation($listing['location'])); ?></p>
                            <div class="listing-meta">
                                <span class="listing-area"><?php echo esc(formatListingArea((float) $listing['area'])); ?></span>
                                <span class="listing-type"><?php echo esc($listing['property_type']); ?></span>
                            </div>
                            <?php if (trim((string) $listing['description']) !== ''): ?>
                                <p class="listing-text"><?php echo esc(textExcerpt(trim((string) $listing['description']), 58)); ?></p>
                            <?php endif; ?>
                            <div class="listing-actions">
                                <a class="listing-view-btn" href="pages/view-listing.php?id=<?php echo (int) $listing['id']; ?>">View Property</a>
                                <a class="listing-view-btn contact-seller-btn" href="<?php echo esc($contactSellerUrl); ?>">Contact Seller</a>
                                <button
                                    type="button"
                                    class="btn-outline btn-save-property btn-wishlist-icon is-saved"
                                    data-save-property
                                    data-listing-id="<?php echo (int) $listing['id']; ?>"
                                    data-action="unsave"
                                    aria-label="Remove from Saved"
                                    title="Remove from Saved"
                                >
                                    <i class="fa-solid fa-heart" aria-hidden="true"></i>
                                </button>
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
