#!/bin/bash
# Deployment Setup Script for AJ Power Gas Station
# This script prepares your project for deployment to Vercel, Supabase, and GitHub

echo ""
echo "===================================================="
echo "  AJ Power Gas Station - Deployment Setup"
echo "===================================================="
echo ""

# Check if Git is installed
if ! command -v git &> /dev/null; then
    echo "ERROR: Git is not installed. Please install from https://git-scm.com/"
    exit 1
fi

# Check if Node.js is installed
if ! command -v node &> /dev/null; then
    echo "ERROR: Node.js is not installed. Please install from https://nodejs.org/"
    exit 1
fi

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "ERROR: PHP is not installed."
    exit 1
fi

echo "[1/6] Checking dependencies..."
echo "- Git: OK"
php -v | grep "PHP" && echo "- PHP: OK" || echo "- WARNING: PHP version not detected"
npm -v > /dev/null && echo "- npm: OK" || echo "- WARNING: npm not found"

echo ""
echo "[2/6] Initializing Git repository..."
if [ ! -d .git ]; then
    git init
    echo "- Git initialized"
else
    echo "- Git repository already exists"
fi

echo ""
echo "[3/6] Installing npm dependencies..."
if [ ! -d node_modules ]; then
    npm install
    echo "- npm packages installed"
else
    echo "- node_modules already exists"
fi

echo ""
echo "[4/6] Building Tailwind CSS..."
npm run build 2>/dev/null || {
    echo "- WARNING: Tailwind build may need configuration"
}

echo ""
echo "[5/6] Setting up environment file..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "- .env file created"
    echo "- IMPORTANT: Edit .env with your actual values"
else
    echo "- .env already exists"
fi

echo ""
echo "[6/6] Verifying project structure..."
all_good=1

[ ! -f "admin/dashboard.php" ] && echo "- ERROR: admin/dashboard.php not found" && all_good=0
[ ! -f "cashier/pos.php" ] && echo "- ERROR: cashier/pos.php not found" && all_good=0
[ ! -f "config/database.php" ] && [ ! -f ".env.example" ] && echo "- WARNING: Database config not found" && all_good=0

echo ""
if [ $all_good -eq 1 ]; then
    echo "===================================================="
    echo "  Setup Complete! Ready for Deployment"
    echo "===================================================="
    echo ""
    echo "Next steps:"
    echo ""
    echo "1. CONFIGURE ENVIRONMENT"
    echo "   - Edit .env file with your database credentials"
    echo ""
    echo "2. PUSH TO GITHUB"
    echo "   git add ."
    echo "   git commit -m \"Initial commit\""
    echo "   git branch -M main"
    echo "   git remote add origin https://github.com/YOUR_USERNAME/aj-power-gas-station.git"
    echo "   git push -u origin main"
    echo ""
    echo "3. SETUP SUPABASE"
    echo "   - Create project at https://supabase.com"
    echo "   - Run migration script: scripts/migrate-to-postgres.sql"
    echo ""
    echo "4. DEPLOY TO VERCEL"
    echo "   - Go to https://vercel.com"
    echo "   - Import your GitHub repository"
    echo "   - Add environment variables"
    echo "   - Deploy!"
    echo ""
    echo "For detailed instructions, see: QUICK_DEPLOY.md"
    echo ""
else
    echo "===================================================="
    echo "  Setup Completed With Warnings"
    echo "===================================================="
    echo ""
    echo "Please verify project structure before deploying."
    echo ""
fi
