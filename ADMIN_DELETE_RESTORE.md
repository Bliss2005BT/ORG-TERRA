Admin delete revert

- Goal: revert admin/properties.php back to original view-only state.
- Reason: earlier attempt to add admin delete was reverted by request.

Current status:
- admin/properties.php should not include POST handler for action=delete_listing.
- admin/properties.php should not render a Delete button.

