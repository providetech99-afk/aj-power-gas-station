@echo off
REM Deployment Setup Script for AJ Power Gas Station
REM This script prepares your project for deployment to Vercel, Supabase, and GitHub

echo.
echo ====================================================
echo   AJ Power Gas Station - Deployment Setup
echo ====================================================
echo.

REM Check if Git is installed
where git >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Git is not installed. Please install Git from https://git-scm.com/
    pause
    exit /b 1
)

REM Check if Node.js is installed
where node >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Node.js is not installed. Please install from https://nodejs.org/
    pause
    exit /b 1
)

REM Check if PHP is installed
where php >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: PHP is not installed. Please install PHP or use XAMPP.
    pause
    exit /b 1
)

echo [1/6] Checking dependencies...
echo - Git: OK
php -v | findstr /I "PHP" >nul && echo - PHP: OK || echo - WARNING: PHP version not detected
npm -v >nul && echo - npm: OK || echo - WARNING: npm not found

echo.
echo [2/6] Initializing Git repository...
if not exist .git (
    git init
    echo - Git initialized
) else (
    echo - Git repository already exists
)

echo.
echo [3/6] Installing npm dependencies...
if not exist node_modules (
    call npm install
    echo - npm packages installed
) else (
    echo - node_modules already exists
)

echo.
echo [4/6] Building Tailwind CSS...
call npm run build >nul 2>nul || (
    echo - WARNING: Tailwind build failed (may be OK if not configured yet)
)

echo.
echo [5/6] Setting up environment file...
if not exist .env (
    copy .env.example .env
    echo - .env file created
    echo - IMPORTANT: Edit .env with your actual values
) else (
    echo - .env already exists
)

echo.
echo [6/6] Verifying project structure...
set all_good=1
if not exist "config\database.php" (
    echo - WARNING: config/database.php not found (use .env instead)
)
if not exist "admin\dashboard.php" (
    echo - ERROR: admin/dashboard.php not found
    set all_good=0
)
if not exist "cashier\pos.php" (
    echo - ERROR: cashier/pos.php not found
    set all_good=0
)

echo.
if %all_good%==1 (
    echo ====================================================
    echo   Setup Complete! Ready for Deployment
    echo ====================================================
    echo.
    echo Next steps:
    echo.
    echo 1. CONFIGURE ENVIRONMENT
    echo    - Edit .env file with your database credentials
    echo    - Or set environment variables in Vercel/hosting
    echo.
    echo 2. PUSH TO GITHUB
    echo    git add .
    echo    git commit -m "Initial commit"
    echo    git branch -M main
    echo    git remote add origin https://github.com/YOUR_USERNAME/aj-power-gas-station.git
    echo    git push -u origin main
    echo.
    echo 3. SETUP SUPABASE
    echo    - Create project at https://supabase.com
    echo    - Run migration script: scripts/migrate-to-postgres.sql
    echo.
    echo 4. DEPLOY TO VERCEL
    echo    - Go to https://vercel.com
    echo    - Import your GitHub repository
    echo    - Add environment variables
    echo    - Deploy!
    echo.
    echo For detailed instructions, see: QUICK_DEPLOY.md
    echo.
) else (
    echo ====================================================
    echo   Setup Completed With Warnings
    echo ====================================================
    echo.
    echo Please verify project structure before deploying.
    echo.
)

pause
