# Quick Deployment Guide - 5 Steps

Deploy your AJ Power Gas Station to production in 5 easy steps.

## 🚀 Step 1: Setup GitHub Repository (5 minutes)

```bash
cd c:\xampp\htdocs\aj-power-gas-station

# Initialize git
git init
git config user.name "Your Name"
git config user.email "your@email.com"

# Add and commit all files
git add .
git commit -m "Initial commit: AJ Power Gas Station"

# Create repository on GitHub.com (don't initialize with README)

# Push to GitHub
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/aj-power-gas-station.git
git push -u origin main
```

## 🗄️ Step 2: Setup Supabase Database (10 minutes)

### 2a. Create Project
1. Go to https://supabase.com
2. Click **New Project**
3. Fill in:
   - **Name**: aj-power-gas-station
   - **Password**: Create strong password (save this!)
   - **Region**: Singapore (closest to Philippines)
4. Wait for creation (3-5 minutes)

### 2b. Get Connection Details
1. Click **Settings → Database**
2. Copy connection string details:
   ```
   Host: [project-id].db.supabase.co
   User: postgres
   Password: [your password]
   Database: postgres
   Port: 5432
   ```

### 2c. Import Database Schema
1. Go to **SQL Editor**
2. Create new query
3. Open file: `scripts/migrate-to-postgres.sql`
4. Copy entire content and paste in SQL editor
5. Click **Execute**

**Result**: Database is now ready! ✓

## 🌐 Step 3: Deploy to Vercel (10 minutes)

### 3a. Connect Vercel to GitHub
1. Go to https://vercel.com
2. Sign in with GitHub
3. Click **Add New → Project**
4. Select your GitHub repository
5. Click **Import**

### 3b. Add Environment Variables
Vercel will show you a form. Add these:

| Key | Value |
|-----|-------|
| DB_HOST | [from Supabase] |
| DB_USER | postgres |
| DB_PASS | [your Supabase password] |
| DB_NAME | postgres |
| DB_PORT | 5432 |
| DB_TYPE | pgsql |
| APP_ENV | production |
| APP_DEBUG | false |
| TIMEZONE | Asia/Manila |

### 3c. Configure Build
Make sure these are set:
- **Build Command**: `npm run build`
- **Install Command**: `npm install && composer install --no-dev`
- **Output Directory**: Leave empty

### 3d. Deploy
Click **Deploy** and wait for completion.

**Your app will be live at**: `https://aj-power-gas-station.vercel.app`

## 🔐 Step 4: Add GitHub Secrets (5 minutes)

For automatic deployment from GitHub:

1. Go to your GitHub repo
2. **Settings → Secrets and variables → Actions**
3. Add these secrets:

```
VERCEL_TOKEN: [Get from Vercel → Account Settings → Tokens]
VERCEL_ORG_ID: [Get from Vercel → Account Settings]
VERCEL_PROJECT_ID: [Get from Vercel → Project Settings]
SUPABASE_DB_HOST: [from Supabase]
SUPABASE_DB_USER: postgres
SUPABASE_DB_PASS: [your password]
SUPABASE_DB_NAME: postgres
```

## ✅ Step 5: Verify Deployment (5 minutes)

### 5a. Test Health Endpoint
```bash
curl https://your-deployed-url.vercel.app/api/health
```

You should see:
```json
{
  "status": "healthy",
  "database": "connected",
  "environment": "production"
}
```

### 5b. Test Login
1. Go to: `https://your-deployed-url.vercel.app`
2. Login with:
   - **Username**: admin
   - **Password**: admin123

### 5c. Change Admin Password
1. After login, go to **Settings**
2. Change admin password immediately

**All done! Your app is deployed!** 🎉

---

## 🔄 Automatic Redeployment

After initial setup, every time you:
1. Push to `main` branch on GitHub
2. Vercel automatically builds and deploys
3. Status updates appear in your GitHub PR/commit

```bash
git commit -m "Update feature"
git push origin main

# Vercel automatically deploys!
```

---

## 📊 Monitor Your Deployment

### Vercel Dashboard
- Go to https://vercel.com
- Click your project
- View **Logs**, **Analytics**, **Deployments**

### Supabase Dashboard
- Go to https://supabase.com
- Click your project
- Monitor **Database Health**, **API Usage**

---

## ❌ Troubleshooting

**"Database connection failed"**
- Check environment variables in Vercel
- Verify credentials in Supabase
- Try connecting manually: `psql -h [host] -U postgres`

**"Build failed"**
- Check Vercel logs
- Verify PHP version: `php -v` (should be 8.1+)
- Ensure composer.json is present

**"Blank page"**
- Check Vercel logs for PHP errors
- Verify database connection
- Clear browser cache

---

## 🎯 Next Steps

1. **Custom Domain** (optional)
   - Go to Vercel → Settings → Domains
   - Add your domain
   - Follow DNS setup instructions

2. **Configure Backups** (recommended)
   - Supabase Pro plan includes automatic backups
   - Set backup schedule in Supabase settings

3. **Monitor Performance**
   - Set up Vercel Analytics
   - Set up Supabase monitoring alerts

---

## 📱 Testing Checklist

After deployment, test:
- [ ] Login works
- [ ] Dashboard loads
- [ ] Can create new sale
- [ ] Can add customer
- [ ] Can manage inventory
- [ ] Can process loyalty transaction
- [ ] Receipt prints/exports
- [ ] Reports generate
- [ ] User can logout

---

**Estimated Total Time**: ~35 minutes

**You're production-ready!** 🚀
