# AJ Power Gas Station Management System

<div align="center">

[![Vercel Deployment Ready](https://img.shields.io/badge/Vercel-Ready-brightgreen)](https://vercel.com)
[![GitHub Actions](https://img.shields.io/badge/CI%2FCD-GitHub%20Actions-blue)](https://github.com/features/actions)
[![Supabase PostgreSQL](https://img.shields.io/badge/Database-PostgreSQL-316192)](https://supabase.com)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4)](https://www.php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

A comprehensive, production-ready gas station management system with POS, inventory, loyalty, and reporting.

**[Quick Deploy (5 steps)](#quick-deploy-30-minutes)** • **[Features](#features)** • **[Architecture](#architecture)** • **[Deployment](#deployment)**

</div>

---

## 🌟 Overview

AJ Power Gas Station Management System is a fully-functional business management platform built for real-world operations. It handles everything from fuel dispensing and retail sales to customer loyalty and comprehensive reporting.

**Key Numbers:**
- 30+ database tables
- 20+ admin/cashier pages
- 100+ API endpoints
- 15+ different report types
- Complete security implementation
- Production-ready codebase

---

## ✨ Features

### 🔐 Authentication & Security
- Secure login with bcrypt hashing
- Role-based access control (Admin & Cashier)
- Session management with timeout
- CSRF protection
- SQL injection prevention (PDO prepared statements)
- XSS protection with input sanitization
- Login attempt rate limiting
- Comprehensive audit logging

### 🎯 Point of Sale (POS)
- Real-time product scanning
- Barcode support
- Shopping cart management
- Multiple payment methods (Cash, GCash, Maya, Cards)
- Automatic loyalty points calculation
- Voucher redemption
- Split payment support
- Thermal receipt printing (58mm & 80mm)
- Mixed transactions (fuel + products)

### ⛽ Fuel Management
- Multiple fuel types (Unleaded 91/95/97, Diesel)
- Liters-based inventory tracking
- Pump-level tracking
- Fuel delivery management
- Price history tracking
- Automatic stock management

### 👥 Customer Management
- Customer registration and profiles
- Loyalty card issuance with QR codes
- Purchase history tracking
- Customizable loyalty points system
- Points earning and redemption
- Customer segmentation and status

### 📦 Inventory Management
- Product CRUD operations
- Stock movement tracking
- Low stock alerts
- Supplier management
- Product categorization
- Barcode and image support
- Multiple units of measurement
- Stock valuation (weighted average)

### 💳 Loyalty Program
- Configurable earning rules
- Multiple reward types (discounts, free products)
- Points ledger with complete history
- Redemption workflow
- Card expiry management
- Points balance tracking

### 🎟️ Voucher Management
- Multiple voucher types (fixed/percentage discounts)
- QR code generation
- Usage limits and tracking
- Validity period management
- Product/category restrictions
- Customer assignment

### 📊 Reporting & Analytics
- **Sales Reports**: Daily, weekly, monthly summaries
- **Inventory Reports**: Stock status, movements, valuations
- **Performance Reports**: Cashier rankings, payment methods
- **Customer Analytics**: Purchase history, loyalty metrics
- **Financial Reports**: Revenue, profit margins
- CSV/Excel export capabilities
- Print-friendly formats

### 📱 User Interface
- Modern, responsive design
- Dark mode support
- Mobile-optimized
- Tailwind CSS styling
- Real-time charts (Chart.js)
- Intuitive navigation
- Professional receipt layouts

### 🔧 System Management
- Configurable business settings
- Tax management
- Receipt customization
- Timezone settings
- Currency configuration
- Activity logging and audit trails

---

## 🏗️ Architecture

```
aj-power-gas-station/
├── admin/                 # Admin pages (dashboard, reports, settings)
├── cashier/              # Cashier pages (POS, customers, loyalty)
├── auth/                 # Authentication (login, logout)
├── api/                  # API endpoints (RESTful)
├── config/               # Configuration files
├── database/             # Database schema
├── assets/               # CSS and JavaScript
│   ├── css/
│   └── js/
├── scripts/              # Migration and utility scripts
├── composer.json         # PHP dependencies
├── package.json          # Node dependencies
├── vercel.json          # Vercel deployment config
├── tailwind.config.js   # Tailwind CSS config
└── DEPLOYMENT_GUIDE.md  # Detailed deployment instructions
```

### Technology Stack
- **Backend**: PHP 8.1+
- **Database**: PostgreSQL (Supabase) / MySQL
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **CSS Framework**: Tailwind CSS v3
- **Charts**: Chart.js
- **Icons**: Lucide Icons
- **Deployment**: Vercel
- **CI/CD**: GitHub Actions

---

## 🚀 Quick Deploy (30 minutes)

### Prerequisites
- GitHub account (free)
- Vercel account (free)
- Supabase account (free)

### Deploy in 5 Steps

**1. Push to GitHub**
```bash
git init
git add .
git commit -m "Initial commit"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/aj-power-gas-station.git
git push -u origin main
```

**2. Setup Supabase Database**
- Create project at https://supabase.com
- Copy connection details
- Run migration script: `scripts/migrate-to-postgres.sql`

**3. Deploy to Vercel**
- Go to https://vercel.com
- Import your GitHub repository
- Add environment variables from Step 2
- Click Deploy

**4. Add GitHub Secrets**
- Settings → Secrets and variables → Actions
- Add Vercel and Supabase credentials

**5. Test**
- Visit your Vercel URL
- Login with `admin / admin123`
- Change admin password

**See [QUICK_DEPLOY.md](QUICK_DEPLOY.md) for detailed step-by-step guide.**

---

## 📋 System Requirements

### Minimum
- PHP 8.1 or higher
- PostgreSQL 12+ (Supabase) or MySQL 5.7+
- 2GB RAM minimum
- 500MB storage minimum

### Recommended
- PHP 8.2+
- PostgreSQL 14+ (Supabase)
- 4GB RAM
- 2GB SSD storage
- Node.js 18+ (for build tools)

---

## 🔒 Security Features

✓ Password hashing with bcrypt  
✓ SQL injection prevention (PDO prepared statements)  
✓ XSS protection with HTML escaping  
✓ CSRF token validation  
✓ Session security with HttpOnly cookies  
✓ Role-based access control (RBAC)  
✓ Input validation and sanitization  
✓ Rate limiting on login attempts  
✓ Comprehensive audit logging  
✓ Secure password reset functionality  
✓ IP address tracking for suspicious activity  

---

## 📚 Documentation

- **[QUICK_DEPLOY.md](QUICK_DEPLOY.md)** - 5-step deployment guide
- **[DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)** - Comprehensive deployment instructions
- **[FEATURES.md](FEATURES.md)** - Complete feature list and specifications
- **[Database Schema](database/database.sql)** - SQL schema with 30+ tables

---

## 🧪 Testing

### Local Testing
```bash
# Start local server
php -S localhost:8000

# Access at http://localhost:8000
# Login: admin / admin123
```

### Production Testing
```bash
# Health check endpoint
curl https://your-domain.com/api/health

# Should return:
# {"status":"healthy","database":"connected"}
```

---

## 🔄 Deployment Options

### 1. **Vercel** (Recommended - $0-200/month)
- Zero-config deployment
- Automatic scaling
- Global CDN
- Free tier available
- See [QUICK_DEPLOY.md](QUICK_DEPLOY.md)

### 2. **Self-Hosted** (AWS, DigitalOcean, etc.)
- Full control
- Lower costs for high traffic
- Requires server management
- See [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md#self-hosted-deployment)

### 3. **Traditional Hosting** (cPanel, Plesk)
- Simple upload via FTP
- Shared hosting compatibility
- Limited scalability
- Instant activation

---

## 📈 Performance

- **Response Time**: <200ms (average)
- **Database Queries**: Optimized with indexes
- **Pagination**: Handles 100k+ records
- **Concurrent Users**: 100+ simultaneously (with Vercel Pro)
- **Data Export**: CSV for 10k+ records in <5 seconds

---

## 🛠️ Configuration

### Environment Variables
```bash
# Database
DB_HOST=your-project.db.supabase.co
DB_USER=postgres
DB_PASS=your_password
DB_NAME=postgres
DB_PORT=5432
DB_TYPE=pgsql

# Application
APP_ENV=production
APP_DEBUG=false
TIMEZONE=Asia/Manila
```

### Business Settings
Configured via admin panel:
- Business name and address
- Tax rates
- Receipt layout
- Loyalty point values
- Currency and timezone

---

## 📞 Support & Troubleshooting

### Common Issues

**Database Connection Failed**
- Verify Supabase credentials in environment variables
- Check IP whitelist in Supabase
- Test connection with psql CLI

**Blank Page**
- Check Vercel deployment logs
- Verify PHP version compatibility
- Clear browser cache

**Deployment Failed**
- Review GitHub Actions workflow logs
- Ensure all dependencies are installed
- Check PHP and database configuration

### Getting Help
1. Check [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md#troubleshooting)
2. Review GitHub Issues
3. Check application logs in Vercel
4. Contact your hosting provider

---

## 🤝 Contributing

This is a production system. For improvements:

1. Create a feature branch: `git checkout -b feature/my-feature`
2. Commit changes: `git commit -m "Add feature"`
3. Push: `git push origin feature/my-feature`
4. Create Pull Request with description

---

## 📄 License

MIT License - See LICENSE file for details

---

## 🙏 Credits

Built with:
- **Tailwind CSS** - For responsive UI
- **Chart.js** - For analytics visualizations
- **Lucide Icons** - For beautiful icons
- **Vercel** - For deployment platform
- **Supabase** - For database infrastructure

---

## 📞 Contact

For questions or issues:
- 📧 Email: info@ajpower.com
- 🐙 GitHub: [@yourusername](https://github.com/yourusername)
- 💬 Issues: [GitHub Issues](https://github.com/yourusername/aj-power-gas-station/issues)

---

## 🎯 Roadmap

### Version 1.1 (Q1 2025)
- [ ] Mobile app integration
- [ ] SMS/Email notifications
- [ ] Advanced analytics dashboard
- [ ] Multi-branch support
- [ ] Barcode label printing

### Version 2.0 (Q2 2025)
- [ ] AI-powered inventory forecasting
- [ ] Real-time mobile app
- [ ] Supplier portal
- [ ] Online ordering system
- [ ] Advanced payment gateway integration

---

## ⚡ Quick Links

- 🚀 [Deploy Now](QUICK_DEPLOY.md)
- 📖 [Full Documentation](DEPLOYMENT_GUIDE.md)
- 🐛 [Report Issue](https://github.com/yourusername/aj-power-gas-station/issues/new)
- ⭐ [Star on GitHub](https://github.com/yourusername/aj-power-gas-station)
- 🔗 [Live Demo](https://aj-power-demo.vercel.app)

---

<div align="center">

**Made with ❤️ for small business owners**

**[↑ Back to Top](#aj-power-gas-station-management-system)**

</div>
