@C:\Users\DM Satoru\.codex\RTK.md

# Honestbee Web Agent Rules

## Project Identity

- Project name: Honestbee Web
- Project type: food and grocery delivery website
- Stack: PHP, MySQL, HTML, CSS, JavaScript, XAMPP
- Main folder: honestbeeweb
- This is not Android.
- Do not convert this project to Laravel, React, Node, Android, or another framework unless explicitly requested.

## Project Safety

- Analyze the project before coding.
- Do not immediately rewrite everything.
- Do not implement all features at once.
- Do not start with UI polish before backend foundations are stable.
- Do not delete existing files unless clearly unnecessary.
- Do not create duplicate tables if similar tables already exist.
- Do not break working pages.
- Do not replace dynamic PHP with static HTML.
- Do not create dead buttons.
- Do not create forms without a backend action or a clear TODO handler.
- Keep changes scoped to the current phase and request.

## Figma/UI Rules

- Figma reference: https://www.figma.com/design/rnBy8pQTKylbvNw3oNLXQF/Honestbee-Web-UI-Design?node-id=0-1&t=0j8VXGgSqPdcOBxZ-1
- Use the Figma design as the UI reference when accessible.
- If Figma cannot be accessed, follow the same modern calm yellow design direction.
- Use frontend-design for UI-related work.
- Keep UI compatible with backend PHP pages.
- Do not replace working PHP dynamic data with static fake HTML.
- Preserve form method/action/name attributes when styling.
- Preserve session checks and backend logic when polishing UI.
- Use calm yellow, warm cream, soft white, honey gold, charcoal, sage green, muted amber, beige, and soft brown.
- Use modern cards, rounded buttons, modals, status badges, dashboards, tables, hover states, responsive layouts, and clean forms.

## Backend Rules

- Use PHP sessions.
- Use prepared statements with mysqli or PDO.
- Use password_hash for registration.
- Use password_verify for login.
- Protect pages by role.
- Customer, Merchant, Rider, and Admin must have separate access.
- Pending merchants and riders must not access dashboards until approved.
- Rejected merchants and riders must not access dashboards.
- Every database query must match the schema.
- Avoid duplicate tables.
- Avoid duplicate code.
- Avoid dead buttons.
- Every form must either work or have a clear TODO placeholder.
- Use htmlspecialchars when outputting user or database content.
- Do not store plain-text passwords.
- Do not expose database credentials outside config files.
- Do not allow a user to access another user's private records.
- Do not allow a merchant to edit another merchant's products.
- Do not allow a rider to update another rider's assigned order.
- Do not allow a customer to view another customer's orders.

## System Roles

1. Customer
2. Merchant
3. Rider
4. Admin

## Main System Flow

1. Customer registers and logs in.
2. Merchant applies and waits for admin approval.
3. Rider applies and waits for admin approval.
4. Admin approves or rejects merchant/rider.
5. Approved merchant manages store/products.
6. Customer browses stores/products and places order.
7. Merchant receives order and updates status.
8. Rider accepts/handles delivery when order is ready.
9. Rider confirms COD payment and marks delivered.
10. Customer tracks order.
11. Admin monitors system activity.

## Order Status Flow

- Full flow: Pending -> Accepted -> Preparing -> Ready for Pickup -> Out for Delivery -> Delivered
- Allowed merchant updates: Pending -> Accepted, Accepted -> Preparing, Preparing -> Ready for Pickup
- Allowed rider updates: Ready for Pickup -> Out for Delivery, Out for Delivery -> Delivered

## Payment Flow

- Default payment method: Cash on Delivery
- Initial payment status: Unpaid
- After rider confirms COD: Paid

## Review Rules

After every major change, review:

1. Does the page load in XAMPP?
2. Does login still work?
3. Does registration still work?
4. Does role redirect still work?
5. Are protected pages protected?
6. Are pending merchants and riders blocked?
7. Are rejected merchants and riders blocked?
8. Are forms connected to backend?
9. Are buttons functional?
10. Are SQL queries correct?
11. Are table names and column names consistent?
12. Are there PHP errors or warnings?
13. Are there broken links?
14. Are there duplicate files or duplicate logic?
15. Is the UI still compatible with the Figma/Stitch design?
16. Is the system responsive?
17. Did this phase break a previous phase?

## Testing Rules

After every phase, provide exact XAMPP testing steps:

1. URL to open
2. SQL file to import if needed
3. Account to create
4. Login steps
5. Admin approval steps
6. Customer order test steps
7. Merchant order update steps
8. Rider delivery test steps
9. phpMyAdmin records to check
10. Known issues and TODOs

## Phase Order

Follow this order only:

1. Phase 1: Database schema and connection
2. Phase 2: Authentication, registration, login, logout, sessions, role redirects
3. Phase 3: Admin approval and user management
4. Phase 4: Merchant store and product management
5. Phase 5: Customer browsing, cart, checkout, order creation
6. Phase 6: Merchant order management
7. Phase 7: Rider delivery and COD payment confirmation
8. Phase 8: Admin monitoring, reports, notifications
9. Phase 9: UI integration with Figma/frontend-design
10. Phase 10: Full system review, bug fixing, and final testing
