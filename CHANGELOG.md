# Changelog

All notable changes to PDFPilot are documented in this file.

## [1.0.0] - 2026-12-15

### Added
- Client-side PDF operations composables (`pdfArchive`, `pdfFiles`, `pdfOperations`, `pdfRender`, `pdfWorker`, `runPdf`, `pdfCompare`, and `pdfText`) with unit tests in `tests/pdfOperations.test.js`.
- `PdfPreview.vue` and `PdfThumbnail.vue` components for live document preview and page thumbnails.
- Enhanced `PdfEditor.vue` with expanded editing workflows and test coverage.
- Shared `AccountLayout.vue` sidebar layout for user dashboard and profile pages.
- `/dashboard/profile` route alias for account profile settings.

### Changed
- Redesigned user `Dashboard.vue` and `Profile/Edit.vue` to use the shared `AccountLayout` sidebar and match site width.
- Capped frontend border radius at `rounded-lg` across `resources/js/Pages`, `resources/js/Layouts`, and `resources/js/Components`.
- Fixed `SettingsSection` `@navigate` event binding in `AdminDashboardContent` so switching settings panels updates the active panel and URL.
- Updated application version to `1.0.0`.

## [0.0.3] - 2026-12-14

### Added
- Blog Tags backend (migration, routes, API endpoints) and post tag selector UI.
- Dedicated create/edit pages for Tools, Plans, Coupons, Pages, and Posts (`ToolEditPage`, `PlanFormPage`, `CouponFormPage`, `PageFormPage`, `PostFormPage`).
- SVG icon upload support and 13 default tool icons in `public/assets/images/tools/`.
- Orders, Credit Packs, Credit Ledger, and Categories DataTable views.

### Changed
- Upgraded `@flipozo/admin-ui` to `^0.1.4` and migrated to `ActionMenu`, `EntityCell`, `Badge` defaults, and `SettingsLayout` with nested navigation groups.
- Updated Theme Builder, Header/Footer Builder, and admin dashboard sections.
- Updated `Login.vue` submission flow to navigate cleanly to the standalone `/admin` SPA.
- Updated Getting Started and Recent Activities dashboard cards.

## [0.0.2] - 2026-12-13

### Added
- Upgraded `@flipozo/admin-ui` to `^0.1.3`.
- Orders and Coupons admin pages and Header/Footer Builder.
- Release packaging improvements (no-vendor ZIP asset and preserved required storage directories).

### Changed
- Excluded AI/IDE dotfolders from release ZIP archives.

## [0.0.1] - 2026-12-13

### Added
- Initial release of PDFPilot.
