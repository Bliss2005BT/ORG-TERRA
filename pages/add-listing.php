<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin('index.php');
$subscriptionCheckEnabled = isSubscriptionCheckEnabled();
$subscription = requireSubscription();
$pageTitle = 'Upload Listing';
$activeListingCount = $subscriptionCheckEnabled ? countActiveListingsForUser((int) getCurrentUserId()) : 0;
const MAX_LISTING_IMAGE_UPLOADS = 5;
const MAX_LISTING_VIDEO_UPLOADS = 4;

$formData = [
    'title' => '',
    'price' => '',
    'area' => '',
    'city' => '',
    'state' => '',
    'maps_link' => '',
    'property_type' => '',
    'description' => '',
    'amenities' => '',
];
$errors = [];
$uploadedDocumentPaths = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    foreach ($formData as $key => $value) {
        $formData[$key] = normalizeText(requestString($_POST, $key));
    }

    if ($formData['title'] === '') {
        $errors[] = 'Title is required.';
    }

    if ($formData['price'] === '' || !is_numeric($formData['price']) || (float) $formData['price'] <= 0) {
        $errors[] = 'Enter a valid price.';
    }

    if ($formData['area'] === '' || !is_numeric($formData['area']) || (float) $formData['area'] <= 0) {
        $errors[] = 'Enter a valid area.';
    }

    if ($formData['city'] === '' || $formData['state'] === '') {
        $errors[] = 'City and state are required.';
    }

    if (!validateExternalUrl($formData['maps_link'])) {
        $errors[] = 'Enter a valid maps location link.';
    }

    $allowedTypes = ['Residential', 'Commercial', 'Agricultural', 'Industrial', 'Plots'];
    if (!in_array($formData['property_type'], $allowedTypes, true)) {
        $errors[] = 'Please select a valid property type.';
    }

    if ($formData['description'] === '') {
        $errors[] = 'Description is required.';
    }

    $selectedImageCount = 0;
    if (empty($_FILES['images']['name'][0])) {
        $errors[] = 'At least one image is required.';
    } else {
        $selectedImageCount = count(array_filter($_FILES['images']['name'], static fn ($name): bool => trim((string) $name) !== ''));
        if ($selectedImageCount > MAX_LISTING_IMAGE_UPLOADS) {
            $errors[] = 'You can upload up to ' . MAX_LISTING_IMAGE_UPLOADS . ' images per listing.';
        }
    }

    $videoFileNames = $_FILES['videos']['name'] ?? [];
    if (!is_array($videoFileNames)) {
        $videoFileNames = [];
    }

    $selectedVideoCount = count(array_filter($videoFileNames, static fn ($name): bool => trim((string) $name) !== ''));
    $hasUploadedVideo = !empty($_FILES['videos']['name'][0]);
    if (!$hasUploadedVideo) {
        $errors[] = 'Video upload is required.';
    } elseif ($selectedVideoCount > MAX_LISTING_VIDEO_UPLOADS) {
        $errors[] = 'You can upload up to ' . MAX_LISTING_VIDEO_UPLOADS . ' videos per listing.';
    }

    if ($subscriptionCheckEnabled) {
        /*
         * Subscription check temporarily disabled when ENABLE_SUBSCRIPTION_CHECK is false.
         * Re-enable plan limits by setting ENABLE_SUBSCRIPTION_CHECK = true.
         */
        if (($subscription['listing_limit'] ?? 0) > 0 && $activeListingCount >= (int) $subscription['listing_limit']) {
            $errors[] = 'Your current plan allows only ' . $subscription['listing_limit'] . ' active listing(s). Please upgrade or wait for an active listing to expire.';
        }

        if (($subscription['image_limit'] ?? 0) > 0 && $selectedImageCount > (int) $subscription['image_limit']) {
            $errors[] = 'Your ' . $subscription['plan_name'] . ' plan allows a maximum of ' . $subscription['image_limit'] . ' images per listing.';
        }

        if ($hasUploadedVideo && !$subscription['video_allowed']) {
            $errors[] = 'Video upload is not available on the ' . $subscription['plan_name'] . ' plan.';
        }
    }

    // Document uploads are optional; skip any empty slots without failing the listing save.
    $documentFields = [
        'document_7_12' => '7/12 Extract',
        'document_ferfar' => 'Ferfar',
        'document_title_report' => 'Title Report',
    ];
    $imagePaths = [];
    if (!$errors) {
        $imageCount = count($_FILES['images']['name']);
        for ($index = 0; $index < $imageCount; $index++) {
            if (trim((string) $_FILES['images']['name'][$index]) === '') {
                continue;
            }

            $file = [
                'name' => $_FILES['images']['name'][$index],
                'type' => $_FILES['images']['type'][$index],
                'tmp_name' => $_FILES['images']['tmp_name'][$index],
                'error' => $_FILES['images']['error'][$index],
                'size' => $_FILES['images']['size'][$index],
            ];

            $upload = storeUploadedFile(
                $file,
                IMAGE_UPLOAD_DIR,
                ['jpg', 'jpeg', 'png'],
                MAX_IMAGE_SIZE,
                ROOT_IMAGE_UPLOAD_WEB
            );

            if (!$upload['success']) {
                $errors[] = 'Image upload error: ' . $upload['message'];
                break;
            }

            $imagePaths[] = $upload['path'];
        }
    }

    $videoPaths = [];
    if (!$errors && $hasUploadedVideo) {
        $videoCount = count($videoFileNames);
        for ($index = 0; $index < $videoCount; $index++) {
            if (trim((string) $videoFileNames[$index]) === '') {
                continue;
            }

            $file = [
                'name' => $_FILES['videos']['name'][$index],
                'type' => $_FILES['videos']['type'][$index],
                'tmp_name' => $_FILES['videos']['tmp_name'][$index],
                'error' => $_FILES['videos']['error'][$index],
                'size' => $_FILES['videos']['size'][$index],
            ];

            $videoUpload = storeUploadedFile(
                $file,
                VIDEO_UPLOAD_DIR,
                ['mp4'],
                MAX_VIDEO_SIZE,
                ROOT_VIDEO_UPLOAD_WEB
            );

            if (!$videoUpload['success']) {
                $errors[] = 'Video upload error: ' . $videoUpload['message'];
                break;
            }

            $videoPaths[] = $videoUpload['path'];
        }
    }

    if (!$errors) {
        foreach ($documentFields as $fieldName => $label) {
            if (empty($_FILES[$fieldName]['name'])) {
                continue;
            }

            $upload = storeDocumentFile($_FILES[$fieldName]);
            if (!$upload['success']) {
                $errors[] = $upload['message'];
                break;
            }

            $uploadedDocumentPaths[$fieldName] = $upload['path'];
        }
    }

    $cleanupUploadedAssets = static function () use (&$imagePaths, &$videoPaths, &$uploadedDocumentPaths): void {
        foreach ($imagePaths as $imagePath) {
            deleteStoredAsset((string) $imagePath);
        }

        foreach ($videoPaths as $videoPath) {
            deleteStoredAsset((string) $videoPath);
        }

        foreach ($uploadedDocumentPaths as $documentPath) {
            deleteStoredAsset($documentPath);
        }

        $imagePaths = [];
        $videoPaths = [];
        $uploadedDocumentPaths = [];
    };

    if ($errors) {
        $cleanupUploadedAssets();
    }

    if (!$errors) {
        $location = $formData['city'] . ', ' . $formData['state'];
        $userId = getListingOwnerUserIdForCurrentSession();
        $imagesJson = json_encode($imagePaths) ?: '[]';
        $videoValue = json_encode($videoPaths) ?: '[]';
        $listingId = 0;

        try {
            if ($userId <= 0) {
                throw new RuntimeException('No valid logged-in user was available for this listing.');
            }

            $conn = getDBConnection();
            $stmt = $conn->prepare(
                'INSERT INTO listings
                (user_id, title, price, area, location, property_type, description, amenities, images, video, subscription_type, maps_link)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $price = (float) $formData['price'];
            $area = (float) $formData['area'];
            $stmt->bind_param(
                'isddssssssss',
                $userId,
                $formData['title'],
                $price,
                $area,
                $location,
                $formData['property_type'],
                $formData['description'],
                $formData['amenities'],
                $imagesJson,
                $videoValue,
                $subscription['plan_type'],
                $formData['maps_link']
            );
            $stmt->execute();
            $listingId = (int) $stmt->insert_id;
            $stmt->close();
            $stmt = null;
            closeDBConnection($conn);
            $conn = null;

            $documentsToSave = [];
            $documentStatuses = [
                'document_7_12' => 'Available',
                'document_ferfar' => 'Updated',
                'document_title_report' => 'Verified',
            ];
            foreach ($uploadedDocumentPaths as $fieldName => $documentPath) {
                $documentsToSave[$fieldName] = [
                    'path' => $documentPath,
                    'status' => $documentStatuses[$fieldName] ?? 'Available',
                ];
            }
            saveListingDocuments($listingId, $documentsToSave);

            setFlash('success', 'Listing uploaded successfully');
            redirectTo('../pages/view-listing.php?id=' . $listingId);
        } catch (Throwable $exception) {
            $databaseError = '';
            if (isset($conn) && $conn instanceof mysqli && trim($conn->error) !== '') {
                $databaseError = trim($conn->error);
            }

            if ($databaseError === '') {
                $databaseError = $exception->getMessage();
            }

            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                $stmt->close();
                $stmt = null;
            }

            if (isset($conn) && $conn instanceof mysqli) {
                closeDBConnection($conn);
                $conn = null;
            }

            error_log('Listing save failed: ' . $databaseError);
            if ($listingId > 0) {
                try {
                    deleteListingForUser($listingId, (int) $userId);
                } catch (Throwable $deleteException) {
                    error_log('Listing rollback failed: ' . $deleteException->getMessage());
                }
            }

            $cleanupUploadedAssets();
            $errors[] = 'Unable to save your listing right now. Database error: ' . $databaseError;
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<main class="page-shell">
    <section class="page-panel">
        <div class="page-heading">
            <div>
                <h1>Add a Land Listing</h1>
                <?php if ($subscriptionCheckEnabled): ?>
                    <p>Plan selected: <strong><?php echo esc($subscription['plan_name']); ?></strong>. Seller details will be attached automatically from your logged-in account.</p>
                <?php else: ?>
                    <p>Subscription check temporarily disabled. Re-enable by setting <strong>ENABLE_SUBSCRIPTION_CHECK = true</strong>.</p>
                <?php endif; ?>
            </div>
            <?php if ($subscriptionCheckEnabled): ?>
                <span class="badge badge-<?php echo esc($subscription['plan_type']); ?>"><?php echo esc($subscription['plan_name']); ?></span>
            <?php else: ?>
                <span class="badge badge-basic">Free Listing Access</span>
            <?php endif; ?>
        </div>

        <?php if ($subscriptionCheckEnabled): ?>
            <div class="subscription-info-grid">
                <article class="info-card">
                    <h3>Current Subscription</h3>
                    <p>Expiry: <strong><?php echo esc(formatDisplayDate($subscription['expiry_date'])); ?></strong></p>
                    <p>Active listings used: <strong><?php echo esc((string) $activeListingCount); ?></strong><?php echo ($subscription['listing_limit'] ?? 0) > 0 ? ' / <strong>' . esc((string) $subscription['listing_limit']) . '</strong>' : ' / <strong>Unlimited</strong>'; ?></p>
                </article>
                <article class="info-card">
                    <h3>Publishing Limits</h3>
                    <p>Images allowed: <strong>Up to <?php echo esc((string) MAX_LISTING_IMAGE_UPLOADS); ?></strong></p>
                    <p>Video upload: <strong>Required</strong></p>
                    <p>Documents: <strong>Optional</strong></p>
                </article>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="form-alert error"><?php echo esc(implode(' ', $errors)); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="listing-form">
            <?php echo csrfInput(); ?>
            <div class="form-grid">
                <div class="field-group">
                    <label for="title">Land Title</label>
                    <input type="text" id="title" name="title" value="<?php echo esc($formData['title']); ?>" required>
                </div>
                <div class="field-group">
                    <label for="property_type">Property Type</label>
                    <select id="property_type" name="property_type" required>
                        <option value="">Select property type</option>
                        <?php foreach (['Residential', 'Commercial', 'Agricultural', 'Industrial', 'Plots'] as $type): ?>
                            <option value="<?php echo esc($type); ?>" <?php echo $formData['property_type'] === $type ? 'selected' : ''; ?>>
                                <?php echo esc($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field-group">
                    <label for="price">Price (INR)</label>
                    <input type="number" step="0.01" min="1" id="price" name="price" value="<?php echo esc($formData['price']); ?>" required>
                </div>
                <div class="field-group">
                    <label for="area">Area (sq ft)</label>
                    <input type="number" step="0.01" min="1" id="area" name="area" value="<?php echo esc($formData['area']); ?>" required>
                </div>
                <div class="field-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?php echo esc($formData['city']); ?>" required>
                </div>
                <div class="field-group">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" value="<?php echo esc($formData['state']); ?>" required>
                </div>
                <div class="field-group full-width">
                    <label for="maps_link">Maps Location Link</label>
                    <input type="url" id="maps_link" name="maps_link" value="<?php echo esc($formData['maps_link']); ?>" placeholder="https://maps.google.com/...">
                    <span class="helper-text">Optional. Paste a Google Maps or any map URL for this property's location.</span>
                </div>
                <div class="field-group full-width">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required><?php echo esc($formData['description']); ?></textarea>
                </div>
                <div class="field-group full-width">
                    <label for="amenities">Amenities</label>
                    <textarea id="amenities" name="amenities" placeholder="Road access, water connection, fencing, nearby highway..."><?php echo esc($formData['amenities']); ?></textarea>
                </div>
                <div class="field-group full-width">
                    <label for="images">Property Images</label>
                    <input type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png" multiple required>
                    <span class="helper-text">Upload JPG, JPEG, or PNG images only. Maximum 5 MB per image. Up to <?php echo esc((string) MAX_LISTING_IMAGE_UPLOADS); ?> image(s) per listing.</span>
                    <div class="preview-grid" id="image-preview-grid">
                        <div class="preview-item">Image preview appears here</div>
                    </div>
                </div>
                <div class="field-group">
                    <label for="videos">Video Upload (MP4 only)</label>
                    <input type="file" id="videos" name="videos[]" accept=".mp4" multiple required <?php echo $subscriptionCheckEnabled && !$subscription['video_allowed'] ? 'disabled' : ''; ?>>
                    <span class="helper-text"><?php echo !$subscriptionCheckEnabled || $subscription['video_allowed'] ? 'At least 1 required. Up to 4 videos. MP4 only. Max 20MB each.' : 'Not available on your current plan.'; ?></span>
                    <div class="preview-grid preview-grid-video" id="video-preview-grid">
                        <div class="preview-item">Video preview appears here</div>
                    </div>
                </div>
                <div class="field-group full-width">
                    <label>Documents (Optional)</label>
                    <div class="document-upload-grid">
                        <div class="document-upload-item">
                            <label for="document_7_12">7/12 Extract</label>
                            <input type="file" id="document_7_12" name="document_7_12" accept=".pdf" data-document-input>
                            <div class="document-meta" data-document-meta="document_7_12"></div>
                        </div>
                        <div class="document-upload-item">
                            <label for="document_ferfar">Ferfar</label>
                            <input type="file" id="document_ferfar" name="document_ferfar" accept=".pdf" data-document-input>
                            <div class="document-meta" data-document-meta="document_ferfar"></div>
                        </div>
                        <div class="document-upload-item">
                            <label for="document_title_report">Title Report</label>
                            <input type="file" id="document_title_report" name="document_title_report" accept=".pdf" data-document-input>
                            <div class="document-meta" data-document-meta="document_title_report"></div>
                        </div>
                    </div>
                    <span class="helper-text">Allowed: PDF only. Maximum 5 MB per file.</span>
                    <div class="form-alert error document-error" id="document-error-banner" hidden></div>
                    <div class="upload-progress" id="document-upload-progress" hidden>
                        <div class="upload-progress-bar" id="document-upload-progress-bar"></div>
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="btn-dark" id="publish-listing-btn">Publish Listing</button>
            </div>
        </form>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
