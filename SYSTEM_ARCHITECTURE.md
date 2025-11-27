# System Architecture Documentation
## E-commerce Medicine Platform

---

## 1. Overview

This is a full-stack e-commerce platform built for medicine/healthcare products using a modern web architecture. The system follows a **Monolithic Architecture** with a clear separation between frontend and backend layers using **Inertia.js** as the bridge.

### Architecture Pattern
- **Pattern**: Monolithic with SPA-like experience
- **Frontend-Backend Communication**: Inertia.js (Server-Side Rendering with SPA feel)
- **API Style**: Traditional MVC with Inertia responses (not REST API)

---

## 2. Technology Stack

### Backend Layer
- **Framework**: Laravel 11.x
- **Language**: PHP 8.2+
- **Database**: SQLite (default) / MySQL / PostgreSQL
- **ORM**: Eloquent ORM
- **Authentication**: Laravel Sanctum + Laravel Breeze
- **Authorization**: Spatie Laravel Permission (Role-Based Access Control)
- **Queue System**: Laravel Queue (for async jobs)
- **File Storage**: Laravel Filesystem (local/cloud)

### Frontend Layer
- **Framework**: Vue.js 3.4+
- **UI Library**: Vuetify 3.7+ (Material Design)
- **State Management**: Inertia.js (server-driven state)
- **Build Tool**: Vite 6.x
- **Styling**: Tailwind CSS 3.2+ + Vuetify Components
- **Charts**: ApexCharts (via vue3-apexcharts)
- **Form Validation**: Vee-Validate + Yup
- **Icons**: Material Design Icons (MDI)

### Additional Libraries
- **Excel Export/Import**: Maatwebsite Excel
- **QR Code Generation**: SimpleSoftwareIO/simple-qrcode
- **UUID Support**: dyrynda/laravel-model-uuid
- **Route Helper**: Tightenco Ziggy (Laravel routes in JS)

---

## 3. System Architecture Layers

```
┌─────────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                        │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Web Pages  │  │  Dashboard   │  │  Guest Pages │      │
│  │   (Vue.js)   │  │  (Vue.js)    │  │   (Vue.js)   │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
│         │                  │                  │             │
│         └──────────────────┼──────────────────┘             │
│                            │                                │
│                    ┌───────▼────────┐                       │
│                    │   Inertia.js   │                       │
│                    │  (Bridge Layer)│                       │
│                    └───────┬────────┘                       │
└────────────────────────────┼─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                    APPLICATION LAYER                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Controllers│  │  Middleware   │  │   Requests   │      │
│  │   (MVC)      │  │  (Auth/RBAC)  │  │ (Validation) │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
│         │                  │                  │             │
│         └──────────────────┼──────────────────┘             │
│                            │                                │
│                    ┌───────▼────────┐                       │
│                    │  Service Layer │                       │
│                    │  (Business     │                       │
│                    │   Logic)       │                       │
│                    └───────┬────────┘                       │
└────────────────────────────┼─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                      DATA LAYER                               │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Models     │  │  Migrations   │  │   Seeders    │      │
│  │  (Eloquent)  │  │  (Schema)     │  │  (Test Data) │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
│         │                  │                  │             │
│         └──────────────────┼──────────────────┘             │
│                            │                                │
│                    ┌───────▼────────┐                       │
│                    │   Database     │                       │
│                    │  (SQLite/MySQL)│                       │
│                    └────────────────┘                       │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. Component Structure

### 4.1 Frontend Components

#### Layouts
- **`GuestLayout.vue`**: Authentication pages (login, register)
- **`DashboardLayout.vue`**: Admin dashboard with sidebar navigation
- **`WebLayout.vue`**: Public-facing storefront layout
- **`AppLayout.vue`**: General application layout

#### Pages Structure
```
resources/js/Pages/
├── Web/                    # Public-facing pages
│   ├── Home/
│   ├── Product/
│   ├── Category/
│   ├── Cart/
│   ├── Checkout/
│   ├── Order/
│   └── Wishlist/
├── Dashboard/              # Admin dashboard pages
│   ├── Dashboard/
│   ├── Products/
│   ├── Categories/
│   ├── Brands/
│   ├── Orders/
│   ├── Customers/
│   ├── Users/
│   ├── Roles/
│   └── Settings/
└── Auth/                   # Authentication pages
    ├── Login/
    ├── Register/
    └── VerifyEmail/
```

#### Reusable Components
- **`Components/`**: Shared Vue components (forms, modals, cards, etc.)
- **`Composables/`**: Vue 3 composition API utilities
- **`Plugins/`**: Vue plugins configuration (Vuetify, etc.)

### 4.2 Backend Components

#### Controllers Organization
```
app/Http/Controllers/
├── Auth/                   # Authentication controllers
│   ├── AuthenticatedSessionController
│   ├── RegisteredUserController
│   └── EmailVerificationController
├── Dashboard/              # Admin dashboard controllers
│   ├── DashboardController
│   ├── ProductController
│   ├── CategoryController
│   ├── BrandController
│   ├── OrderController
│   ├── CustomerController
│   ├── UserController
│   ├── RoleController
│   └── SettingController
├── Web/                    # Public-facing controllers
│   ├── HomeController
│   ├── ProductController
│   ├── CategoryController
│   ├── CartController
│   ├── CheckoutController
│   ├── OrderController
│   └── WishlistController
└── ProfileController       # User profile management
```

#### Models
```
app/Models/
├── User                    # User accounts
├── Product                 # Products catalog
├── Category                # Product categories (hierarchical)
├── Brand                   # Product brands
├── ProductImage            # Product images
├── CartItem                # Shopping cart items
├── Order                   # Customer orders
├── OrderItem               # Order line items
├── Review                  # Product reviews
├── WishlistItem            # User wishlists
├── Banner                  # Marketing banners
└── Setting                 # System settings
```

#### Enums
- **`OrderStatus`**: Order lifecycle states
- **`PaymentStatus`**: Payment processing states
- **`RolesEnum`**: User role definitions
- **`PermissionsEnum`**: Permission definitions

---

## 5. Data Flow Architecture

### 5.1 Request Flow

```
User Action (Browser)
    ↓
Vue Component (Frontend)
    ↓
Inertia.js Router (Client-side)
    ↓
HTTP Request → Laravel Route
    ↓
Middleware (Auth, RBAC, Validation)
    ↓
Controller (Business Logic)
    ↓
Model (Data Access)
    ↓
Database Query
    ↓
Response (Inertia Response with Data)
    ↓
Vue Component Update (Reactive)
```

### 5.2 Authentication Flow

```
1. User submits credentials
   ↓
2. AuthenticatedSessionController validates
   ↓
3. Laravel Sanctum creates session
   ↓
4. Spatie Permission assigns roles/permissions
   ↓
5. Inertia redirects with user data
   ↓
6. Frontend receives auth state
   ↓
7. Middleware protects routes
```

### 5.3 Order Processing Flow

```
Customer adds to cart
   ↓
Cart stored in session/database
   ↓
Checkout process initiated
   ↓
Shipping information collected
   ↓
Payment processing (Bakong integration)
   ↓
Order created with status "pending"
   ↓
Order items created
   ↓
Stock updated
   ↓
Notification sent (email/queue)
   ↓
Order status updated
   ↓
Invoice generated (PDF/QR Code)
```

---

## 6. Database Schema

### 6.1 Core Entities

```
┌─────────────┐
│    Users    │
│─────────────│
│ id          │
│ uuid        │
│ name        │
│ email       │
│ password    │
│ phone       │
│ address     │
└──────┬──────┘
       │
       │ 1:N
       │
┌──────▼──────────┐      ┌──────────────┐
│     Orders      │      │  CartItems   │
│─────────────────│      │──────────────│
│ id              │      │ id           │
│ uuid            │      │ user_id      │
│ user_id         │      │ product_id   │
│ status          │      │ quantity     │
│ payment_status  │      │ price        │
│ total           │      └──────────────┘
│ shipping_info   │
└──────┬──────────┘
       │
       │ 1:N
       │
┌──────▼──────────┐
│   OrderItems    │
│─────────────────│
│ id              │
│ order_id        │
│ product_id      │
│ quantity        │
│ price           │
└─────────────────┘

┌─────────────┐
│  Products   │
│─────────────│
│ id          │
│ uuid        │
│ category_id │──┐
│ brand_id    │──┤
│ name        │  │
│ slug        │  │
│ sku         │  │
│ price       │  │
│ sale_price  │  │
│ stock       │  │
│ featured    │  │
│ status      │  │
└─────────────┘  │
                 │
       ┌─────────┴─────────┐
       │                   │
┌──────▼──────┐    ┌───────▼──────┐
│ Categories  │    │    Brands    │
│─────────────│    │──────────────│
│ id          │    │ id           │
│ uuid        │    │ uuid         │
│ parent_id   │    │ name         │
│ name        │    │ slug         │
│ slug        │    │ logo         │
│ image       │    │ status       │
│ status      │    └──────────────┘
└─────────────┘
```

### 6.2 Relationships

- **User** → **Orders** (1:N)
- **User** → **CartItems** (1:N)
- **User** → **WishlistItems** (1:N)
- **User** → **Reviews** (1:N)
- **Order** → **OrderItems** (1:N)
- **OrderItem** → **Product** (N:1)
- **Product** → **Category** (N:1)
- **Product** → **Brand** (N:1)
- **Product** → **ProductImages** (1:N)
- **Product** → **Reviews** (1:N)
- **Category** → **Category** (Self-referential, N:1 for parent)

---

## 7. Security Architecture

### 7.1 Authentication
- **Method**: Session-based authentication (Laravel Sanctum)
- **Password Hashing**: Bcrypt
- **Email Verification**: Required for account activation
- **Remember Me**: Token-based persistent sessions

### 7.2 Authorization (RBAC)
- **Package**: Spatie Laravel Permission
- **Roles**:
  - `super_admin`: Full system access
  - `admin`: Administrative access
  - `manager`: Product and order management
  - `customer`: Standard user access
- **Permissions**: Granular permissions per role
- **Middleware**: `admin`, `role:super_admin|admin`, etc.

### 7.3 Data Protection
- **CSRF Protection**: Laravel CSRF tokens
- **XSS Protection**: Vue.js automatic escaping
- **SQL Injection**: Eloquent ORM parameter binding
- **UUID Usage**: Public-facing IDs use UUIDs (not sequential IDs)
- **Soft Deletes**: Data retention with soft deletion

---

## 8. File Structure

```
E-commerce-Medecine 2/
├── app/
│   ├── Console/Commands/          # Artisan commands
│   ├── Enums/                     # Enumeration classes
│   ├── Exports/                   # Excel export classes
│   ├── Http/
│   │   ├── Controllers/           # Application controllers
│   │   ├── Middleware/            # Custom middleware
│   │   ├── Requests/              # Form request validation
│   │   └── Resources/             # API resources (if needed)
│   ├── Imports/                   # Excel import classes
│   ├── Models/                    # Eloquent models
│   ├── Notifications/             # Email/SMS notifications
│   ├── Providers/                 # Service providers
│   ├── Rules/                     # Custom validation rules
│   └── Traits/                    # Reusable traits
├── bootstrap/                     # Application bootstrap
├── config/                        # Configuration files
├── database/
│   ├── factories/                 # Model factories
│   ├── migrations/                # Database migrations
│   └── seeders/                   # Database seeders
├── public/                        # Public assets
│   ├── build/                     # Compiled assets
│   └── storage/                   # Symlinked storage
├── resources/
│   ├── css/                       # CSS files
│   ├── js/
│   │   ├── Components/            # Vue components
│   │   ├── Composables/           # Vue composables
│   │   ├── Layouts/               # Layout components
│   │   ├── Pages/                 # Page components
│   │   └── Plugins/               # Vue plugins
│   └── views/                     # Blade templates
├── routes/
│   ├── auth.php                   # Authentication routes
│   ├── dashboard.php              # Dashboard routes
│   └── web.php                    # Web routes
├── storage/                       # File storage
├── tests/                         # Test files
└── vendor/                        # Composer dependencies
```

---

## 9. Key Features & Modules

### 9.1 Customer-Facing Features
- **Product Catalog**: Browse products by category/brand
- **Product Search**: Full-text search functionality
- **Shopping Cart**: Session/database-based cart
- **Wishlist**: Save products for later
- **Checkout**: Multi-step checkout process
- **Order Tracking**: Track order status
- **Product Reviews**: Customer reviews and ratings
- **User Profile**: Manage account information

### 9.2 Admin Dashboard Features
- **Dashboard Analytics**: Sales, orders, products statistics
- **Product Management**: CRUD operations, bulk import/export
- **Category Management**: Hierarchical category structure
- **Brand Management**: Brand CRUD operations
- **Order Management**: View, update, process orders
- **Customer Management**: View customer data, export
- **User Management**: Admin user management
- **Role & Permission Management**: RBAC configuration
- **Banner Management**: Marketing banner management
- **Settings Management**: Site-wide configuration
- **Notification System**: Real-time notifications
- **Invoice Generation**: PDF invoice with QR codes
- **Data Export**: Excel export for all entities

---

## 10. Integration Points

### 10.1 Payment Gateway
- **Bakong Integration**: Payment processing controller (`BakongController`)
- **Payment Status Tracking**: Enum-based status management

### 10.2 Email System
- **Notifications**: Laravel notification system
- **Email Verification**: Code-based verification
- **Order Notifications**: New order notifications

### 10.3 File Storage
- **Local Storage**: Default file storage
- **Cloud Storage**: Configurable (S3, etc.)
- **Image Management**: Product images, banners, logos

---

## 11. Development Workflow

### 11.1 Build Process
```
Frontend (Vite):
  npm run dev      → Development server with HMR
  npm run build    → Production build

Backend (Laravel):
  php artisan serve        → Development server
  php artisan queue:listen → Queue worker
  php artisan migrate      → Database migrations
```

### 11.2 Asset Pipeline
- **Vite**: Handles Vue.js compilation, CSS processing
- **Tailwind CSS**: Utility-first CSS framework
- **Vuetify**: Material Design component library
- **Hot Module Replacement**: Live reload during development

---

## 12. Deployment Architecture

### 12.1 Production Setup
```
┌─────────────────┐
│   Web Server    │  (Nginx/Apache)
│   Port: 80/443  │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Laravel App    │  (PHP-FPM)
│  /public        │
└────────┬────────┘
         │
    ┌────┴────┐
    ▼         ▼
┌────────┐ ┌──────────┐
│Database│ │  Queue   │
│(MySQL) │ │  Worker  │
└────────┘ └──────────┘
```

### 12.2 Environment Configuration
- **`.env`**: Environment variables
- **Database**: Configurable (SQLite/MySQL/PostgreSQL)
- **Cache**: Redis/Memcached (optional)
- **Queue**: Database/Redis (configurable)
- **Storage**: Local/Cloud (S3, etc.)

---

## 13. Testing Architecture

### 13.1 Testing Framework
- **Framework**: Pest PHP
- **Test Types**:
  - **Feature Tests**: Full request/response cycle
  - **Unit Tests**: Individual component testing
- **Test Coverage**: Authentication, Profile, etc.

---

## 14. Performance Considerations

### 14.1 Optimization Strategies
- **Asset Optimization**: Vite production builds
- **Database Indexing**: UUID indexes, foreign keys
- **Caching**: Laravel cache system (configurable)
- **Queue Processing**: Async job processing
- **Image Optimization**: Proper image handling
- **Lazy Loading**: Vue.js component lazy loading

---

## 15. Scalability Considerations

### 15.1 Current Architecture
- **Monolithic**: Single codebase, single deployment
- **Database**: Single database instance
- **Session**: File-based sessions (can be Redis)

### 15.2 Future Scalability Options
- **Database Scaling**: Read replicas, sharding
- **Cache Layer**: Redis for sessions and cache
- **Queue Workers**: Multiple queue workers
- **CDN**: Static asset delivery
- **Load Balancing**: Multiple app servers
- **Microservices**: Split into services (if needed)

---

## 16. Monitoring & Logging

### 16.1 Logging
- **Laravel Logs**: `storage/logs/laravel.log`
- **Laravel Pail**: Real-time log viewing (development)

### 16.2 Error Handling
- **Exception Handling**: Laravel exception handler
- **Validation Errors**: Form request validation
- **Flash Messages**: User feedback system

---

## Conclusion

This e-commerce platform follows a modern, maintainable architecture using Laravel and Vue.js with Inertia.js. The system is designed for:

- **Maintainability**: Clear separation of concerns
- **Scalability**: Can handle growth with proper infrastructure
- **Security**: RBAC, CSRF protection, secure authentication
- **User Experience**: SPA-like experience with server-side rendering benefits
- **Developer Experience**: Modern tooling, clear structure

The architecture supports both customer-facing e-commerce functionality and comprehensive admin dashboard capabilities, making it a complete solution for online medicine/healthcare product sales.

---

**Document Version**: 1.0  
**Last Updated**: 2025  
**Maintained By**: Development Team

