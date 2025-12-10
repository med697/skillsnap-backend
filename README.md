# 🚀 SkillSnap API — Backend Documentation (Laravel)

SkillSnap is the backend API of the SkillSnap platform: smart portfolios, skills validation, work agreements, verification, and admin moderation.

---

## 📚 Table of Contents
- [Overview](#-overview)
- [Tech Stack](#️-tech-stack)
- [Project Architecture](#-project-architecture)
- [Core Features](#-core-features)
- [Authentication](#-authentication)
- [API Endpoints](#-api-endpoints)
- [Installation](#-installation)
- [Additional Documentation](#-additional-documentation)

---

## ✨ Overview

SkillSnap API provides:
- Smart portfolio builder  
- Skill validation by admin  
- Before/after project proofs  
- Work agreements (contracts)  
- User verification (CIN + live photo)  
- Full admin dashboard for moderation  

---

## ⚙️ Tech Stack
- **Laravel 10+**
- **PHP 8.2+**
- **PostgreSQL**
- **Laravel Sanctum**
- **Stripe (optional)**
- **Mail & Notifications**
- **Queues (jobs/workers)**

---

## 📁 Project Architecture

skillsnap-backend/
│
├── app/
│ ├── Models/ # Database models
│ ├── Http/
│ │ ├── Controllers/ # API controllers
│ │ └── Requests/ # Validation rules
│ ├── Services/ # Business logic
│ ├── Policies/ # Authorization
│ └── Jobs/ # Queue jobs
│
├── routes/
│ └── api.php # API routes
│
├── database/
│ ├── migrations/ # Tables
│ └── seeders/ # Seeds
│
└── docs/ # All guides & helper docs

yaml
Copy code

---

## 🧩 Core Features

### 1️⃣ Smart Portfolio Builder
- Skills (validated by admin)  
- Work samples  
- Certifications  
- Experience  
- Before/after images  
- Drag & drop ordering  

**Data Structure:**
- Portfolio  
- PortfolioSection  
- PortfolioItem  
- Media  
- BeforeAfterProject  
      
---

### 2️⃣ Skill Validation (Admin)
Flow:
1. Worker submits skill + media  
2. Appears in admin pending list  
3. Approve or reject  
4. Worker may resubmit  

---

### 3️⃣ Before/After Projects
- Before photo  
- After photo  
- Description  
- Visible on portfolio  
- Admin moderation supported  

---

### 4️⃣ Work Agreement System
Contracts between **client & worker**:

Fields:
- Job title  
- Description  
- Dates  
- Budget  
- Media  
- Signatures  
- Generated PDF  

**Status Flow:**
pending → signed → active → completed → disputed

yaml
Copy code

---

### 5️⃣ User Verification (CIN + Live Photo)

Database fields:
- cin_document_url  
- face_photo_url  
- verification_status  
- verification_note  
- verified_at  

Flow:
- Worker must verify before accepting job  
- Admin approves/rejects  

---

### 6️⃣ Admin Moderation
Admin can:
- Validate skills  
- Verify users  
- Resolve disputes  
- Ban users  
- Trust-flag users  
- Access contracts  
- Moderate media  

---

## 🔑 Authentication

Uses **Bearer tokens** with Laravel Sanctum.

Authorization: Bearer {token}

yaml
Copy code

---

## 📡 API Endpoints

### 🔒 Auth
POST /api/auth/login
POST /api/auth/register
POST /api/auth/logout
GET /api/user

yaml
Copy code

---

### 📘 Portfolio
GET /api/portfolio
POST /api/portfolio
POST /api/portfolio/reorder
POST /api/portfolio/sections
POST /api/portfolio/items
POST /api/portfolio/media
DELETE /api/portfolio/media/{id}

Public:
GET /api/portfolio/{username}

yaml
Copy code

---

### 🟦 Before / After Projects
GET /api/before-after-projects
POST /api/before-after-projects
GET /api/users/{id}/before-after-projects

yaml
Copy code

---

### 🟩 Skill Validation (Admin)
GET /api/admin/skill-validation/pending
POST /api/admin/skill-validation/{id}/validate
POST /api/admin/skill-validation/{id}/reject

yaml
Copy code

---

### 🟧 Work Agreements (Contracts)
POST /api/work-agreements
POST /api/work-agreements/{id}/accept
POST /api/work-agreements/{id}/sign
POST /api/work-agreements/{id}/complete
GET /api/my/work-agreements

Admin:
GET /api/admin/work-agreements
GET /api/admin/disputes

yaml
Copy code

---

### 🟥 Verification
**User:**
POST /api/verification/submit
GET /api/verification/status

makefile
Copy code

**Admin:**
GET /api/admin/verifications
POST /api/admin/verifications/{id}/approve

yaml
Copy code

---

### 🛡 Admin Moderation
POST /api/admin/users/{id}/ban
POST /api/admin/users/{id}/trust-flag

yaml
Copy code

---

## 🛠️ Installation

```bash
git clone https://github.com/your-repo/skillsnap-backend.git
cd skillsnap-backend

cp .env.example .env
composer install
php artisan key:generate

php artisan migrate --seed
php artisan storage:link

php artisan serve
Start workers:

bash
Copy code
php artisan queue:work
📄 Additional Documentation
Found inside /docs:

DEMO guides

Gmail setup

Email notifications

Security guide

Stripe debugging

Mermaid diagrams

Validation workflow

Verification workflow
