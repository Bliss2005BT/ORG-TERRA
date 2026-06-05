# TODO - Delete listing functionality

- [x] Confirm seller-side delete exists on `my-listings.php` (UI + POST handler + CSRF).
- [x] Confirm backend deletion logic exists in `includes/bootstrap.php` (`deleteListingForUser`).
- [ ] Add admin-side delete button + POST handler to `admin/properties.php`.

  - Use CSRF protection.
  - Delete listing + associated uploaded assets + listing_documents (reuse existing deletion logic if possible).




