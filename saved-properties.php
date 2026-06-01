<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Saved Properties';

$savedProperties = getSavedProperties(getCurrentUserId());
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
    <style>
        :root {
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

        .header-wrapper {
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: center;
            padding: 16px 0 0;
        }

        .floating-navbar {
            width: min(90%, var(--content-width));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 12px 24px;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid var(--border);
            border-radius: var(--radius-pill);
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

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .btn-start {
            border-radius: var(--radius-pill);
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

        .saved-page {
            width: min(92%, var(--content-width));
            margin: 0 auto;
            padding: 36px 0 48px;
            display: grid;
            gap: 22px;
        }

        .saved-hero {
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

        .saved-hero::after {
            content: "";
            position: absolute;
            inset: auto -60px -130px auto;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: rgba(13, 13, 13, 0.03);
            pointer-events: none;
        }

        .saved-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
            min-height: 32px;
            margin: 0 0 14px;
            padding: 0 12px;
            border: 1px solid var(--border);
            border-radius: var(--radius-pill);
            background: rgba(255, 255, 255, 0.88);
            color: var(--black);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .saved-hero h1 {
            max-width: 720px;
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            font-size: clamp(2rem, 5vw, 4.1rem);
            line-height: 0.98;
            letter-spacing: -0.055em;
        }

        .saved-hero p {
            max-width: 620px;
            margin: 16px 0 0;
            color: var(--muted);
            font-size: 1rem;
            line-height: 1.7;
        }

        .saved-stat-card {
            position: relative;
            z-index: 1;
            min-width: 180px;
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 24px;
            background: var(--white);
            box-shadow: 0 12px 30px rgba(13, 13, 13, 0.06);
        }

        .saved-stat-card span {
            display: block;
            color: var(--muted);
            font-size: 0.84rem;
            font-weight: 700;
        }

        .saved-stat-card strong {
            display: block;
            margin-top: 8px;
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: 2.6rem;
            line-height: 1;
        }

        .saved-panel {
            padding: clamp(18px, 3vw, 28px);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            background: rgba(255, 255, 255, 0.94);
            box-shadow: var(--shadow-soft);
        }

        .saved-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 18px;
            margin-bottom: 20px;
        }

        .saved-toolbar h2 {
            margin: 0;
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: clamp(1.35rem, 3vw, 2rem);
            letter-spacing: -0.035em;
        }

        .saved-toolbar p {
            margin: 6px 0 0;
            color: var(--muted);
            line-height: 1.55;
        }

        .saved-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 18px;
        }

        .saved-card {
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

        .saved-card:hover {
            transform: translateY(-4px);
            border-color: rgba(13, 13, 13, 0.18);
            box-shadow: 0 26px 55px rgba(13, 13, 13, 0.12);
        }

        .saved-media {
            position: relative;
            min-height: 228px;
            background: linear-gradient(135deg, #ececea, #f7f7f5);
        }

        .saved-media img,
        .saved-empty-thumb {
            width: 100%;
            height: 228px;
            object-fit: cover;
            display: grid;
            place-items: center;
            color: var(--muted);
            font-weight: 800;
        }

        .saved-media::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, transparent 42%, rgba(13, 13, 13, 0.55));
            pointer-events: none;
        }

        .saved-badge {
            position: absolute;
            top: 14px;
            right: 14px;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            min-height: 34px;
            padding: 0 11px;
            border-radius: var(--radius-pill);
            background: rgba(13, 13, 13, 0.82);
            color: #fff;
            font-size: 0.78rem;
            font-weight: 800;
            backdrop-filter: blur(10px);
        }

        .saved-price {
            position: absolute;
            left: 16px;
            bottom: 16px;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            min-height: 40px;
            padding: 0 14px;
            border-radius: var(--radius-pill);
            background: rgba(255, 255, 255, 0.96);
            color: var(--black);
            font-weight: 900;
            box-shadow: 0 12px 24px rgba(13, 13, 13, 0.14);
        }

        .saved-content {
            display: grid;
            gap: 14px;
            padding: 20px;
        }

        .saved-card-title {
            margin: 0;
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: 1.18rem;
            line-height: 1.25;
            letter-spacing: -0.02em;
        }

        .saved-location {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 0;
            color: var(--muted);
            font-weight: 700;
            line-height: 1.45;
        }

        .saved-facts {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .saved-facts span {
            display: inline-flex;
            align-items: center;
            min-height: 32px;
            padding: 0 11px;
            border: 1px solid var(--border);
            border-radius: var(--radius-pill);
            background: var(--surface);
            color: var(--black);
            font-size: 0.84rem;
            font-weight: 800;
        }

        .saved-description {
            margin: 0;
            color: var(--muted);
            line-height: 1.65;
        }

        .saved-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 4px;
        }

        .saved-view-btn,
        .saved-contact-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 16px;
            border-radius: var(--radius-pill);
            text-decoration: none;
            font-weight: 800;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
        }

        .saved-view-btn {
            border: 1px solid var(--border);
            background: #fff;
            color: var(--black);
        }

        .saved-view-btn:hover {
            transform: translateY(-1px);
            border-color: rgba(13, 13, 13, 0.16);
            background: var(--surface);
        }

        .saved-contact-btn {
            border: 1px solid var(--black);
            background: var(--black);
            color: #fff;
            box-shadow: 0 12px 24px rgba(13, 13, 13, 0.16);
        }

        .saved-contact-btn:hover {
            transform: translateY(-1px);
            background: #1a1a1a;
            border-color: #1a1a1a;
        }

        .saved-card .btn-save-property.btn-wishlist-icon {
            width: 44px;
            min-width: 44px;
            height: 44px;
            min-height: 44px;
            padding: 0;
            border: 1px solid var(--border);
            background: var(--surface);
            color: #b42318;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            line-height: 1;
            box-shadow: none;
        }

        .saved-card .btn-save-property.btn-wishlist-icon:hover,
        .saved-card .btn-save-property.btn-wishlist-icon.is-saved {
            border-color: rgba(180, 35, 24, 0.22);
            background: #fff1f2;
            color: #b42318;
        }

        .saved-empty {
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

        .saved-empty-icon {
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

        .saved-empty h2 {
            margin: 0;
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: 1.55rem;
        }

        .saved-empty p {
            max-width: 480px;
            margin: 10px auto 20px;
            color: var(--muted);
            line-height: 1.65;
        }

        .saved-toolbar .btn-outline,
        .saved-empty .btn-outline {
            white-space: nowrap;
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

            .saved-page {
                width: min(94%, var(--content-width));
                padding-top: 28px;
                padding-bottom: 40px;
            }

            .saved-hero,
            .saved-toolbar {
                grid-template-columns: 1fr;
            }

            .saved-hero {
                align-items: start;
                border-radius: 24px;
            }

            .saved-stat-card {
                width: 100%;
            }

            .saved-toolbar {
                display: grid;
                align-items: stretch;
            }

            .saved-toolbar .btn-outline,
            .saved-empty .btn-outline {
                width: 100%;
            }

            .saved-grid {
                grid-template-columns: 1fr;
            }

            .saved-card {
                border-radius: 20px;
            }

            .saved-media,
            .saved-media img,
            .saved-empty-thumb {
                min-height: 0;
                height: 190px;
            }

            .saved-content {
                padding: 16px;
                gap: 12px;
            }

            .saved-actions {
                align-items: stretch;
            }

            .saved-view-btn,
            .saved-contact-btn {
                flex: 1 1 150px;
            }
        }
    </style>
</head>
<body>
    <header class="header-wrapper">
        <nav class="floating-navbar" aria-label="Primary">
            <div class="nav-logo">
                <img src="assets/logo_black.png" alt="Terra Invest Co.">
                <span class="logo-text">Terra Invest Co.</span>
            </div>

            <div class="nav-actions">
                <button type="button" class="btn-start" onclick="history.back();">Back</button>
            </div>
        </nav>
    </header>

    <main class="saved-page">
        <section class="saved-hero" aria-labelledby="saved-properties-title">
            <div>
                <p class="saved-kicker">Saved / Terra Invest Co.</p>
                <h1 id="saved-properties-title">Saved Properties</h1>
                <p>Review the listings you marked for later and jump back in whenever you are ready to compare, contact, or continue viewing.</p>
            </div>

            <div class="saved-stat-card" aria-label="Saved property count">
                <span>Properties saved</span>
                <strong><?php echo (int) count($savedProperties); ?></strong>
            </div>
        </section>

        <section class="saved-panel" aria-label="Saved listings">
            <div class="saved-toolbar">
                <div>
                    <h2>Your shortlist</h2>
                    <p>Keep track of the plots you are most interested in and move them forward when the timing feels right.</p>
                </div>

                <a href="./search.php" class="btn-outline">Continue Searching</a>
            </div>

            <?php if (empty($savedProperties)): ?>
                <div class="saved-empty">
                    <div>
                        <span class="saved-empty-icon"><i class="fa-regular fa-heart" aria-hidden="true"></i></span>
                        <h2>No saved properties yet</h2>
                        <p>Save properties from search results or listing pages and they will appear here for quick access later.</p>
                        <a href="./search.php" class="btn-outline">Browse Properties</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="saved-grid">
                    <?php foreach ($savedProperties as $listing): ?>
                        <?php $contactSellerUrl = buildContactSellerUrl('contact.php', $listing); ?>
                        <article class="saved-card" aria-label="Saved listing: <?php echo esc($listing['title']); ?>">
                            <div class="saved-media">
                                <?php if ($listing['image'] !== ''): ?>
                                    <img src="<?php echo esc($listing['image']); ?>" alt="<?php echo esc($listing['title']); ?>">
                                <?php else: ?>
                                    <div class="saved-empty-thumb">No image available</div>
                                <?php endif; ?>

                                <span class="saved-badge">Saved</span>
                                <span class="saved-price"><?php echo esc(formatListingPrice((float) $listing['price'])); ?></span>
                            </div>

                            <div class="saved-content">
                                <div>
                                    <h2 class="saved-card-title"><?php echo esc($listing['title']); ?></h2>
                                    <p class="saved-location">
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        <span><?php echo esc(formatListingLocation($listing['location'])); ?></span>
                                    </p>
                                </div>

                                <div class="saved-facts" aria-label="Listing details">
                                    <span><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i>&nbsp;<?php echo esc(formatListingArea((float) $listing['area'])); ?></span>
                                    <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i>&nbsp;<?php echo esc($listing['property_type']); ?></span>
                                    <span><i class="fa-solid fa-circle-check" aria-hidden="true"></i>&nbsp;<?php echo esc((string) $listing['badge_label']); ?></span>
                                </div>

                                <?php if (trim((string) $listing['description']) !== ''): ?>
                                    <p class="saved-description"><?php echo esc(textExcerpt(trim((string) $listing['description']), 120)); ?></p>
                                <?php endif; ?>

                                <div class="saved-actions">
                                    <a class="saved-view-btn" href="pages/view-listing.php?id=<?php echo (int) $listing['id']; ?>">View Property</a>
                                    <a class="saved-contact-btn" href="<?php echo esc($contactSellerUrl); ?>">Contact Seller</a>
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
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="js/user-property-pages.js"></script>
</body>
</html>
