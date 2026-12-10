# Architecture Diagram - AJ Power Gas Station

## System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                           END USERS                              │
├─────────────────────────────────────────────────────────────────┤
│                   Web Browser (Any Device)                        │
│            ├─ Admin Dashboard (admin/dashboard.php)             │
│            ├─ Cashier POS (cashier/pos.php)                     │
│            └─ Other Pages (admin/cashier/auth)                  │
└───────────┬───────────────────────────────────────────────────┬─┘
            │ HTTPS/HTTP                                          │
            │ (Auto HTTPS on                                      │
            │  Vercel)                                            │
            ▼                                                      ▼
    ┌──────────────────┐                            ┌──────────────────┐
    │   VERCEL CDN     │                            │   VERCEL CDN     │
    │   (Global)       │◄──────────────────────────►│   (Failover)     │
    └──────┬───────────┘                            └────────┬─────────┘
           │
           │ Routes PHP Requests
           │
           ▼
    ┌──────────────────────────────────────────────────────────┐
    │          VERCEL SERVERLESS (us-east-1, etc)              │
    ├──────────────────────────────────────────────────────────┤
    │                                                           │
    │  ┌────────────────────────────────────────────────────┐  │
    │  │            PHP Runtime (8.1+)                      │  │
    │  ├────────────────────────────────────────────────────┤  │
    │  │  ┌──────────────────────────────────────────────┐  │  │
    │  │  │      Application Routing (index.php)        │  │  │
    │  │  └──────────────────────────────────────────────┘  │  │
    │  │                     │                               │  │
    │  │       ┌─────────────┼──────────────┬────────────┐   │  │
    │  │       ▼             ▼              ▼            ▼   │  │
    │  │   ┌────────┐    ┌────────┐    ┌────────┐   ┌────────┐ │  │
    │  │   │ Admin  │    │Cashier │    │ Auth   │   │ API    │ │  │
    │  │   │ Pages  │    │ Pages  │    │        │   │Endpoints│ │  │
    │  │   └────────┘    └────────┘    └────────┘   └────────┘ │  │
    │  │       │             │              │            │      │  │
    │  │       └─────────────┴──────────────┴────────────┘      │  │
    │  │                     │                                   │  │
    │  │       ┌─────────────▼─────────────────┐               │  │
    │  │       │   Business Logic Layer        │               │  │
    │  │       │  - Sales Processing           │               │  │
    │  │       │  - Inventory Management       │               │  │
    │  │       │  - Loyalty Calculation        │               │  │
    │  │       │  - Report Generation          │               │  │
    │  │       └─────────────┬─────────────────┘               │  │
    │  │                     │                                   │  │
    │  │       ┌─────────────▼─────────────────┐               │  │
    │  │       │   Data Access Layer (PDO)     │               │  │
    │  │       │  - Query Execution            │               │  │
    │  │       │  - Transaction Management     │               │  │
    │  │       │  - Error Handling             │               │  │
    │  │       └─────────────┬─────────────────┘               │  │
    │  │                     │                                   │  │
    │  └─────────────────────┼───────────────────────────────┘  │
    │                        │                                   │
    └────────────────────────┼───────────────────────────────────┘
                             │
        ┌────────────────────┴────────────────────┐
        │                                         │
        ▼                                         ▼
    ┌────────────────────┐                ┌──────────────────────┐
    │   Supabase Auth    │                │   Supabase DB        │
    │   (Session Mgmt)   │                │   (PostgreSQL)       │
    └────────────────────┘                ├──────────────────────┤
                                          │                      │
                                          │  ┌──────────────┐    │
                                          │  │ Users        │    │
                                          │  │ Customers    │    │
                                          │  │ Products     │    │
                                          │  │ Sales        │    │
                                          │  │ Inventory    │    │
                                          │  │ Loyalty      │    │
                                          │  │ Vouchers     │    │
                                          │  │ Reports      │    │
                                          │  │ ... 20+ more │    │
                                          │  └──────────────┘    │
                                          │                      │
                                          │  Region: Singapore   │
                                          │  Backups: Enabled    │
                                          │  SSL: Automatic      │
                                          │                      │
                                          └──────────────────────┘
```

---

## Deployment Pipeline

```
┌─────────────────────────────────────────────────────────────────────┐
│                       Developer's Computer                            │
│                                                                       │
│  ├─ Make code changes                                               │
│  ├─ Test locally: php -S localhost:8000                            │
│  └─ Commit: git add . && git commit -m "..."                       │
│                                                                       │
│       $ git push origin main                                        │
│                     │                                               │
└─────────────────────┼───────────────────────────────────────────────┘
                      │
                      ▼
        ┌─────────────────────────┐
        │   GitHub Repository     │
        │   (Webhook Trigger)     │
        └────────────┬────────────┘
                     │
        ┌────────────▼────────────┐
        │   GitHub Actions        │
        │   (CI/CD Pipeline)      │
        ├────────────┬────────────┤
        │  Job: Build & Test      │
        │  - Checkout code        │
        │  - Setup PHP 8.1        │
        │  - Setup Node 18        │
        │  - Install dependencies │
        │  - Run build            │
        │  - Run tests (if any)   │
        └────────────┬────────────┘
                     │ Success
                     ▼
        ┌──────────────────────────┐
        │   Vercel Deployment      │
        │   (Auto-triggered)       │
        ├──────────────────────────┤
        │  - Build PHP app         │
        │  - Set env variables     │
        │  - Deploy to edge        │
        │  - Run health checks     │
        │  - Activate new version  │
        └────────────┬─────────────┘
                     │ Success
                     ▼
        ┌──────────────────────────┐
        │  Live Application        │
        │  https://your-app.vercel.app
        │  (Global CDN, Automatic) │
        └──────────────────────────┘
```

---

## Database Schema Overview

```
                        SYSTEM TABLES
                            │
                ┌───────────┬┴────────────┬──────────┐
                │           │            │          │
            ┌─────────┐ ┌──────────┐ ┌─────────┐ ┌──────┐
            │  Roles  │ │  Users   │ │  Login  │ │Settings
            │         │ │          │ │  Logs   │ │      │
            └─────────┘ └──────────┘ └─────────┘ └──────┘


                    AUTHENTICATION
                     │    │
            ┌────────┘    └────────┐
            │                     │
        ┌─────────────┐      ┌──────────────┐
        │   Users     │      │  Login Logs  │
        │  (ID, Pass) │      │  (History)   │
        └────┬────────┘      └──────────────┘
             │
             │ Assigned To
             │
             ▼
        ┌──────────────────────────────────────────────┐
        │          CUSTOMER MANAGEMENT                  │
        ├──────────────────────────────────────────────┤
        │                                              │
        │  ┌──────────────┐      ┌───────────────┐  │
        │  │  Customers   │◄─────┤ Loyalty Cards │  │
        │  │  (Info)      │      │  (ID/QR)      │  │
        │  └──────────────┘      └───┬───────────┘  │
        │        │                    │             │
        │        │                    ▼             │
        │        │            ┌──────────────────┐  │
        │        │            │ Loyalty Points   │  │
        │        │            │ Ledger (History) │  │
        │        │            └──────────────────┘  │
        │        │                                   │
        │        └────────────────────────────────┘  │
        │                                              │
        └──────────────────────────────────────────────┘


                      INVENTORY & SALES
                            │
                ┌───────────┬┴───────────┬──────────┐
                │           │           │          │
            ┌─────────┐ ┌────────┐ ┌──────────┐ ┌───────┐
            │Products │ │Fuel    │ │Sales     │ │Sale   │
            │         │ │Types   │ │Inventory │ │Items  │
            └─────────┘ └────────┘ └──────────┘ └───────┘


                        PROMOTIONS
                            │
                ┌───────────┬┴───────────┐
                │           │           │
            ┌─────────┐ ┌────────┐ ┌──────────┐
            │Vouchers │ │Loyalty │ │Redemptions
            │         │ │Rewards │ │          │
            └─────────┘ └────────┘ └──────────┘
```

---

## Request Flow

```
Client Request
    │
    ├─ HTTP/HTTPS
    │   (Automatically upgraded)
    │
    ▼
Vercel Global Edge Network
    │
    ├─ Cache Check (Static Assets)
    │   ├─ CSS: Cached
    │   ├─ JS: Cached
    │   └─ Images: Cached
    │
    └─ Route PHP Request
        │
        ▼
    PHP Runtime (Serverless)
        │
        ├─ Parse Request
        ├─ Route to Handler
        │
        ▼
    Application Layer (index.php)
        │
        ├─ Check Authentication
        ├─ Validate Permissions
        ├─ Route to Page/API
        │
        ▼
    Business Logic
        │
        ├─ Process Request
        ├─ Execute Queries
        │
        ▼
    Database Connection
        │
        ├─ PDO Connection
        ├─ Execute Query
        ├─ Fetch Results
        │
        ▼
    Supabase PostgreSQL
        │
        ├─ Execute SQL
        ├─ Return Data
        │
        ▼
    Application Response
        │
        ├─ Format Response
        ├─ Set Headers
        ├─ Render Output
        │
        ▼
    HTTP Response
        │
        └─ Browser Display
```

---

## Security Layers

```
┌─────────────────────────────────────────────────────────────┐
│                    SSL/TLS Layer                             │
│            (HTTPS - Automatic on Vercel)                    │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                 Input Validation Layer                       │
│    - Type checking     - Length validation                  │
│    - Range checking    - Pattern matching                   │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                 Authentication Layer                         │
│    - Login validation  - Session verification               │
│    - Password hashing  - CSRF token check                   │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                Authorization Layer                           │
│    - Role checking     - Permission validation              │
│    - Resource access   - Action authorization               │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                 Query Layer                                  │
│    - PDO Prepared     - Parameterized queries               │
│      Statements       - SQL injection prevention            │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                Output Escaping Layer                         │
│    - HTML escaping    - JSON encoding                       │
│    - URL encoding     - XSS prevention                      │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│                   Audit Logging                              │
│    - User actions     - Database changes                    │
│    - Failed attempts  - Access logs                         │
└─────────────────────────────────────────────────────────────┘
```

---

## Scaling Architecture

```
┌─────────────────────────────────────────────────────────────┐
│          Growth Phase 1: 1-10K Users (Free Tier)            │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  Vercel Free: 100GB bandwidth, unlimited deployments       │
│  Supabase Free: 500MB database, 2GB bandwidth              │
│  Cost: $0/month                                            │
│                                                              │
│  Single Region → Global Edge (Automatic Scaling)          │
│  Database: Shared PostgreSQL instance                      │
│                                                              │
└─────────────────────────────────────────────────────────────┘
                            ▼
                      Database Growth
                            │
┌─────────────────────────────────────────────────────────────┐
│          Growth Phase 2: 10K-100K Users (Pro Tier)          │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  Vercel Pro: $20/month (2TB bandwidth, priority support)   │
│  Supabase Pro: $25/month (8GB database, faster)            │
│  Cost: ~$45/month                                          │
│                                                              │
│  Multi-Region Edge                                         │
│  Dedicated Database                                        │
│  Enhanced Backups                                          │
│  Performance Monitoring                                    │
│                                                              │
└─────────────────────────────────────────────────────────────┘
                            ▼
                    Further Optimization
                            │
┌─────────────────────────────────────────────────────────────┐
│          Growth Phase 3: 100K+ Users (Enterprise)           │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  Vercel Enterprise: Custom plan                            │
│  Supabase Enterprise: Custom resources                     │
│  Add: Redis Cache, CDN, Monitoring, Analytics             │
│  Cost: Custom (typically $100-1000+/month)                │
│                                                              │
│  Multi-Region with Load Balancing                          │
│  Database Replication                                      │
│  Advanced Caching                                          │
│  24/7 Support                                              │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## Disaster Recovery

```
┌──────────────────────────────────────────────────────────────┐
│                    Current State                              │
│         (Vercel + Supabase + GitHub)                         │
└───────────────────┬──────────────────────────────────────────┘
                    │
         ┌──────────┴──────────┐
         │                     │
         ▼                     ▼
   ┌─────────────┐       ┌──────────────┐
   │   Automatic │       │   Automatic  │
   │   Backups   │       │   Backups    │
   │ (Daily)     │       │  (Hourly)    │
   │ Supabase    │       │  Supabase    │
   └─────────────┘       └──────────────┘


Disaster Scenario: Database Corruption
         │
         ▼
   ┌──────────────────────────┐
   │ 1. Identify Issue (1 min)│
   └───────────┬──────────────┘
              │
         ┌────▼─────┐
         │ 2. Alert │ (Automated)
         └────┬─────┘
              │
    ┌─────────▼──────────┐
    │ 3. Restore from    │
    │    Latest Backup   │
    │    (5-15 minutes)  │
    └─────────┬──────────┘
              │
    ┌─────────▼──────────┐
    │ 4. Verify Data     │
    │    Integrity       │
    │    (5 minutes)     │
    └─────────┬──────────┘
              │
    ┌─────────▼──────────┐
    │ 5. Resume Service  │
    │    (1 minute)      │
    └────────────────────┘


Scenario: Code Deployment Issue
         │
         ▼
   ┌──────────────────────────┐
   │ 1. GitHub detects error  │
   │    in action workflow    │
   └───────────┬──────────────┘
              │
    ┌─────────▼──────────┐
    │ 2. Deployment fails│
    │    (Automatic halt)│
    └─────────┬──────────┘
              │
    ┌─────────▼──────────┐
    │ 3. Revert to prior │
    │    working commit  │
    │    $ git revert    │
    │    $ git push      │
    └─────────┬──────────┘
              │
    ┌─────────▼──────────┐
    │ 4. Auto-redeploy   │
    │    (2-5 minutes)   │
    └─────────┬──────────┘
              │
    ┌─────────▼──────────┐
    │ 5. Service resumed │
    └────────────────────┘
```

---

## Monitoring & Alerts

```
┌─────────────────────────────────────────────────────────────┐
│                   Production Monitoring                      │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌────────────────────────────────────────────────────┐   │
│  │ Vercel Monitoring (Real-time)                      │   │
│  ├────────────────────────────────────────────────────┤   │
│  │ - Deployment status      - Build logs              │   │
│  │ - Error rates            - Response times          │   │
│  │ - Bandwidth usage        - Function invocations    │   │
│  │ - Region health          - SSL certificate status  │   │
│  └────────────────────────────────────────────────────┘   │
│                                                              │
│  ┌────────────────────────────────────────────────────┐   │
│  │ Supabase Monitoring (Dashboard)                    │   │
│  ├────────────────────────────────────────────────────┤   │
│  │ - Database connections   - Query performance       │   │
│  │ - Disk usage             - Backup status           │   │
│  │ - Replication lag        - API rate limits         │   │
│  │ - Cache hit rates        - SSL certificate status  │   │
│  └────────────────────────────────────────────────────┘   │
│                                                              │
│  ┌────────────────────────────────────────────────────┐   │
│  │ GitHub Actions Monitoring                          │   │
│  ├────────────────────────────────────────────────────┤   │
│  │ - Build status           - Test results            │   │
│  │ - Deployment logs        - Workflow runs           │   │
│  │ - Action failures        - Performance metrics     │   │
│  └────────────────────────────────────────────────────┘   │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## File Structure Mapping

```
aj-power-gas-station/
│
├── Frontend Layer
│   ├── admin/
│   │   ├── dashboard.php          (Admin dashboard)
│   │   ├── sales.php              (Sales management)
│   │   ├── inventory.php          (Inventory management)
│   │   ├── customers.php          (Customer management)
│   │   ├── loyalty-cards.php      (Loyalty program)
│   │   ├── vouchers.php           (Voucher management)
│   │   ├── users.php              (User management)
│   │   ├── settings.php           (System settings)
│   │   └── reports/               (All reports)
│   │
│   ├── cashier/
│   │   ├── dashboard.php          (Cashier home)
│   │   ├── pos.php                (Point of Sale)
│   │   ├── customers.php          (Customer lookup)
│   │   ├── loyalty-cards.php      (Card issuance)
│   │   ├── redemptions.php        (Point redemption)
│   │   └── sales-tracker.php      (Sales tracking)
│   │
│   ├── auth/
│   │   ├── login.php              (Login page)
│   │   ├── authenticate.php       (Login handler)
│   │   └── logout.php             (Logout)
│   │
│   └── assets/
│       ├── css/style.css          (Tailwind compiled)
│       └── js/main.js             (Frontend logic)
│
├── API Layer
│   └── api/
│       ├── health.php             (Health check)
│       ├── sales.php              (Sales API)
│       ├── inventory.php          (Inventory API)
│       ├── customers.php          (Customer API)
│       ├── loyalty.php            (Loyalty API)
│       ├── vouchers.php           (Voucher API)
│       └── reports.php            (Reports API)
│
├── Business Logic Layer
│   ├── config/
│   │   ├── app.php                (App config)
│   │   ├── database.php           (DB connection)
│   │   └── database.example.php   (Config template)
│   │
│   └── [Logic in .php files]
│
├── Data Access Layer
│   └── Database/
│       └── [PDO queries in .php]
│
├── Database Layer
│   └── database/
│       └── database.sql           (Schema - MySQL version)
│
├── Deployment Config
│   ├── vercel.json                (Vercel config)
│   ├── package.json               (Node.js config)
│   ├── composer.json              (PHP config)
│   ├── tailwind.config.js         (Tailwind config)
│   ├── .env.example               (Environment template)
│   ├── .gitignore                 (Git ignore rules)
│   └── .github/
│       └── workflows/
│           └── deploy.yml         (CI/CD pipeline)
│
├── Scripts
│   ├── scripts/
│   │   ├── migrate-to-postgres.sql(PostgreSQL migration)
│   │   ├── setup-deployment.sh    (Linux/Mac setup)
│   │   └── setup-deployment.bat   (Windows setup)
│   │
│   └── index.php                  (Entry point)
│
└── Documentation
    ├── README.md                  (Project overview)
    ├── QUICK_DEPLOY.md            (5-step guide)
    ├── DEPLOYMENT_GUIDE.md        (Detailed guide)
    ├── DEPLOYMENT_CHECKLIST.md    (Verification)
    ├── DEPLOYMENT_SUMMARY.md      (This summary)
    ├── FEATURES.md                (Feature list)
    ├── ARCHITECTURE_DIAGRAM.md    (This file)
    └── Other docs
```

---

## Data Flow During Transaction

```
Sales Transaction Flow:

User Input (Cashier)
    │
    ├─ Scan Product/Fuel
    ├─ Enter Quantity
    ├─ Customer Lookup
    ├─ Payment Method
    ├─ Points Redemption
    ├─ Voucher Code
    │
    ▼
POS Page (cashier/pos.php)
    │
    ├─ Client-side validation
    ├─ Format data
    ├─ Submit to API
    │
    ▼
API Endpoint (api/sales.php)
    │
    ├─ Receive JSON data
    ├─ Server-side validation
    ├─ Start database transaction
    │
    ▼
Business Logic
    │
    ├─ Calculate total
    ├─ Calculate discounts
    ├─ Calculate loyalty points
    ├─ Validate inventory
    ├─ Validate customer points
    │
    ▼
Database Queries (PDO Prepared Statements)
    │
    ├─ INSERT sales record
    ├─ INSERT sale items
    ├─ UPDATE inventory (product stock)
    ├─ UPDATE fuel inventory
    ├─ UPDATE customer loyalty points
    ├─ UPDATE voucher usage
    ├─ INSERT loyalty ledger entry
    ├─ INSERT activity log
    │
    ▼
Supabase PostgreSQL
    │
    ├─ Execute all queries in transaction
    ├─ Commit if all succeed
    ├─ Rollback if any fail
    │
    ▼
Application Response
    │
    ├─ Generate receipt data
    ├─ Return transaction number
    ├─ Return receipt details
    │
    ▼
POS Page (JavaScript)
    │
    ├─ Show success message
    ├─ Display receipt
    ├─ Trigger printer
    ├─ Clear cart
    ├─ Ready for next transaction
    │
    ▼
Database Backup
    │
    ├─ Supabase hourly backup
    ├─ Stored securely
    ├─ Restorable if needed
    │
    ▼
Activity Log
    │
    ├─ Transaction recorded
    ├─ User ID recorded
    ├─ Timestamp recorded
    ├─ IP address recorded
    ├─ Searchable in reports
    │
    ▼
Complete!
```

---

This architecture ensures:
✅ **Scalability** - Auto-scales with traffic  
✅ **Reliability** - 99.9% uptime SLA  
✅ **Security** - Multi-layer protection  
✅ **Performance** - Global CDN distribution  
✅ **Disaster Recovery** - Automatic backups  
✅ **Monitoring** - Real-time visibility  
✅ **Cost Efficiency** - Pay-as-you-go pricing  

---

**Last Updated**: December 2024  
**Version**: 1.0
