# STOCKFLOW — AI CODING AGENT PROJECT SPECIFICATION

## 0. DOCUMENT PURPOSE

This document is the single source of truth for AI coding agents (Cursor, Codex, Gemini/Google AI, Claude Code, etc.) working on StockFlow.

The agent must understand:
- What StockFlow is
- Who uses it
- What each dashboard can and cannot do
- What every feature does
- Which features depend on other features
- Which business rules must never be violated
- What data must exist in the database
- What is intentionally OUT OF SCOPE

Do not add major features that are not defined here without explicit approval.

---

# 1. PROJECT IDENTITY

## Name
StockFlow

## Type
Mini eCommerce Inventory, Order and Sales Management System

## Goal
Build a realistic but portfolio-sized eCommerce business platform that connects:
Product → Inventory → Stock Movement → Cart → Checkout → Order → Sales/Reports.

## Primary Outcome
StockFlow provides one centralized system for:
- Product/catalog management
- Inventory and stock control
- Order processing
- Customer shopping
- Discount management
- Sales/inventory reporting
- Role-based business operations

---

# 2. TECHNOLOGY

## Frontend
- Next.js
- React
- TypeScript
- Tailwind CSS
- Responsive UI

## Backend
- Laravel
- REST API
- Laravel Sanctum
- Form Request validation
- API Resources
- Eloquent ORM
- Policies/Gates or equivalent authorization

## Database
- MySQL

## Architecture
Next.js → Laravel REST API → MySQL

The frontend must not directly access MySQL.

---

# 3. USER ROLES

There are exactly three primary application roles:

1. ADMIN
2. STAFF
3. CUSTOMER

## ADMIN
Full business-management access.

## STAFF
Daily operational access. No system administration.

## CUSTOMER
Storefront, cart, checkout and own-order access only.

---

# 4. DASHBOARDS / APPLICATION AREAS

## A. ADMIN DASHBOARD
Purpose: manage the entire business system.

Modules:
1. Overview Dashboard
2. Products
3. Categories
4. Inventory
5. Stock Movements
6. Orders
7. Customers
8. Discounts
9. Staff / Users
10. Reports
11. Activity Logs
12. Settings

## B. STAFF DASHBOARD
Purpose: daily store/eCommerce operations.

Modules:
1. Overview
2. Orders
3. Inventory
4. Stock Movements
5. Low Stock
6. Basic Reports

## C. CUSTOMER STOREFRONT / DASHBOARD
Purpose: browse products and place/manage own orders.

Modules:
1. Home
2. Products
3. Categories
4. Product Details
5. Cart
6. Checkout
7. My Orders
8. Order Details / Tracking
9. Profile

---

# 5. ADMIN DASHBOARD — DETAILED SPECIFICATION

## 5.1 Overview Dashboard

### Purpose
Give Admin a business-level snapshot.

### Display
- Total Products
- Active Products
- Total Customers
- Total Orders
- Pending Orders
- Processing Orders
- Delivered Orders
- Cancelled Orders
- Today's Sales
- Monthly Sales
- Low Stock Count
- Out of Stock Count
- Top Selling Products

### Actions
- Open pending orders
- Open low-stock products
- Open reports
- Open product/order/customer details

### Must NOT
- Allow destructive operations directly from summary cards.
- Expose customer passwords or sensitive credentials.

---

## 5.2 Product Management

### Purpose
Create and maintain the product catalog.

### Product fields
- Name
- SKU
- Description
- Category
- Selling Price
- Cost Price
- Product Images
- Low Stock Threshold
- Active/Inactive Status

### Features
- List products
- Search by name/SKU
- Filter by category/status/stock status
- Create product
- View product
- Edit product
- Activate/deactivate product
- Soft-delete/archive product where appropriate

### Rules
- SKU must be unique.
- Price cannot be negative.
- Product cannot be sold if inactive.
- Product with historical orders should not be hard-deleted.
- Cost price is internal and must never be shown to customers.

### Must NOT
- Allow duplicate SKU.
- Allow negative price.
- Expose cost price publicly.

---

## 5.3 Category Management

### Purpose
Organize products.

### Features
- Create category
- Edit category
- Activate/deactivate category
- Search category
- View products under category

### Rules
- Category name should be unique.
- Deactivating a category must not delete its historical products.
- Product deletion is separate from category management.

### Must NOT
- Delete products merely because a category is deactivated.

---

## 5.4 Inventory Management

### Purpose
Track current stock and availability.

### Display
- Product
- SKU
- Current Stock
- Low Stock Threshold
- Stock Status

### Stock statuses
- IN_STOCK
- LOW_STOCK
- OUT_OF_STOCK

### Rules
If stock = 0 → OUT_OF_STOCK.
If stock > 0 and stock <= threshold → LOW_STOCK.
If stock > threshold → IN_STOCK.

### Features
- View inventory
- Search/filter inventory
- View product stock
- Stock In
- Stock Adjustment
- View stock history
- Identify low/out-of-stock products

### Must NOT
- Allow stock to become negative.
- Let customers modify stock.

---

## 5.5 Stock Movements

### Purpose
Maintain an auditable history of every stock change.

### Movement types
- STOCK_IN
- SALE
- ADJUSTMENT_IN
- ADJUSTMENT_OUT
- RETURN (only if returns are later enabled)

### Each movement should contain
- Product
- Quantity
- Movement type
- Previous stock
- New stock
- Reason/reference
- Created by
- Timestamp

### Examples
Stock In:
100 → 150

Sale:
150 → 145

Adjustment Out:
145 → 143

### Rules
Every stock-changing operation must create a movement record.
Stock movement history should not be silently edited/deleted.

### Must NOT
- Allow arbitrary stock edits without a reason/history entry.
- Allow deletion of historical movement records in normal UI.

---

## 5.6 Orders

### Purpose
Manage the complete order lifecycle.

### Order list
- Order ID
- Customer
- Total
- Payment Status
- Order Status
- Created At

### Order statuses
- PENDING
- CONFIRMED
- PROCESSING
- SHIPPED
- DELIVERED
- CANCELLED

### Features
- Search order
- Filter by status/date/customer
- View order details
- Update order status
- Cancel eligible orders
- View customer information
- View order items
- View totals and discount

### Order detail must show
- Order ID
- Customer
- Items
- Quantity
- Unit price
- Subtotal
- Discount
- Grand total
- Shipping information
- Payment status
- Order status
- Timeline

### Status rules
Normal flow:
PENDING → CONFIRMED → PROCESSING → SHIPPED → DELIVERED

Cancellation is allowed only when business rules permit it.

Do not allow arbitrary transitions such as:
DELIVERED → PENDING

### Stock relationship
When an order is successfully created, inventory must be updated according to the defined stock policy.
When an eligible order is cancelled, stock must be restored exactly once.

### Critical rule
Order creation + stock update + stock movement creation must be atomic.

---

## 5.7 Customer Management

### Purpose
Administer customer accounts and view customer business activity.

### Features
- List customers
- Search/filter
- View customer
- Activate/deactivate customer
- View order history
- View total order count
- View total spending

### Must NOT
- View passwords
- Edit authentication secrets
- Access another user's private credentials

---

## 5.8 Discount Management

### Purpose
Create business discounts used during shopping/checkout.

### Discount types
- PERCENTAGE
- FIXED_AMOUNT

### Fields
- Name
- Code (if coupon-based)
- Type
- Value
- Minimum Order Amount
- Maximum Discount (for percentage)
- Start Date
- End Date
- Usage Limit
- Status
- Eligible Products/Categories

### Features
- Create
- View
- Edit
- Activate/deactivate
- Expire automatically by date
- View usage count

### Validation
Backend must verify:
- Exists
- Active
- Not expired
- Usage limit not exceeded
- Minimum order met
- Product/category eligibility met

### Must NOT
- Trust discount values calculated by the browser.
- Allow negative final order totals.

---

## 5.9 Staff / User Management

### Purpose
Manage operational staff accounts.

### Features
- Create staff
- Edit staff profile
- Activate/deactivate staff
- View staff
- Assign STAFF role

### Must NOT
- Allow staff to promote themselves to ADMIN.
- Expose passwords.

---

## 5.10 Reports

### Sales Report
Show:
- Date
- Orders
- Gross Sales
- Discount
- Net Sales

Filters:
- Today
- This week
- This month
- Custom date range

### Inventory Report
Show:
- Product
- Current stock
- Stock in
- Stock out
- Adjustments
- Stock status

### Product Performance
Show:
- Product
- Units sold
- Revenue

### Customer Report
Show:
- Customer
- Order count
- Total spent
- Average order value

### Export
CSV export may be added if time permits. It is optional, not core.

---

## 5.11 Activity Logs

### Purpose
Track important administrative/operational actions.

### Log fields
- User
- Action
- Module
- Record/reference
- Timestamp

### Examples
- Admin created product
- Staff updated order
- Admin adjusted stock
- Admin created discount

### Must NOT
- Store passwords or authentication secrets in logs.

---

## 5.12 Settings

### Core settings
- Business name
- Currency
- Default low-stock threshold
- Basic order settings

### Must NOT
- Store raw secrets in frontend-accessible settings.
- Allow staff/customers to modify system settings.

---

# 6. STAFF DASHBOARD — DETAILED SPECIFICATION

## 6.1 Overview

### Display
- Today's Orders
- Pending Orders
- Processing Orders
- Today's Sales
- Low Stock Count
- Out of Stock Count

### Actions
- Open orders
- Open low-stock inventory
- Open stock movement

### Must NOT
- Manage admin accounts
- Change system settings

---

## 6.2 Staff Orders

### Purpose
Process daily orders.

### Features
- View operational orders
- Search/filter orders
- View order details
- Confirm order
- Mark processing
- Mark shipped
- Mark delivered
- Cancel eligible orders

### Must NOT
- Change arbitrary historical statuses.
- Modify another order's financial data without explicit permission.
- Delete orders.

---

## 6.3 Staff Inventory

### Purpose
Handle day-to-day stock operations.

### Features
- View stock
- Search/filter products
- Stock In
- View low stock
- View out-of-stock

### Stock In data
- Product
- Quantity
- Reference
- Note

### Must NOT
- Change selling price.
- Change cost price.
- Delete products.
- Directly overwrite stock without a movement record.

---

## 6.4 Staff Stock Movement

### Features
- View movement history
- Filter by product/type/date
- View who performed the action

### Must NOT
- Delete historical movements.
- Change old movement records.

---

## 6.5 Low Stock

### Purpose
Help operations identify products that need replenishment.

### Features
- List low-stock products
- List out-of-stock products
- Open product/inventory detail
- Create/record replenishment action if permitted

### Must NOT
- Change threshold unless authorized.

---

## 6.6 Basic Reports

Staff can see operational reports:
- Today's sales
- Today's orders
- Inventory summary
- Low-stock report

Staff cannot see sensitive/full business administration reports unless explicitly granted.

---

# 7. CUSTOMER STOREFRONT — DETAILED SPECIFICATION

## 7.1 Home

### Display
- Featured products
- Active promotions
- Categories
- Basic product availability

### Must NOT
- Show internal business data.

---

## 7.2 Products

### Features
- Browse products
- Search
- Filter
- Sort
- Pagination
- View details

### Customer sees
- Name
- Image
- Selling price
- Discounted price when applicable
- Availability
- Description

### Customer does NOT see
- Cost price
- Supplier information
- Internal stock movement
- Internal reports
- Staff/admin information

---

## 7.3 Product Details

### Display
- Images
- Name
- Description
- Price
- Discount
- Availability
- Category

### Actions
- Select quantity
- Add to cart

### Rules
- Inactive products cannot be purchased.
- Quantity cannot exceed available stock under the chosen stock policy.

---

## 7.4 Cart

### Features
- Add product
- Remove product
- Increase/decrease quantity
- View subtotal
- Apply coupon
- View discount
- View total

### Validation
Cart must be revalidated by backend during checkout.

Do not trust frontend price/discount calculations.

---

## 7.5 Checkout

### Collect
- Customer contact
- Shipping address
- Order items
- Coupon/discount
- Order summary

### Backend must verify
- Product exists
- Product active
- Stock available
- Current server-side price
- Discount validity
- Final total

### On success
- Create order
- Create order items
- Update inventory
- Create stock movement
- Clear cart
- Return order confirmation

All critical writes must be atomic.

---

## 7.6 My Orders

Customer can:
- View own orders
- Search/filter own orders
- Open own order details
- Track order status
- Cancel own eligible order

Customer must never access another customer's order.

---

## 7.7 Order Details / Tracking

### Show
- Order ID
- Items
- Quantities
- Prices
- Discount
- Total
- Shipping info
- Status
- Timeline

### Must NOT
- Show internal stock movement.
- Show cost price.
- Show other customer data.

---

## 7.8 Profile

Customer can:
- View profile
- Update name
- Update phone
- Update shipping address
- Update allowed profile fields

Customer cannot:
- Change role
- Access admin/staff endpoints
- Modify internal account status

---

# 8. CROSS-MODULE RELATIONSHIPS

## Product ↔ Category
One category can have many products.

## Product ↔ Inventory
Each sellable product has inventory state.

## Inventory ↔ Stock Movement
Every stock change creates a movement.

## Customer ↔ Orders
One customer can have many orders.

## Order ↔ Order Items
One order has many order items.

## Order Item ↔ Product
Each order item references one product.

## Cart ↔ Customer
A customer can have an active cart.

## Cart ↔ Cart Items
A cart contains multiple products.

## Discount ↔ Products/Categories
Discounts may target specific products/categories.

## Order ↔ Discount
An order may use a valid discount.

---

# 9. CORE BUSINESS FLOWS

## Customer Purchase

Customer
→ Product
→ Cart
→ Checkout
→ Stock validation
→ Discount validation
→ Order creation
→ Inventory update
→ Stock movement
→ Confirmation

## Stock In

Staff/Admin
→ Select Product
→ Enter Quantity
→ Validate
→ Increase Inventory
→ Create STOCK_IN movement

## Sale / Stock Out

Order
→ Validate stock
→ Reduce/allocate stock according to stock policy
→ Create SALE movement
→ Continue order processing

## Cancellation

Eligible Order
→ Cancel
→ Restore stock if stock was already deducted/reserved
→ Create compensating movement
→ Update order

---

# 10. DATABASE SCOPE

Recommended core entities:

1. users
2. roles (or role field if intentionally kept simple)
3. categories
4. products
5. inventories
6. stock_movements
7. orders
8. order_items
9. carts
10. cart_items
11. discounts
12. discount_products / discount_categories if needed
13. activity_logs

Optional later:
- addresses
- notifications
- product_images
- returns
- payments

Do NOT add optional entities unless the feature is actually implemented.

---

# 11. DATABASE PRINCIPLES

- Use foreign keys.
- Use appropriate indexes.
- SKU must be unique.
- Use timestamps.
- Use soft deletion where historical data requires preservation.
- Do not duplicate derived business data unnecessarily.
- Use transactions for order/stock operations.
- Protect historical records from destructive edits.
- Use decimal types for monetary values, not floating point.

---

# 12. API SCOPE

Example API groups:

## Auth
POST /api/login
POST /api/logout
GET /api/me

## Products
GET /api/products
POST /api/products
GET /api/products/{id}
PUT/PATCH /api/products/{id}
DELETE /api/products/{id}

## Categories
GET /api/categories
POST /api/categories
PUT/PATCH /api/categories/{id}

## Inventory
GET /api/inventory
POST /api/inventory/stock-in
POST /api/inventory/adjust
GET /api/inventory/{product}/movements

## Orders
GET /api/orders
POST /api/orders
GET /api/orders/{id}
PATCH /api/orders/{id}/status
POST /api/orders/{id}/cancel

## Cart
GET /api/cart
POST /api/cart/items
PATCH /api/cart/items/{id}
DELETE /api/cart/items/{id}

## Discounts
GET /api/discounts
POST /api/discounts
PATCH /api/discounts/{id}
POST /api/discounts/validate

## Reports
GET /api/reports/sales
GET /api/reports/inventory
GET /api/reports/products
GET /api/reports/customers

These are representative routes. The coding agent may improve naming while preserving the same responsibilities and authorization boundaries.

---

# 13. AUTHENTICATION & AUTHORIZATION

Use Laravel Sanctum.

Authentication:
- Login
- Logout
- Current user
- Session/token handling according to selected Sanctum architecture

Authorization:
- ADMIN-only endpoints
- STAFF operational endpoints
- CUSTOMER own-resource endpoints

Critical rule:
Authentication answers “Who are you?”
Authorization answers “What are you allowed to do?”

Both must be enforced server-side.

---

# 14. SECURITY REQUIREMENTS

- Validate all incoming data on Laravel.
- Never trust frontend calculations.
- Enforce authorization on every protected resource.
- Prevent IDOR/BOLA: users may only access resources they are allowed to access.
- Hash passwords using Laravel's standard password hashing.
- Never return passwords.
- Do not log secrets.
- Use CSRF/session protections appropriate to the chosen Sanctum setup.
- Use database transactions for critical inventory/order operations.

---

# 15. ERROR HANDLING

API responses should be consistent.

Examples:

Success:
- 200 OK
- 201 Created

Validation:
- 422 Unprocessable Entity

Unauthenticated:
- 401 Unauthorized

Authenticated but forbidden:
- 403 Forbidden

Not found:
- 404 Not Found

Conflict/business rule:
- 409 Conflict where appropriate

The frontend should show user-friendly messages while the backend remains authoritative.

---

# 16. OUT OF SCOPE FOR VERSION 1

Do NOT implement unless explicitly requested:

- Real payment gateway
- bKash/Nagad integration
- Stripe integration
- Multi-vendor marketplace
- Supplier management
- Warehouse management
- Delivery partner integration
- Advanced accounting
- Payroll
- Complex returns/refunds
- Real-time chat
- AI recommendation engine
- Multi-tenant SaaS
- Complex subscription system

The goal is a focused, interview-ready eCommerce operations system.

---

# 17. MVP PRIORITY

## P0 — Must Have
- Authentication
- Role-based authorization
- Product CRUD
- Category CRUD
- Inventory
- Stock In
- Stock Movement
- Customer cart
- Checkout
- Orders
- Order status
- Customer own orders
- Basic discounts
- Admin dashboard
- Staff dashboard
- Customer storefront

## P1 — Important
- Sales report
- Inventory report
- Product performance
- Activity logs
- Low-stock alerts
- Search/filter/pagination

## P2 — Optional
- CSV export
- Better analytics
- Notifications
- Product image gallery
- Advanced discount targeting

---

# 18. DEFINITION OF DONE

A feature is not complete merely because its UI exists.

A feature is DONE when:
1. UI exists.
2. API exists.
3. Validation exists.
4. Authorization exists.
5. Database relationship exists.
6. Success/error states are handled.
7. Related business rules are enforced.
8. Loading/empty states exist.
9. Critical operations are transactional.
10. The feature does not break existing modules.

---

# 19. AI CODING AGENT RULES

The coding agent MUST:

1. Read this document before coding.
2. Preserve the three-role architecture.
3. Never bypass Laravel authorization.
4. Never put business-critical rules only in Next.js.
5. Keep Laravel as the source of truth for business logic.
6. Keep MySQL inaccessible directly from the browser.
7. Reuse existing components/services instead of duplicating logic.
8. Follow the existing naming conventions.
9. Build in dependency order.
10. Avoid implementing out-of-scope features.
11. Ask for approval before changing core business rules.
12. Keep API contracts documented.
13. Use transactions for stock/order operations.
14. Prevent negative stock.
15. Prevent customers from accessing other customers' data.
16. Never expose internal cost price to customers.
17. Never expose passwords/secrets.
18. Preserve historical stock movement and order records.
19. Add validation and error handling for every mutation.
20. After each major module, verify integration with dependent modules.

---

# 20. RECOMMENDED DEVELOPMENT ORDER

Phase 1:
Project setup
→ Laravel
→ Next.js
→ MySQL
→ Sanctum
→ API foundation

Phase 2:
Users
→ Roles
→ Authorization

Phase 3:
Categories
→ Products

Phase 4:
Inventory
→ Stock movements
→ Stock In
→ Low stock

Phase 5:
Cart
→ Checkout
→ Order creation
→ Inventory integration

Phase 6:
Order lifecycle
→ Staff order processing
→ Customer order tracking

Phase 7:
Discounts
→ Validation
→ Checkout integration

Phase 8:
Admin dashboard
→ Reports
→ Activity logs

Phase 9:
Staff dashboard
→ Operational UI

Phase 10:
Customer storefront
→ Responsive UI
→ UX polish

Phase 11:
Testing
→ Validation
→ Authorization
→ Edge cases
→ Transaction testing

Phase 12:
Deployment/documentation

---

# 21. CORE ACCEPTANCE SCENARIO

The complete system should successfully support this scenario:

1. Admin creates category.
2. Admin creates product with SKU and price.
3. Product receives initial/stock-in quantity.
4. Inventory shows current stock.
5. Customer registers/logs in.
6. Customer browses product.
7. Customer adds product to cart.
8. Customer checks out.
9. Backend validates stock and discount.
10. Order is created.
11. Inventory is updated.
12. Stock movement is created.
13. Staff sees the order.
14. Staff processes the order.
15. Customer sees order status changes.
16. Order is delivered.
17. Sales report reflects the completed business result.
18. Low-stock status is calculated when stock crosses threshold.

If this scenario works correctly, the core StockFlow business loop is functional.

---

# 22. FINAL PRODUCT DEFINITION

StockFlow is NOT simply:

“a Laravel CRUD project.”

It is a connected business workflow:

PRODUCT
↓
INVENTORY
↓
CART
↓
CHECKOUT
↓
ORDER
↓
STOCK MOVEMENT
↓
ORDER PROCESSING
↓
SALES
↓
REPORTING

And three user experiences operate on the same backend:

ADMIN → controls the business
STAFF → operates the business
CUSTOMER → buys from the business

The system must remain small enough to complete as a portfolio project, but structured enough to demonstrate real-world full-stack engineering, API design, authorization, database relationships, inventory logic, eCommerce workflow and business reporting.
