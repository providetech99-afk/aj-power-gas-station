# Deployment Guide - AJ Power Gas Station Management System

This guide covers deployment to Vercel, Supabase, and GitHub.

## Table of Contents
1. [GitHub Setup](#github-setup)
2. [Supabase Setup](#supabase-setup)
3. [Vercel Deployment](#vercel-deployment)
4. [Post-Deployment Steps](#post-deployment-steps)
5. [Monitoring & Maintenance](#monitoring--maintenance)

---

## GitHub Setup

### Step 1: Initialize Git Repository

```bash
cd c:\xampp\htdocs\aj-power-gas-station
git init
git config user.name "Your Name"
git config user.email "your.email@example.com"
```

### Step 2: Create .gitignore

Already created at root - covers environment files, vendor, cache, etc.

### Step 3: Create Initial Commit

```bash
git add .
git commit -m "Initial commit: AJ Power Gas Station Management System"
```

### Step 4: Push to GitHub

1. Create new repository on GitHub (https://github.com/new)
2. Name it: `aj-power-gas-station`
3. Do NOT initialize with README (we have one)

```bash
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/aj-power-gas-station.git
git push -u origin main
```

### GitHub Repository Configuration

**Add Secrets (Settings → Secrets and variables → Actions):**

```
SUPABASE_DB_HOST: your-project.db.supabase.co
SUPABASE_DB_USER: postgres
SUPABASE_DB_PASS: your_password
SUPABASE_DB_NAME: postgres
VERCEL_TOKEN: your_vercel_token
VERCEL_ORG_ID: your_org_id
VERCEL_PROJECT_ID: your_project_id
```

---

## Supabase Setup

### Step 1: Create Supabase Project

1. Go to https://supabase.com
2. Sign in with GitHub account
3. Click "New Project"
4. Configure:
   - **Name**: aj-power-gas-station
   - **Database Password**: Use strong password
   - **Region**: Select closest to your users (Asia Southeast 1 for PH)
   - **Pricing**: Free or Pro

### Step 2: Get Database Credentials

After project is created:

1. Go to **Settings → Database**
2. Copy connection string details:
   - Host: (from Connection String)
   - User: `postgres`
   - Password: (the one you set)
   - Database: `postgres`
   - Port: `5432`

### Step 3: Convert Database Schema

The project uses MySQL. Supabase uses PostgreSQL. Here's how to convert:

**Key Differences:**
- MySQL `INT AUTO_INCREMENT` → PostgreSQL `SERIAL`
- MySQL `TINYINT(1)` → PostgreSQL `BOOLEAN` or `SMALLINT`
- MySQL `ENUM` → PostgreSQL can use `ENUM` or `VARCHAR`

**Conversion Script** (create `scripts/migrate-to-postgres.sql`):

```sql
-- PostgreSQL conversion of database schema
-- Run this in Supabase SQL editor after creating the project

CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Drop existing schema if exists
DROP SCHEMA IF EXISTS public CASCADE;
CREATE SCHEMA public;

-- Auth types
CREATE TYPE user_status AS ENUM ('active', 'inactive', 'suspended');
CREATE TYPE customer_status AS ENUM ('active', 'inactive', 'blocked');
CREATE TYPE product_status AS ENUM ('active', 'inactive', 'discontinued');
CREATE TYPE fuel_status AS ENUM ('active', 'inactive');
CREATE TYPE movement_type AS ENUM ('stock_in', 'stock_out', 'adjustment', 'damaged', 'expired', 'returned', 'transfer', 'sale', 'delivery', 'loss');
CREATE TYPE sales_status AS ENUM ('completed', 'voided', 'returned', 'pending');
CREATE TYPE transaction_type AS ENUM ('regular', 'fuel', 'mixed');
CREATE TYPE item_type AS ENUM ('product', 'fuel');
CREATE TYPE loyalty_transaction_type AS ENUM ('earned', 'redeemed', 'expired', 'adjusted', 'reversed');
CREATE TYPE redemption_status AS ENUM ('pending', 'approved', 'rejected', 'completed', 'cancelled');
CREATE TYPE login_status AS ENUM ('success', 'failed');
CREATE TYPE voucher_status AS ENUM ('active', 'inactive', 'expired');
CREATE TYPE voucher_type AS ENUM ('fixed_amount', 'percentage', 'fuel_discount', 'store_discount', 'free_product');
CREATE TYPE applies_to_type AS ENUM ('all', 'products', 'fuel', 'specific_products', 'categories');
CREATE TYPE loyalty_rule_type AS ENUM ('earning', 'redemption');
CREATE TYPE loyalty_rule_applies_to AS ENUM ('all', 'products', 'fuel', 'categories');
CREATE TYPE reward_type AS ENUM ('discount_fixed', 'discount_percentage', 'free_product', 'fuel_discount');
CREATE TYPE loyalty_card_status AS ENUM ('active', 'inactive', 'blocked', 'expired');

-- Roles table
CREATE TABLE roles (
    id SERIAL PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users table
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    contact_number VARCHAR(20),
    role_id INT NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    status user_status DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_users_status ON users(status);

-- Continue with other tables...
-- (Full schema conversion provided in migration file)
```

### Step 4: Run Migration in Supabase

1. Go to Supabase Dashboard
2. Click **SQL Editor**
3. Create new query
4. Copy and paste converted schema
5. Click **Execute**

### Step 5: Insert Default Data

Run the sample data insert statements in SQL editor.

---

## Vercel Deployment

### Step 1: Connect GitHub to Vercel

1. Go to https://vercel.com
2. Sign in with GitHub account
3. Click **Add New → Project**
4. Import your GitHub repository
5. Select: `aj-power-gas-station`

### Step 2: Configure Environment Variables

In Vercel Project Settings → Environment Variables:

```
DB_HOST: your-project.db.supabase.co
DB_USER: postgres
DB_PASS: your_password
DB_NAME: postgres
DB_PORT: 5432
DB_TYPE: pgsql
APP_ENV: production
APP_DEBUG: false
TIMEZONE: Asia/Manila
```

### Step 3: Configure Build Settings

**Framework Preset**: Other

**Build Command**:
```bash
npm run build
```

**Output Directory**: (leave empty)

**Install Command**:
```bash
npm install && composer install --no-dev
```

### Step 4: Deploy

1. Click **Deploy**
2. Wait for build to complete
3. Once successful, you'll get a URL like: `https://aj-power-gas-station.vercel.app`

### Step 5: Configure Custom Domain

1. Go to **Settings → Domains**
2. Add your custom domain
3. Update DNS records with Vercel details
4. Wait for SSL certificate (usually 30 minutes)

---

## Post-Deployment Steps

### 1. Update Application Configuration

Update `config/app.php`:

```php
<?php
define('APP_URL', 'https://your-domain.com'); // Update with your Vercel domain
define('APP_ENV', 'production');
define('APP_DEBUG', false);
?>
```

### 2. Database Backups

**Weekly Automatic Backups** (Supabase):

1. Go to Supabase Dashboard
2. Settings → Backups
3. Enable automatic backups (Pro plan required)

**Manual Backup**:
```bash
pg_dump -h your-project.db.supabase.co -U postgres -d postgres > backup.sql
```

### 3. SSL/TLS Certificate

- Vercel provides automatic SSL for your Vercel domain
- For custom domains, use Vercel's managed SSL (automatic)

### 4. Database Maintenance

**Update the database config to use environment variables** in production:

```php
<?php
// config/database.php
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'aj_power_gas_station');
?>
```

---

## Monitoring & Maintenance

### 1. Monitor Vercel Deployment

- Check **Analytics** tab for performance metrics
- Monitor **Logs** for errors
- Set up alerts in Vercel dashboard

### 2. Database Monitoring (Supabase)

- Monitor **Logs** in Supabase dashboard
- Check **Database Health** → **Statistics**
- Monitor connection count and query performance

### 3. Daily Checks

```bash
# Check application logs
curl https://your-domain.com/api/health

# Monitor database connection
# Via Supabase dashboard → Logs
```

### 4. Security Updates

- Keep PHP version updated
- Regularly update Tailwind CSS
- Update dependencies: `composer update`, `npm update`

### 5. Backup Strategy

- **Daily**: Supabase automatic backups (Pro plan)
- **Weekly**: Manual backup to storage
- **Monthly**: Archive cold backup

---

## Troubleshooting

### Database Connection Issues

**Error**: "SQLSTATE[HY000]: General error: unable to connect"

**Solution**:
1. Verify Supabase credentials in environment variables
2. Check IP whitelist in Supabase (may need to add Vercel IPs)
3. Test connection: 
```bash
psql -h your-project.db.supabase.co -U postgres -d postgres
```

### Vercel Deployment Fails

**Check logs**:
```bash
vercel logs
```

**Common issues**:
- Missing environment variables
- Composer dependencies not installed
- PHP version mismatch

### Slow Performance

**Optimize**:
1. Add database indexes
2. Enable Vercel caching
3. Use CDN for static assets
4. Implement query optimization

---

## Rollback Process

If deployment has critical issues:

```bash
# Revert to previous commit
git revert HEAD
git push

# Vercel automatically redeploys from main branch
```

For database rollback:
1. Go to Supabase Backups
2. Restore from backup point
3. Test thoroughly before marking complete

---

## Production Checklist

- [ ] Environment variables set in Vercel
- [ ] Database credentials are secure
- [ ] SSL certificate active
- [ ] Database backups scheduled
- [ ] Error logging configured
- [ ] Application monitoring enabled
- [ ] Custom domain configured
- [ ] Security headers configured
- [ ] Rate limiting enabled
- [ ] Admin password changed from default
- [ ] Database sample data cleaned up (optional)
- [ ] Application tested end-to-end

---

## Support & Additional Resources

- **Vercel Docs**: https://vercel.com/docs
- **Supabase Docs**: https://supabase.com/docs
- **PHP PDO**: https://www.php.net/manual/en/book.pdo.php
- **PostgreSQL**: https://www.postgresql.org/docs/

---

**Last Updated**: December 2024
**Version**: 1.0
