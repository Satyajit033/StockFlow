# 📦 StockFlow — Next-Gen eCommerce & Inventory Management System

**StockFlow** is a full-stack, enterprise-grade mini eCommerce and Real-Time Inventory Management System built with a **Laravel 11 REST API** backend and a **Next.js 16 (React 19, Tailwind CSS)** frontend.

Featuring role-based access control for **Admins**, **Staff**, and **Customers**, StockFlow seamlessly integrates storefront shopping, dynamic inventory tracking, stock movements audit, discount engines, and business reporting.

---

## 🌟 Key Features

### 👑 Admin Control Center
* **Dashboard Analytics**: Real-time KPI summary (Total Sales Revenue, Cost Valuation, Orders Count, Low Stock items).
* **Product Catalog**: Full CRUD for products, categories, cost prices, selling prices, and low-stock threshold triggers.
* **Multi-Image Management**: Drag-and-drop / upload multiple product images with primary image selection.
* **Inventory & Stock Adjustments**: Instant stock-in, manual stock adjustments (+/- with reason logging), and audit logs.
* **Discount Management**: Create coupon codes (`percentage` or `fixed` discount, minimum order values, usage limits, expiration dates).
* **Staff Management**: Create, edit, activate/deactivate staff accounts.
* **Business Reports**: Comprehensive Sales Reports, Inventory Asset Valuation, Top-Selling Products, and Customer LTV analysis.
* **Activity Audit Logs**: System-wide audit trailing for sensitive administrative actions.

### 🛠️ Staff Operations Hub
* **Order Processing**: Real-time order fulfillment pipeline (`Pending` → `Processing` → `Shipped` → `Delivered` / `Cancelled`).
* **Inventory & Stock-In**: Quick stock entry for arriving shipments and low-stock alerts dashboard.
* **Stock Movements History**: Read-only tracking of all inventory shifts.

### 🛍️ Customer Storefront & Checkout
* **Interactive Storefront**: Category filtering, instant search, dynamic stock status badges (`In Stock`, `Low Stock`, `Out of Stock`).
* **Product Details**: Multi-photo gallery, detailed specifications, and stock availability updates.
* **Cart & Checkout**: Persistent cart management, discount coupon validator (`WELCOME10`, `FLAT500`), shipping address input.
* **Order History & Tracking**: Real-time status updates and order cancellation capabilities for pending orders.

---

## 🛠️ Technology Stack

| Layer | Technology |
|---|---|
| **Frontend** | Next.js 16 (App Router), React 19, TypeScript, Tailwind CSS (Glassmorphism Dark Theme) |
| **Backend** | Laravel 11 / 13 (PHP 8.2+), REST API, Sanctum Bearer Token Auth |
| **Database** | MySQL 8.0+ |
| **Storage** | Laravel Public Disk Storage (`storage:link`) |

---

## 🔑 Demo Accounts

You can log in directly with these pre-seeded demo credentials:

| Role | Email | Password | Access Level |
|---|---|---|---|
| **Admin** | `admin@stockflow.com` | `password123` | Full System Access & Reports |
| **Staff** | `staff@stockflow.com` | `password123` | Inventory & Order Management |
| **Customer** | `customer@stockflow.com` | `password123` | Shopping & Order Tracking |

---

## 🚀 Quick Setup & Installation Guide

### Prerequisites
* **Node.js** (v18+)
* **PHP** (v8.2+) & **Composer**
* **MySQL Database**

---

### 1. Backend Setup (Laravel)

```bash
# Navigate to backend directory
cd backend

# Install dependencies
composer install

# Environment configuration
cp .env.example .env

# Configure your MySQL database settings in .env:
# DB_DATABASE=stockflow
# DB_USERNAME=root
# DB_PASSWORD=

# Generate Application Key
php artisan key:generate

# Run Database Migrations & Seeders (Creates demo accounts & sample catalog)
php artisan migrate:fresh --seed

# Create Storage Symlink for Product Images
php artisan storage:link

# Start Backend API Server (Port 8000)
php artisan serve
```

---

### 2. Frontend Setup (Next.js)

```bash
# Open a new terminal and navigate to frontend directory
cd frontend

# Install dependencies
npm install

# Start Next.js Development Server (Port 3000)
npm run dev
```

Visit **`http://localhost:3000`** in your browser!

---

## 📜 API Endpoint Summary

| Method | Endpoint | Description | Role |
|---|---|---|---|
| `POST` | `/api/auth/login` | Authenticate user & issue Bearer Token | Public |
| `GET` | `/api/products` | Get active public product catalog | Public |
| `POST` | `/api/cart/items` | Add item to customer cart | Customer |
| `POST` | `/api/checkout` | Process order creation & reserve stock | Customer |
| `GET` | `/api/admin/dashboard` | Key performance stats summary | Admin |
| `POST` | `/api/admin/products` | Create new product | Admin |
| `POST` | `/api/admin/products/{id}/images` | Upload product gallery images | Admin |
| `POST` | `/api/admin/inventory/stock-in` | Record incoming inventory stock | Admin / Staff |
| `PATCH` | `/api/staff/orders/{id}/status` | Update order processing status | Staff / Admin |

---

## 🛡️ License

This project is open-source and available under the [MIT License](LICENSE).
