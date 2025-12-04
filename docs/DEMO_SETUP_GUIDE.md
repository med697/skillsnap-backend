# 🚀 Quick Demo Setup Guide

## 📋 Pre-Recording Setup (10 minutes)

### Step 1: Run Seeders (if not already done)

```bash
php artisan db:seed --class=SampleUsersSeeder
php artisan db:seed --class=PortfolioSeeder
php artisan db:seed --class=BeforeAfterProjectsSeeder
```

### Step 2: Verify Demo Accounts

You can use the existing accounts from `SampleUsersSeeder`:

#### **Client Account:**
- **Email:** `client@skillsnap.io`
- **Password:** `password123`
- **Role:** CLIENT
- **Status:** Verified ✅

#### **Worker Account:**
- **Email:** `worker@skillsnap.io`
- **Password:** `password123`
- **Role:** TRAVAILLEUR
- **Status:** Verified ✅
- **Username:** `sarahworker`

### Step 3: Verify Worker Portfolio

1. Login as `worker@skillsnap.io`
2. Check that portfolio has:
   - ✅ Validated skills (at least 2-3)
   - ✅ Before/After projects (at least 2-3)
   - ✅ Work samples
   - ✅ Profile photo

### Step 4: Create Test Job Offer (Optional)

1. Login as `client@skillsnap.io`
2. Create a job offer:
   - Title: "Kitchen Renovation"
   - Description: "Need expert help with kitchen remodeling"
   - Budget: $500-800
   - Skills: Select relevant skills
3. Save the job offer ID for reference

---

## 🎬 Ready to Record!

### Quick Account Reference:

| Role | Email | Password | Username |
|------|-------|----------|----------|
| Client | `client@skillsnap.io` | `password123` | `johnclient` |
| Worker | `worker@skillsnap.io` | `password123` | `sarahworker` |
| Admin | `admin@skillsnap.io` | `password123` | `admin` |

---

## ✅ Pre-Recording Checklist

- [ ] Both accounts can login successfully
- [ ] Worker portfolio is complete with validated skills
- [ ] Before/After projects are visible in portfolio
- [ ] Worker has profile photo
- [ ] Client can browse workers
- [ ] Job offer creation works
- [ ] Application submission works
- [ ] Work agreement flow works (test without completing payment)

---

## 🎥 Start Recording!

Follow the **DEMO_RECORDING_CHECKLIST.md** for the exact recording script.

---

## 🔧 Troubleshooting

### If portfolio is empty:
```bash
php artisan db:seed --class=PortfolioSeeder
```

### If before/after projects are missing:
```bash
php artisan db:seed --class=BeforeAfterProjectsSeeder
```

### If skills are not validated:
- Login as admin: `admin@skillsnap.io`
- Navigate to skill validation
- Validate the worker's skills manually

---

**You're all set! Good luck with your demo! 🎬**

