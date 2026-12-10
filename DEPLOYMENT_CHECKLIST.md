# Deployment Checklist

Complete this checklist before deploying to production.

## Pre-Deployment (Local)

### Code Quality
- [ ] No syntax errors in PHP files
- [ ] No console errors in JavaScript
- [ ] All CSS files compiled
- [ ] No hardcoded secrets or passwords
- [ ] `.env.example` file is up to date
- [ ] `.gitignore` includes sensitive files

### Testing
- [ ] Application runs locally without errors
- [ ] Admin login works (admin/admin123)
- [ ] Cashier login works (cashier/cashier123)
- [ ] POS transaction completes successfully
- [ ] Receipt printing works
- [ ] All main features tested
- [ ] Error handling works properly
- [ ] Database connection tested

### Documentation
- [ ] README.md is complete
- [ ] DEPLOYMENT_GUIDE.md is accurate
- [ ] QUICK_DEPLOY.md matches actual steps
- [ ] Architecture documented
- [ ] Configuration documented
- [ ] API endpoints documented

### Dependencies
- [ ] `package.json` has all npm dependencies
- [ ] `composer.json` has all PHP dependencies
- [ ] All versions are pinned (not wildcards)
- [ ] No beta/RC versions in production
- [ ] Security vulnerabilities checked (`npm audit`)

---

## GitHub Setup

- [ ] Repository created on GitHub
- [ ] `.gitignore` file present
- [ ] Initial commit pushed
- [ ] Branch protection rules enabled (optional)
- [ ] Repository is public or private as needed
- [ ] Default branch set to `main`
- [ ] README.md visible on repo page

### GitHub Secrets Added
- [ ] `VERCEL_TOKEN`
- [ ] `VERCEL_ORG_ID`
- [ ] `VERCEL_PROJECT_ID`
- [ ] `SUPABASE_DB_HOST`
- [ ] `SUPABASE_DB_USER`
- [ ] `SUPABASE_DB_PASS`
- [ ] `SUPABASE_DB_NAME`

---

## Supabase Setup

### Database
- [ ] Supabase project created
- [ ] Region selected (Asia-Singapore recommended for PH)
- [ ] PostgreSQL version compatible (12+)
- [ ] Strong password set for postgres user
- [ ] Backup enabled (Pro plan recommended)

### Schema Migration
- [ ] Schema migration script run successfully
- [ ] All tables created
- [ ] All indexes created
- [ ] All constraints created
- [ ] Default data inserted (roles, users, categories)
- [ ] Sample data inserted (optional)

### Security
- [ ] IP whitelist configured (or allow all)
- [ ] SSL certificate enforced
- [ ] Connection string copied and secured
- [ ] Database password changed from default
- [ ] No test data in production database

### Verification
- [ ] Can connect via psql CLI
- [ ] Can connect via application
- [ ] Queries execute without errors
- [ ] Database size within plan limits

---

## Vercel Deployment

### Project Configuration
- [ ] Project created in Vercel
- [ ] GitHub repository connected
- [ ] Project name set correctly
- [ ] Region selected (closest to target users)
- [ ] Framework preset set to "Other" (PHP)

### Environment Variables
- [ ] `DB_HOST` set
- [ ] `DB_USER` set
- [ ] `DB_PASS` set
- [ ] `DB_NAME` set
- [ ] `DB_PORT` set (5432 for PostgreSQL)
- [ ] `DB_TYPE` set to "pgsql"
- [ ] `APP_ENV` set to "production"
- [ ] `APP_DEBUG` set to "false"
- [ ] `TIMEZONE` set to "Asia/Manila"

### Build Configuration
- [ ] Install Command: `npm install && composer install --no-dev`
- [ ] Build Command: `npm run build`
- [ ] Output Directory: (empty)
- [ ] Watch Paths configured (if needed)

### Deployment
- [ ] Initial deployment successful
- [ ] Build logs show no errors
- [ ] All environment variables injected correctly
- [ ] No secrets exposed in logs
- [ ] Vercel URL accessible
- [ ] Health endpoint responds correctly

### Monitoring
- [ ] Vercel Analytics enabled
- [ ] Error tracking configured (optional)
- [ ] Performance monitoring enabled
- [ ] Deployment alerts configured

---

## Post-Deployment Testing

### Health Checks
- [ ] `/api/health` endpoint returns 200
- [ ] Database health status shows "connected"
- [ ] Application loads without errors
- [ ] No blank pages or 500 errors

### Functionality Testing
- [ ] Login page loads
- [ ] Admin login works
- [ ] Cashier login works
- [ ] Dashboard loads and displays data
- [ ] Can navigate between pages
- [ ] All buttons/links functional
- [ ] Forms submit without errors
- [ ] Database queries execute correctly

### Performance
- [ ] Page load time acceptable (<3 seconds)
- [ ] API responses fast (<500ms)
- [ ] No timeout errors
- [ ] Database queries optimized
- [ ] Static assets cached

### Security
- [ ] No test/sample credentials exposed
- [ ] No secrets in environment or logs
- [ ] SSL certificate valid and active
- [ ] Security headers present
- [ ] Input validation working
- [ ] Error messages generic (no stack traces)

### Core Features
- [ ] Sales transaction completes
- [ ] Receipt generates/prints
- [ ] Customer creation works
- [ ] Loyalty card issued successfully
- [ ] Points calculated correctly
- [ ] Inventory updated on sale
- [ ] Reports generate without errors
- [ ] Export to CSV works

---

## Production Configuration

### Application Settings
- [ ] Admin password changed from default
- [ ] Cashier password changed from default
- [ ] Business name updated
- [ ] Business address updated
- [ ] Contact information updated
- [ ] Tax settings configured
- [ ] Receipt settings configured
- [ ] Loyalty settings configured
- [ ] Timezone verified (Asia/Manila)

### Database
- [ ] Connection timeout set appropriately
- [ ] Connection pooling configured
- [ ] Backup schedule enabled
- [ ] Automated backups verified
- [ ] Backup retention policy set
- [ ] Database monitoring enabled
- [ ] Slow query log enabled

### Monitoring & Alerts
- [ ] Deployment notifications enabled
- [ ] Error notifications enabled
- [ ] Performance alerts configured
- [ ] Database health alerts configured
- [ ] Email notifications configured
- [ ] Uptime monitoring enabled
- [ ] Alert recipients configured

---

## Documentation & Handoff

- [ ] Admin user guide created
- [ ] Cashier user guide created
- [ ] Admin credentials documented securely
- [ ] Database credentials documented securely
- [ ] Recovery procedures documented
- [ ] Backup restore procedures documented
- [ ] Common troubleshooting documented
- [ ] Support contact information documented
- [ ] 24/7 emergency contact available

---

## Backup & Disaster Recovery

- [ ] Automated backups scheduled
- [ ] Backup storage configured
- [ ] Test restore procedure
- [ ] Disaster recovery plan documented
- [ ] RPO (Recovery Point Objective) defined
- [ ] RTO (Recovery Time Objective) defined
- [ ] Backup encryption enabled
- [ ] Off-site backup maintained

---

## Legal & Compliance

- [ ] Terms of Service reviewed
- [ ] Privacy Policy created
- [ ] Data retention policy set
- [ ] User data protection compliant
- [ ] Security audit completed (optional)
- [ ] PCI DSS requirements met (if accepting cards)
- [ ] GDPR compliance verified (if applicable)

---

## Sign-Off

| Item | Person | Date | Notes |
|------|--------|------|-------|
| Development Complete | _____ | _____ | __________ |
| Testing Complete | _____ | _____ | __________ |
| Deployment Ready | _____ | _____ | __________ |
| Production Approved | _____ | _____ | __________ |

---

## Post-Launch Monitoring (First 24 Hours)

- [ ] Monitor error logs continuously
- [ ] Check database performance
- [ ] Verify all functionality working
- [ ] Monitor user feedback
- [ ] Check server resource usage
- [ ] Verify backups are running
- [ ] Test disaster recovery (don't execute, just verify plan)
- [ ] Be prepared for quick rollback if needed

---

## Rollback Plan

If critical issues occur:

1. **Stop traffic**: Revert DNS if using custom domain
2. **Revert code**: 
   ```bash
   git revert HEAD
   git push
   # Vercel automatically redeploys
   ```
3. **Restore database** (Supabase Backups):
   - Go to Supabase Dashboard
   - Click "Backups"
   - Restore from latest good backup
   - Verify data integrity

4. **Communication**: Notify stakeholders of issue

---

**Deployment Date**: ___________

**Deployed By**: ___________

**Approver**: ___________

**Notes**: ___________________________________________________________

---

**Once all items are checked, you're ready for production! 🚀**
