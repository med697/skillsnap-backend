🚀 SkillSnap API — Backend Documentation (Laravel)

SkillSnap is a full backend API built with Laravel, powering a platform that connects workers and clients through smart portfolios, verified skills, work agreements (contracts), before/after projects, and an admin moderation dashboard.

This README provides a clean overview of the architecture, features, endpoints, and development instructions.

📚 Table of Contents

✨ Overview

⚙️ Tech Stack

📁 Project Structure

🧩 Core Features

Smart Portfolio Builder

Skill Validation (Admin)

Before/After Projects

Work Agreement System

User Verification (CIN + Live Photo)

Admin Moderation

🔑 Authentication

📡 API Endpoints Summary

🛠️ Installation & Setup

📄 Additional Documentation

✨ Overview

SkillSnap API is the backend for SkillSnap, a talent and service marketplace designed for workers to:

Build interactive smart portfolios

Get skills validated by admins

Showcase before/after proofs

Receive job offers

Sign digital work agreements

Get verified through CIN + live face photo

Administrators have full moderation control over users, skills, media, disputes, and contracts.

⚙️ Tech Stack

Laravel 10+

PHP 8.2+

PostgreSQL

Laravel Sanctum (Bearer Token Auth)

Stripe (payments — optional)

Mail / Notifications

Queue Workers & Jobs

📁 Project Structure

Key folders:

skillsnap-api/
│
├── app/
│   ├── Models/               # Eloquent models
│   ├── Http/Controllers/     # API controllers
│   ├── Http/Requests/        # Validation rules
│   ├── Services/             # Core business logic
│   ├── Policies/             # Authorization
│   └── Jobs/                 # Queue jobs
│
├── routes/
│   └── api.php               # API routes
│
├── database/
│   ├── migrations/           # Database structure
│   └── seeders/              # Test seeds
│
└── docs/                     # All guides migrated here

🧩 Core Features
1️⃣ Smart Portfolio Builder

Workers create dynamic portfolios with:

Skills (with admin validation)

Work samples

Certifications

Experience

Before/after images

Drag-&-drop ordering

Live preview

Data structure:

Portfolio

PortfolioSection

PortfolioItem

Media

BeforeAfterProject

Highlights:

✔ Free-text skill names (frontend handles icons)
✔ Items can include media proofs
✔ Admins validate (approve/reject) skill proof
✔ Clients see validated skills only

2️⃣ Skill Validation (Admin)

Admins review all worker-submitted skills.

Flow:

Worker submits skill with media proof

Appears in pending admin queue

Admin approves/rejects

Worker can resubmit rejected skills

Endpoints include:

Get pending / validated / rejected requests

Validate or reject skill

Statistics for admin dashboard

3️⃣ Before/After Projects

Workers upload transformation images:

Before image

After image

Description

Clients see proof of real completed work.
Admins can moderate them.

4️⃣ Work Agreement System

A full contract system between client and worker:

Contract includes:

Job description

Start/end date

Budget

Media attachments

Signatures from both sides

Generated PDF contract

Status flow:

pending → signed → active → completed → disputed

5️⃣ User Verification (CIN + Live Photo)

Verification fields:

cin_document_url

face_photo_url

verification_status

verification_note

verified_at

Flow:

Worker tries to accept a job

If not verified → must upload CIN + live photo

Admin reviews

Approved users can accept offers

6️⃣ Admin Moderation

Admin powers:

Approve/reject verifications

Resolve disputes

Access all contracts

Ban or trust-flag users

Moderate flagged media

View validation statistics

🔑 Authentication

Used everywhere except public portfolio routes.

Authorization: Bearer {token}


Login/register flow uses Sanctum token generation.

📡 API Endpoints Summary
🔒 Auth

POST /api/auth/login

POST /api/auth/register

POST /api/auth/logout

GET /api/user

📘 Portfolio

GET /api/portfolio

POST /api/portfolio

POST /api/portfolio/reorder

POST /api/portfolio/sections

POST /api/portfolio/items

POST /api/portfolio/media

DELETE /api/portfolio/media/{id}

Public:

GET /api/portfolio/{username}

🟦 Before / After Projects

GET /api/before-after-projects

POST /api/before-after-projects

GET /api/users/{id}/before-after-projects

🟩 Skill Validation (Admin)

GET /api/admin/skill-validation/pending

POST /api/admin/skill-validation/{id}/validate

POST /api/admin/skill-validation/{id}/reject

🟧 Work Agreements (Contracts)

POST /api/work-agreements

POST /api/work-agreements/{id}/accept

POST /api/work-agreements/{id}/sign

POST /api/work-agreements/{id}/complete

GET /api/my/work-agreements

Admin:

GET /api/admin/work-agreements

GET /api/admin/disputes

🟥 Verification

User:

POST /api/verification/submit

GET /api/verification/status

Admin:

GET /api/admin/verifications

POST /api/admin/verifications/{id}/approve

🛡 Admin Moderation

POST /api/admin/users/{id}/ban

POST /api/admin/users/{id}/trust-flag

🛠️ Installation & Setup
git clone https://github.com/your-repo/skillsnap-api.git
cd skillsnap-api

cp .env.example .env
composer install

php artisan key:generate

php artisan migrate --seed
php artisan storage:link

php artisan serve


(Optional) For queues:

php artisan queue:work

📄 Additional Documentation

All extra guides were moved to /docs:

DEMO guides

Gmail setup

Email notifications

Security guide

Stripe payment debugging

Diagrams + Mermaid

Payment testing

Work Agreement flow (PDF)