<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# 🚀 NEW SYSTEMS (2025-07-12): Work Agreements, Verification, and Admin Moderation

---

## 1. Work Agreement System

### **A. Data Model (work_agreements table)**
| Field              | Type      | Description                                  |
|--------------------|-----------|----------------------------------------------|
| id                 | int       | Primary key                                  |
| client_id          | int (FK)  | User who creates the job offer               |
| worker_id          | int (FK)  | User who receives/accepts the offer          |
| job_title          | string    | Title of the job                             |
| job_description    | text      | Detailed job description                     |
| start_date         | date      | Estimated job start date                     |
| end_date           | date      | Estimated job end date                       |
| total_price        | decimal   | Total price for the job                      |
| media_urls         | json      | Array of image/video URLs (attachments)      |
| client_signed_at   | datetime  | When client signed the contract              |
| worker_signed_at   | datetime  | When worker signed the contract              |
| status             | enum      | 'pending', 'signed', 'active', 'completed', 'disputed' |
| agreement_pdf_url  | string    | URL to generated contract PDF                |
| created_at         | timestamp | Creation timestamp                           |
| updated_at         | timestamp | Update timestamp                             |

### **B. API Endpoints**
| Method | Path                                         | Description                        |
|--------|----------------------------------------------|------------------------------------|
| POST   | /api/work-agreements                        | Client creates a job offer         |
| POST   | /api/work-agreements/{id}/accept            | Worker accepts the offer           |
| POST   | /api/work-agreements/{id}/decline           | Worker declines the offer          |
| POST   | /api/work-agreements/{id}/sign              | Both parties sign the contract     |
| POST   | /api/work-agreements/{id}/complete          | Mark agreement as completed        |
| POST   | /api/work-agreements/{id}/dispute           | Mark agreement as disputed         |
| GET    | /api/my/work-agreements                     | List agreements for current user   |
| GET    | /api/admin/work-agreements                  | Admin: list all agreements         |

#### **Request/Response Example: Create Job Offer**
```http
POST /api/work-agreements
Authorization: Bearer {client_token}
Content-Type: application/json

{
  "worker_id": 2,
  "job_title": "Fix apartment plumbing",
  "job_description": "Leaking sink in kitchen. Please fix.",
  "start_date": "2025-07-15",
  "end_date": "2025-07-16",
  "total_price": 200,
  "media_urls": ["https://example.com/sink.jpg"]
}
```
**Response:**
```json
{
  "id": 1,
  "client_id": 1,
  "worker_id": 2,
  "job_title": "Fix apartment plumbing",
  "status": "pending",
  ...
}
```

#### **Work Agreement Status Flow**
1. **pending**: Offer created, waiting for worker response
2. **signed**: Both parties have signed
3. **active**: Work in progress
4. **completed**: Both confirm job is done
5. **disputed**: Marked as disputed by either party

---

## 2. Verification System

### **A. Data Model (users table)**
| Field               | Type      | Description                                  |
|---------------------|-----------|----------------------------------------------|
| verification_status | enum      | 'not_requested', 'pending', 'rejected', 'approved' |
| verification_note   | text      | Admin feedback for rejection                 |
| cin_document_url    | string    | Uploaded CIN (ID) document                   |
| face_photo_url      | string    | Live face photo (camera only)                |
| verified_at         | datetime  | When user was verified                       |

### **B. API Endpoints**
| Method | Path                                         | Description                        |
|--------|----------------------------------------------|------------------------------------|
| POST   | /api/verification/submit                    | Upload CIN + face photo            |
| POST   | /api/verification/retry                     | Retry after rejection              |
| GET    | /api/verification/status                    | Get current user's verification status |
| GET    | /api/admin/verifications                    | Admin: list pending verifications  |
| POST   | /api/admin/verifications/{userId}/approve   | Admin approves verification        |
| POST   | /api/admin/verifications/{userId}/reject    | Admin rejects with note            |

#### **Verification Status Flow**
- **not_requested**: User never submitted verification
- **pending**: User submitted, waiting for admin review
- **rejected**: Admin rejected, user can retry
- **approved**: Admin approved, user is verified

#### **Frontend Flow**
- On first job acceptance, worker must upload CIN + live face photo
- If rejected, show admin note and allow retry
- If approved, allow job acceptance and contract signing

---

## 3. Admin Moderation & Dashboard

### **A. Endpoints**
| Method | Path                                         | Description                        |
|--------|----------------------------------------------|------------------------------------|
| GET    | /api/admin/agreements                       | List all agreements                |
| GET    | /api/admin/disputes                         | List all disputed agreements       |
| POST   | /api/admin/users/{userId}/ban               | Ban user                           |
| POST   | /api/admin/users/{userId}/trust-flag        | Trust flag user                    |
| GET    | /api/admin/verification-queue               | List all pending verifications     |

### **B. Admin Actions**
- Review and approve/reject user verifications
- View/download all contracts (PDFs)
- Intervene in disputes
- Ban or trust-flag users

---

## 4. Frontend Integration Guide

### **A. Work Agreement Flow**
1. **Client**: Fills job offer form, attaches media, submits offer
2. **Worker**: Sees offer, must upload CIN + live face photo if not verified
3. **Worker**: Accepts or declines offer
4. **Both**: Sign contract ("I agree" button, signature token handled by backend)
5. **Job**: Moves to active, both track in dashboard
6. **Completion**: Worker uploads proof, client marks as complete
7. **Dispute**: Either party can mark as disputed

#### **Frontend Tips**
- Always check `verification_status` before allowing job acceptance
- Show contract preview before signing
- Use status field to drive UI (pending, signed, active, completed, disputed)
- Show download link for agreement PDF if available

### **B. Verification Flow**
- On first job acceptance, prompt for CIN + live face photo
- Show status: pending, rejected (with note), or approved
- Allow retry if rejected
- Block job acceptance if not approved

### **C. Admin Dashboard**
- Show verification queue with user info, CIN, face photo, and approve/reject actions
- Show all agreements, filter by status (pending, signed, active, completed, disputed)
- Show dispute center for admin intervention
- Ban/trust-flag actions on user profiles

### **D. Error Handling & UX**
- Show clear error messages for verification failures, contract issues, or bans
- Use status badges for agreement and verification states
- Provide contract preview and download for all agreements
- For signature, backend handles signature_token; frontend just shows "I agree" and passes confirmation

---

## 5. Summary of All Changes for Frontend Developers
- **users table**: Only use `verification_status` for verification logic
- **work_agreements**: New table and endpoints for job offers and contracts
- **Verification endpoints**: Submit, retry, status, admin approve/reject
- **Admin endpoints**: Agreements, disputes, ban/trust flag, verification queue
- **All endpoints documented above**
- **Frontend must enforce verification before job acceptance**
- **Show contract preview and require explicit agreement before signing**
- **Handle all new statuses in UI (agreement, verification, ban)**

---

# Skillsnap API Documentation

---

## 📦 Features Index

- [Smart Portfolio Builder](#smart-portfolio-builder)
- [Changelog](#changelog)
- (Add more features here as you build them)

---

# 🚀 Smart Portfolio Builder (Flagship Feature) - NEW LOGIC

## 📋 **New Portfolio Logic Overview**

### **1. Skills Management (Admin-Controlled)**
- **Worker adds skill** → Uploads portfolio item with media proof
- **Admin reviews** → Sees skill request + media proof uploads
- **Admin validates** → Approves or rejects skill with notes
- **Clients see** → "Furniture Repair – Validated Skill ✅" (no random proof shown)

### **2. Before & After Projects (Client-Facing)**
- **Worker uploads** → Before/After images for client proof
- **Clients see** → Quality proof through transformation images
- **Public display** → Before/After projects visible to all clients

## 1. Data Models & Attribute Types

### **User**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| name        | string  | User's name                |
| email       | string  | User's email               |
| username    | string  | Unique username (for URL)  |
| phone       | string  | User's phone number        |
| bio         | text    | User's biography/description|
| city        | string  | User's city                |
| role        | enum    | TRAVAILLEUR, CLIENT, ADMIN |
| main_skill  | string  | Primary skill              |
| quality_score| float   | Quality rating             |
| quality_feedback| string| Quality feedback           |
| is_verified | bool    | Verification status        |
| banned      | bool    | Ban status                 |
| ban_reason  | string  | Reason for ban             |
| profile_photo| string  | Profile photo URL          |

### **Portfolio**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| user_id     | int     | Belongs to User            |
| public_url  | string  | Public profile URL         |
| created_at  | string  | Timestamp                  |
| updated_at  | string  | Timestamp                  |

### **PortfolioSection**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| portfolio_id| int     | Belongs to Portfolio       |
| type        | enum    | SKILLS, WORK_SAMPLES, CERTIFICATIONS, EXPERIENCE |
| order       | int     | For drag & drop ordering   |
| title       | string  | Section title (optional)   |
| created_at  | string  | Timestamp                  |
| updated_at  | string  | Timestamp                  |

### **PortfolioItem**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| section_id  | int     | Belongs to Section         |
| title       | string  | Title of item              |
| description | string  | Description/details        |
| order       | int     | For drag & drop ordering   |
| skill       | string  | Name of the skill (free text, icon handled by frontend) |
| has_proof   | bool    | True if media attached (admin-only) |
| skill_validated | bool  | Admin validated skill      |
| skill_validated_at | timestamp | When skill was validated |
| validated_by | string  | Admin who validated        |
| validation_notes | text | Admin validation notes     |
| created_at  | string  | Timestamp                  |
| updated_at  | string  | Timestamp                  |

### **BeforeAfterProject**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| user_id     | int     | Belongs to User            |
| before_image_path | string | Before image storage path |
| after_image_path | string | After image storage path  |
| description | text    | Project description        |
| created_at  | string  | Timestamp                  |
| updated_at  | string  | Timestamp                  |

### **Media**
| Attribute   | Type    | Description                |
|-------------|---------|----------------------------|
| id          | int     | Primary key                |
| item_id     | int     | Belongs to PortfolioItem   |
| type        | enum    | IMAGE, VIDEO, AUDIO, PDF   |
| url         | string  | File URL                   |
| created_at  | string  | Timestamp                  |
| updated_at  | string  | Timestamp                  |

---

## 2. Relationships
- **User** 1:1 **Portfolio**
- **User** 1:N **BeforeAfterProject**
- **Portfolio** 1:N **PortfolioSection**
- **PortfolioSection** 1:N **PortfolioItem**
- **PortfolioItem** 1:N **Media** (Admin-only)

---

## 3. API Endpoints

### **Authenticated (Bearer token required)**
| Method | Path                                 | Description                        |
|--------|--------------------------------------|------------------------------------|
| GET    | /api/portfolio                       | Get your portfolio (all data)      |
| GET    | /api/workers/{userId}/portfolio     | Get specific worker's portfolio (admin can see all, others see non-banned only) |
| POST   | /api/portfolio                       | Create/update your portfolio       |
| POST   | /api/portfolio/reorder               | Reorder sections/items             |
| POST   | /api/portfolio/sections              | Add section                        |
| PUT    | /api/portfolio/sections/{id}         | Update section                     |
| DELETE | /api/portfolio/sections/{id}         | Delete section                     |
| POST   | /api/portfolio/items                 | Add item to section                |
| PUT    | /api/portfolio/items/{id}            | Update item                        |
| DELETE | /api/portfolio/items/{id}            | Delete item                        |
| POST   | /api/portfolio/items/{id}/resubmit  | Resubmit rejected skill for validation |
| GET    | /api/portfolio/rejected-skills      | Get worker's rejected skills (for resubmission) |
| POST   | /api/portfolio/media                 | Upload/attach media (file upload)  |
| DELETE | /api/portfolio/media/{id}            | Delete media                       |
| GET    | /api/portfolio-live-preview          | Get live preview of your portfolio |
| GET    | /api/workers-with-portfolios         | Get all workers with portfolios (excludes banned workers) |
| GET    | /api/user                           | Get current user profile           |
| PUT    | /api/user                           | Update current user profile        |

### **Before/After Projects**
| Method | Path                                 | Description                        |
|--------|--------------------------------------|------------------------------------|
| GET    | /api/before-after-projects           | Get user's before/after projects   |
| POST   | /api/before-after-projects           | Create before/after project        |
| GET    | /api/before-after-projects/{id}      | Get specific project               |
| PUT    | /api/before-after-projects/{id}      | Update project                     |
| DELETE | /api/before-after-projects/{id}      | Delete project                     |
| GET    | /api/users/{userId}/before-after-projects | Get user's public projects (excludes banned workers) |

### **Admin Skill Validation**
| Method | Path                                 | Description                        |
|--------|--------------------------------------|------------------------------------|
| GET    | /api/admin/skill-validation/pending  | Get pending validation requests (not yet reviewed) |
| GET    | /api/admin/skill-validation/validated| Get validated skills               |
| GET    | /api/admin/skill-validation/rejected | Get rejected skills (with admin notes) |
| GET    | /api/admin/skill-validation/statistics | Get validation statistics      |
| POST   | /api/admin/skill-validation/{id}/validate | Validate skill                |
| POST   | /api/admin/skill-validation/{id}/reject | Reject skill validation (notes required) |

### **Public**
| Method | Path                                 | Description                        |
|--------|--------------------------------------|------------------------------------|
| GET    | /api/portfolio/{username}            | Public portfolio by username (excludes banned workers) |

---

## 4. Request/Response Examples

### **A. Add Portfolio Item**
```http
POST /api/portfolio/items
Authorization: Bearer {token}
Content-Type: application/json

{
  "section_id": 1,
  "title": "React Development",
  "description": "Built several SPAs with React",
  "order": 1,
  "skill": "React", // Free text, icon handled by frontend
  "has_proof": false
}
```
**Response:**
```json
{
  "id": 1,
  "section_id": 1,
  "title": "React Development",
  "description": "Built several SPAs with React",
  "order": 1,
  "skill": "React",
  "has_proof": false,
  "created_at": "2025-07-11T00:00:00.000000Z",
  "updated_at": "2025-07-11T00:00:00.000000Z"
}
```

### **B. Get Workers with Portfolios (Comprehensive Data)**
```http
GET /api/workers-with-portfolios
Authorization: Bearer {token}
```

**Response:**
```json
{
  "workers": [
    {
      // Basic worker information
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "username": "johndoe",
      "city": "New York",
      "role": "TRAVAILLEUR",
      "main_skill": "Web Development",
      "quality_score": 4.5,
      "quality_feedback": "Excellent work",
      "is_verified": true,
      "banned": false,
      "ban_reason": null,
      "profile_photo_url": "https://example.com/photos/john.jpg",
      "public_url": "https://skillsnap.io/johndoe",
      "phone": "+1234567890",
      "bio": "Experienced web developer with 5+ years in React and Laravel development.",
      
      // Complete portfolio data with sections and items
      "portfolio": {
        "id": 1,
        "user_id": 1,
        "public_url": "johndoe",
        "created_at": "2025-07-10T00:00:00.000000Z",
        "updated_at": "2025-07-10T00:00:00.000000Z",
        "sections": [
          {
            "id": 1,
            "portfolio_id": 1,
            "type": "SKILLS",
            "order": 1,
            "title": "My Skills",
            "created_at": "2025-07-10T00:00:00.000000Z",
            "updated_at": "2025-07-10T00:00:00.000000Z",
            "items": [
              {
                "id": 1,
                "section_id": 1,
                "title": "React Development",
                "description": "Built several SPAs with React",
                "order": 1,
                "skill": "React",
                "has_proof": true,
                "is_flagged": false,
                "flag_reason": null,
                "flagged_by": null,
                "flagged_at": null,
                "admin_reviewed": false,
                "admin_review_notes": null,
                "admin_reviewed_at": null,
                "created_at": "2025-07-10T00:00:00.000000Z",
                "updated_at": "2025-07-10T00:00:00.000000Z",
                "media": [
                  {
                    "id": 1,
                    "item_id": 1,
                    "type": "IMAGE",
                    "url": "https://example.com/media/react-project.jpg",
                    "is_flagged": false,
                    "flag_reason": null,
                    "flagged_by": null,
                    "flagged_at": null,
                    "admin_reviewed": false,
                    "admin_review_notes": null,
                    "admin_reviewed_at": null,
                    "created_at": "2025-07-10T00:00:00.000000Z",
                    "updated_at": "2025-07-10T00:00:00.000000Z"
                  }
                ]
              }
            ]
          }
        ]
      },
      
      // Comprehensive statistics and analytics
      "statistics": {
        "portfolio": {
          "total_sections": 3,
          "total_items": 15,
          "total_media": 8,
          "items_with_proof": 12,
          "flagged_items": 0,
          "flagged_media": 0,
          "skills_covered": ["React", "Laravel", "Vue.js", "MySQL"],
          "skills_count": 4
        },
        "reviews": {
          "average_rating": 4.7,
          "total_reviews": 25,
          "rating_distribution": {
            "1": 0,
            "2": 1,
            "3": 2,
            "4": 8,
            "5": 14
          }
        },
        "interactions": {
          "total_interactions": 45,
          "interaction_types": {
            "MESSAGE": 30,
            "PROJECT_REQUEST": 15
          }
        },
        "projects_count": 12,
        "total_reviews_received": 25,
        "total_reviews_given": 8,
        "total_interactions_as_worker": 45,
        "total_interactions_as_client": 5
      },
      
      // Related data arrays
      "projects": [
        {
          "id": 1,
          "title": "E-commerce Website",
          "description": "Built a full-stack e-commerce platform",
          "status": "COMPLETED",
          "budget": 5000,
          "created_at": "2025-07-10T00:00:00.000000Z",
          "updated_at": "2025-07-10T00:00:00.000000Z"
        }
      ],
      
      "reviews_received": [
        {
          "id": 1,
          "client_id": 2,
          "rating": 5,
          "comment": "Excellent work, highly recommended!",
          "created_at": "2025-07-10T00:00:00.000000Z",
          "updated_at": "2025-07-10T00:00:00.000000Z"
        }
      ],
      
      "interactions_as_worker": [
        {
          "id": 1,
          "client_id": 2,
          "type": "MESSAGE",
          "created_at": "2025-07-10T00:00:00.000000Z",
          "updated_at": "2025-07-10T00:00:00.000000Z"
        }
      ],
      
      "created_at": "2025-07-10T00:00:00.000000Z",
      "updated_at": "2025-07-10T00:00:00.000000Z"
    }
  ]
}
```

**Key Features of this Endpoint:**
- **Complete Worker Profiles**: All user data including verification status, quality scores, and profile photos
- **Full Portfolio Data**: Complete sections, items, and media with all metadata
- **Flagging System**: All flagging and admin review data for content moderation
- **Analytics**: Comprehensive statistics for portfolio, reviews, and interactions
- **Related Data**: Projects, reviews, and interaction history
- **Performance Optimized**: Uses eager loading to minimize database queries
- **Skills Analysis**: Automatic calculation of skills covered and proof statistics

### **C. Create Before/After Project**
```http
POST /api/before-after-projects
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "before_image": [file],
  "after_image": [file],
  "description": "Complete furniture restoration project"
}
```
**Response:**
```json
{
  "id": 1,
  "user_id": 1,
  "before_image_url": "https://example.com/storage/before_after_projects/before.jpg",
  "after_image_url": "https://example.com/storage/before_after_projects/after.jpg",
  "description": "Complete furniture restoration project",
  "created_at": "2025-07-11T22:48:47.000000Z",
  "updated_at": "2025-07-11T22:48:47.000000Z"
}
```

### **D. Admin Validate Skill**
```http
POST /api/admin/skill-validation/1/validate
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "validation_notes": "Excellent work quality, skill validated"
}
```
**Response:**
```json
{
  "message": "Skill validated successfully",
  "item": {
    "id": 1,
    "title": "Furniture Repair",
    "skill": "Furniture Repair",
    "skill_validated": true,
    "skill_validated_at": "2025-07-11T22:48:47.000000Z",
    "validated_by": "Admin User",
    "validation_notes": "Excellent work quality, skill validated",
    "user": {
      "id": 1,
      "name": "John Doe"
    }
  }
}
```

### **E. Admin Reject Skill**
```http
POST /api/admin/skill-validation/1/reject
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "validation_notes": "Insufficient proof provided, please upload better quality images"
}
```
**Response:**
```json
{
  "message": "Skill validation rejected",
  "item": {
    "id": 1,
    "title": "Furniture Repair",
    "skill": "Furniture Repair",
    "skill_validated": false,
    "skill_validated_at": "2025-07-11T22:48:47.000000Z",
    "validated_by": "Admin User",
    "validation_notes": "Insufficient proof provided, please upload better quality images",
    "user": {
      "id": 1,
      "name": "John Doe"
    }
  }
}
```

### **F. Get Rejected Skills**
```http
GET /api/admin/skill-validation/rejected
Authorization: Bearer {admin_token}
```
**Response:**
```json
{
  "rejected_skills": [
    {
      "id": 1,
      "title": "Furniture Repair",
      "description": "Expert furniture restoration",
      "skill": "Furniture Repair",
      "skill_validated": false,
      "skill_validated_at": "2025-07-11T22:48:47.000000Z",
      "validated_by": "Admin User",
      "validation_notes": "Insufficient proof provided",
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      }
    }
  ]
}
```

### **G. Resubmit Rejected Skill**
```http
POST /api/portfolio/items/1/resubmit
Authorization: Bearer {worker_token}
```
**Response:**
```json
{
  "message": "Skill resubmitted successfully",
  "item": {
    "id": 1,
    "title": "Furniture Repair",
    "skill": "Furniture Repair",
    "skill_validated": false,
    "has_proof": true,
    "created_at": "2025-07-11T22:48:47.000000Z",
    "updated_at": "2025-07-11T22:48:47.000000Z"
  }
}
```

### **H. Get Worker's Rejected Skills**
```http
GET /api/portfolio/rejected-skills
Authorization: Bearer {worker_token}
```
**Response:**
```json
{
  "rejected_skills": [
    {
      "id": 1,
      "title": "Furniture Repair",
      "description": "Expert furniture restoration",
      "skill": "Furniture Repair",
      "skill_validated": false,
      "skill_validated_at": "2025-07-11T22:48:47.000000Z",
      "validated_by": "Admin User",
      "validation_notes": "Photos too blurry, please provide clearer images",
      "has_proof": true,
      "section": {
        "id": 1,
        "title": "My Skills",
        "type": "SKILLS"
      },
      "media_count": 2,
      "created_at": "2025-07-11T22:48:47.000000Z",
      "updated_at": "2025-07-11T22:48:47.000000Z"
    }
  ]
}
```

### **I. Get Specific Worker's Portfolio**
```http
GET /api/workers/1/portfolio
Authorization: Bearer {token}
```
**Response (Admin):**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "username": "johndoe",
    "email": "john@example.com",
    "city": "New York",
    "role": "TRAVAILLEUR",
    "main_skill": "Web Development",
    "quality_score": 4.5,
    "quality_feedback": "Excellent work",
    "is_verified": true,
    "banned": false,
    "ban_reason": null,
    "profile_photo_url": "https://example.com/photos/john.jpg",
    "public_url": "https://skillsnap.io/johndoe",
    "phone": "+1234567890",
    "bio": "Experienced web developer with 5+ years in React and Laravel development.",
    "created_at": "2025-07-10T00:00:00.000000Z",
    "updated_at": "2025-07-10T00:00:00.000000Z"
  },
  "portfolio": {
    "id": 1,
    "user_id": 1,
    "public_url": "johndoe",
    "created_at": "2025-07-10T00:00:00.000000Z",
    "updated_at": "2025-07-10T00:00:00.000000Z",
    "sections": [
      {
        "id": 1,
        "portfolio_id": 1,
        "type": "SKILLS",
        "order": 1,
        "title": "My Skills",
        "created_at": "2025-07-10T00:00:00.000000Z",
        "updated_at": "2025-07-10T00:00:00.000000Z",
        "items": [
          {
            "id": 1,
            "section_id": 1,
            "title": "React Development",
            "description": "Built several SPAs with React",
            "order": 1,
            "skill": "React",
            "has_proof": true,
            "skill_validated": true,
            "skill_validated_at": "2025-07-11T22:48:47.000000Z",
            "validated_by": "Admin User",
            "validation_notes": "Excellent work quality",
            "created_at": "2025-07-10T00:00:00.000000Z",
            "updated_at": "2025-07-10T00:00:00.000000Z",
            "media": [
              {
                "id": 1,
                "item_id": 1,
                "url": "https://example.com/media/react-project.jpg",
                "type": "IMAGE",
                "created_at": "2025-07-10T00:00:00.000000Z",
                "updated_at": "2025-07-10T00:00:00.000000Z"
              }
            ]
          }
        ]
      }
    ]
  },
  "statistics": {
    "total_sections": 3,
    "total_items": 15,
    "total_media": 8,
    "items_with_proof": 12,
    "validated_skills": 10,
    "pending_validation": 3,
    "skills_covered": ["React", "Laravel", "Vue.js"],
    "skills_count": 3
  }
}
```

**Response (Non-Admin):**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "username": "johndoe",
    "email": "john@example.com",
    "city": "New York",
    "role": "TRAVAILLEUR",
    "main_skill": "Web Development",
    "quality_score": 4.5,
    "quality_feedback": "Excellent work",
    "is_verified": true,
    "banned": false,
    "ban_reason": null,
    "profile_photo_url": "https://example.com/photos/john.jpg",
    "public_url": "https://skillsnap.io/johndoe",
    "phone": "+1234567890",
    "bio": "Experienced web developer with 5+ years in React and Laravel development.",
    "created_at": "2025-07-10T00:00:00.000000Z",
    "updated_at": "2025-07-10T00:00:00.000000Z"
  },
  "portfolio": {
    "id": 1,
    "user_id": 1,
    "public_url": "johndoe",
    "created_at": "2025-07-10T00:00:00.000000Z",
    "updated_at": "2025-07-10T00:00:00.000000Z",
    "sections": [
      {
        "id": 1,
        "portfolio_id": 1,
        "type": "SKILLS",
        "order": 1,
        "title": "My Skills",
        "created_at": "2025-07-10T00:00:00.000000Z",
        "updated_at": "2025-07-10T00:00:00.000000Z",
        "items": [
          {
            "id": 1,
            "section_id": 1,
            "title": "React Development",
            "description": "Built several SPAs with React",
            "order": 1,
            "skill": "React",
            "has_proof": true,
            "skill_validated": true,
            "skill_validated_at": "2025-07-11T22:48:47.000000Z",
            "validated_by": "Admin User",
            "validation_notes": "Excellent work quality",
            "created_at": "2025-07-10T00:00:00.000000Z",
            "updated_at": "2025-07-10T00:00:00.000000Z"
            // Note: Media is not included for non-admin users
          }
        ]
      }
    ]
  }
  // Note: Statistics are not included for non-admin users
}
```

**Error Responses:**
- `404 User not found` - User doesn't exist
- `400 User is not a worker` - User exists but is not a TRAVAILLEUR
- `404 Worker not found` - Worker is banned (for non-admin users)
- `404 Portfolio not found` - Worker doesn't have a portfolio

---

## 5. Skill Validation Logic

### **How Skill Validation Works:**

1. **Worker submits skill**: Creates portfolio item with `has_proof = true` and uploads media
2. **Pending status**: Item appears in `/admin/skill-validation/pending` (not yet reviewed)
3. **Admin reviews**: Admin validates or rejects with required notes
4. **After review**: Item disappears from pending list and appears in either:
   - `/admin/skill-validation/validated` (if approved)
   - `/admin/skill-validation/rejected` (if rejected)

### **Key Logic Changes:**
- **Pending items**: `has_proof = true` AND `skill_validated = false` AND `validated_by = null`
- **Validated items**: `skill_validated = true` (regardless of `validated_by`)
- **Rejected items**: `skill_validated = false` AND `validated_by IS NOT NULL`
- **Validation notes**: Required for rejection, optional for validation
- **No duplicates**: Once reviewed, items never appear in pending list again
- **Client visibility**: Only validated skills and pending skills shown to clients (rejected skills hidden)
- **Resubmission**: Workers can resubmit rejected skills to try again

---

## 6. Skill Resubmission Workflow

### **How Skill Resubmission Works:**

1. **Worker gets rejected**: Admin rejects skill with notes (e.g., "Photos too blurry")
2. **Skill hidden from clients**: Rejected skills don't appear in portfolio displays
3. **Worker sees rejection**: Worker can see rejection reason in their portfolio
4. **Worker improves**: Worker uploads better proof or fixes issues
5. **Worker resubmits**: Uses `/api/portfolio/items/{id}/resubmit` endpoint
6. **Skill reappears**: Item shows up again in admin pending list
7. **Admin reviews again**: Admin can approve or reject the improved submission

### **Frontend Implementation:**
```javascript
// Get rejected skills for worker dashboard
const getRejectedSkills = async () => {
  try {
    const response = await api.get('/portfolio/rejected-skills');
    return response.data.rejected_skills;
  } catch (error) {
    showError('Failed to load rejected skills');
    return [];
  }
};

// Show rejected skills list
const RejectedSkillsList = () => {
  const [rejectedSkills, setRejectedSkills] = useState([]);
  
  useEffect(() => {
    const loadRejectedSkills = async () => {
      const skills = await getRejectedSkills();
      setRejectedSkills(skills);
    };
    loadRejectedSkills();
  }, []);

  return (
    <div className="rejected-skills-dashboard">
      <h3>Skills Needing Improvement</h3>
      {rejectedSkills.map(skill => (
        <div key={skill.id} className="rejected-skill-card">
          <h4>{skill.title}</h4>
          <p><strong>Skill:</strong> {skill.skill}</p>
          <p><strong>Rejection Reason:</strong> {skill.validation_notes}</p>
          <p><strong>Rejected by:</strong> {skill.validated_by}</p>
          <p><strong>Date:</strong> {new Date(skill.skill_validated_at).toLocaleDateString()}</p>
          <button onClick={() => resubmitSkill(skill.id)}>
            Resubmit with Better Proof
          </button>
        </div>
      ))}
    </div>
  );
};

// Show resubmit button for rejected skills in portfolio
const SkillItem = ({ item }) => (
  <div>
    {item.skill_validated === false && item.validated_by && (
      <div className="rejected-skill">
        <span className="rejected-badge">❌ Rejected</span>
        <p>Reason: {item.validation_notes}</p>
        <button onClick={() => resubmitSkill(item.id)}>
          Resubmit with Better Proof
        </button>
      </div>
    )}
  </div>
);

// Resubmit function
const resubmitSkill = async (itemId) => {
  try {
    await api.post(`/portfolio/items/${itemId}/resubmit`);
    showSuccess('Skill resubmitted successfully');
    // Refresh portfolio data and rejected skills list
  } catch (error) {
    showError('Failed to resubmit skill');
  }
};

// Get specific worker's portfolio
const getWorkerPortfolio = async (userId) => {
  try {
    const response = await api.get(`/workers/${userId}/portfolio`);
    return response.data;
  } catch (error) {
    if (error.response?.status === 404) {
      showError('Worker or portfolio not found');
    } else if (error.response?.status === 400) {
      showError('User is not a worker');
    } else {
      showError('Failed to load worker portfolio');
    }
    return null;
  }
};

// Worker portfolio component
const WorkerPortfolio = ({ userId }) => {
  const [portfolioData, setPortfolioData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const loadPortfolio = async () => {
      setLoading(true);
      const data = await getWorkerPortfolio(userId);
      if (data) {
        setPortfolioData(data);
      } else {
        setError('Failed to load portfolio');
      }
      setLoading(false);
    };
    loadPortfolio();
  }, [userId]);

  if (loading) return <div>Loading portfolio...</div>;
  if (error) return <div className="error">{error}</div>;
  if (!portfolioData) return <div>Portfolio not found</div>;

  return (
    <div className="worker-portfolio">
      <div className="worker-info">
        <h2>{portfolioData.user.name}</h2>
        <p><strong>Username:</strong> @{portfolioData.user.username}</p>
        <p><strong>Location:</strong> {portfolioData.user.city}</p>
        <p><strong>Main Skill:</strong> {portfolioData.user.main_skill}</p>
        <p><strong>Quality Score:</strong> {portfolioData.user.quality_score}/5</p>
        {portfolioData.user.is_verified && (
          <span className="verified-badge">✓ Verified</span>
        )}
        {portfolioData.user.banned && (
          <span className="banned-badge">🚫 Banned</span>
        )}
      </div>

      <div className="portfolio-sections">
        {portfolioData.portfolio.sections.map(section => (
          <div key={section.id} className="portfolio-section">
            <h3>{section.title}</h3>
            <div className="portfolio-items">
              {section.items.map(item => (
                <div key={item.id} className="portfolio-item">
                  <h4>{item.title}</h4>
                  <p>{item.description}</p>
                  <span className="skill-tag">{item.skill}</span>
                  {item.skill_validated && (
                    <span className="validated-badge">✓ Validated</span>
                  )}
                  {item.skill_validated === false && item.validated_by && (
                    <span className="rejected-badge">❌ Rejected</span>
                  )}
                  {item.has_proof && (
                    <span className="proof-badge">📎 Has Proof</span>
                  )}
                </div>
              ))}
            </div>
          </div>
        ))}
      </div>

      {/* Show statistics for admin users */}
      {portfolioData.statistics && (
        <div className="portfolio-statistics">
          <h3>Portfolio Statistics</h3>
          <div className="stats-grid">
            <div className="stat-item">
              <span className="stat-number">{portfolioData.statistics.total_items}</span>
              <span className="stat-label">Total Items</span>
            </div>
            <div className="stat-item">
              <span className="stat-number">{portfolioData.statistics.validated_skills}</span>
              <span className="stat-label">Validated Skills</span>
            </div>
            <div className="stat-item">
              <span className="stat-number">{portfolioData.statistics.pending_validation}</span>
              <span className="stat-label">Pending Validation</span>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

// Admin worker management component
const AdminWorkerManagement = () => {
  const [workers, setWorkers] = useState([]);
  const [selectedWorker, setSelectedWorker] = useState(null);

  const viewWorkerPortfolio = async (userId) => {
    const portfolioData = await getWorkerPortfolio(userId);
    if (portfolioData) {
      setSelectedWorker(portfolioData);
    }
  };

  return (
    <div className="admin-worker-management">
      <div className="workers-list">
        {workers.map(worker => (
          <div key={worker.id} className="worker-card">
            <h4>{worker.name}</h4>
            <p>@{worker.username}</p>
            <button onClick={() => viewWorkerPortfolio(worker.id)}>
              View Portfolio
            </button>
          </div>
        ))}
      </div>

      {selectedWorker && (
        <div className="selected-worker-portfolio">
          <WorkerPortfolio userId={selectedWorker.user.id} />
        </div>
      )}
    </div>
  );
};

---

## 7. User Ban System

### **How User Bans Work:**

When a user is banned by an admin, they are automatically excluded from all public-facing endpoints:

1. **Portfolio Visibility**: Banned workers' portfolios are hidden from clients
2. **Worker Discovery**: Banned workers don't appear in worker search results
3. **Before/After Projects**: Banned workers' projects are hidden from public view
4. **Public Profiles**: Direct portfolio URLs return "User not found" for banned workers
#
### **Protected Endpoints:**
- `GET /api/workers-with-portfolios` - Excludes banned workers
- `GET /api/portfolio/{username}` - Returns 404 for banned workers
- `GET /api/users/{userId}/before-after-projects` - Returns 404 for banned workers

### **Admin Access:**
- Admins can still access banned users' data through admin-only endpoints
- Ban status is visible in admin user management
- Banned users can be unbanned to restore their visibility

### **Login Prevention:**
- Banned users cannot log in (returns 403 error)
- Existing tokens are revoked when user is banned
- All authenticated requests check for ban status
- Banned users receive clear error message with ban reason

---

## 7. Frontend Implementation Guide for Ban System

### **🛡️ Frontend Changes Required:**

#### **1. Login Error Handling:**
```javascript
// Handle login errors
try {
  const response = await login(email, password);
  // Success handling
} catch (error) {
  if (error.response?.status === 403 && error.response?.data?.error === 'Account banned') {
    // Show ban message
    showBanMessage(error.response.data.ban_reason, error.response.data.details);
    // Redirect to ban page or show modal
  } else {
    // Handle other login errors
  }
}
```

#### **2. API Error Interceptor:**
```javascript
// Add to your API interceptor
axios.interceptors.response.use(
  response => response,
  error => {
    if (error.response?.status === 403 && error.response?.data?.error === 'Account banned') {
      // Clear user session
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      
      // Show ban notification
      showBanNotification(error.response.data.ban_reason);
      
      // Redirect to login
      router.push('/login');
    }
    return Promise.reject(error);
  }
);
```

#### **3. Ban Status UI Components:**
```javascript
// Ban message component
const BanMessage = ({ reason, details }) => (
  <div className="ban-notification">
    <h3>Account Suspended</h3>
    <p>Your account has been suspended by an administrator.</p>
    {reason && <p><strong>Reason:</strong> {reason}</p>}
    {details && <p>{details}</p>}
    <button onClick={() => contactSupport()}>Contact Support</button>
  </div>
);
```

#### **4. User Profile Display:**
```javascript
// Show ban status in user profile (admin only)
const UserProfile = ({ user }) => (
  <div>
    {user.banned && (
      <div className="ban-badge">
        <span className="ban-icon">🚫</span>
        <span>BANNED</span>
        {user.ban_reason && <p>Reason: {user.ban_reason}</p>}
      </div>
    )}
  </div>
);
```

#### **5. Admin Ban Actions:**
```javascript
// Ban user action
const banUser = async (userId, reason) => {
  try {
    await api.post(`/users/${userId}/ban`, { ban_reason: reason });
    showSuccess('User banned successfully');
    // Refresh user list
  } catch (error) {
    showError('Failed to ban user');
  }
};

// Unban user action
const unbanUser = async (userId) => {
  try {
    await api.post(`/users/${userId}/unban`);
    showSuccess('User unbanned successfully');
    // Refresh user list
  } catch (error) {
    showError('Failed to unban user');
  }
};
```

### **🎯 Key Frontend Requirements:**

1. **Error Handling**: Handle 403 ban errors in all API calls
2. **Session Management**: Clear user session when ban detected
3. **User Feedback**: Show clear ban messages with reasons
4. **Admin Interface**: Ban/unban buttons in user management
5. **Real-time Updates**: Update UI when users are banned/unbanned

### **📱 UI/UX Recommendations:**
- **Ban Modal**: Show detailed ban information when login fails
- **Support Contact**: Provide easy way to contact support
- **Admin Dashboard**: Clear ban status indicators
- **Responsive Design**: Ban messages work on all devices

---

### **E. Update User Profile**
```http
PUT /api/user
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "city": "New York",
  "main_skill": "Web Development",
  "phone": "+1234567890",
  "bio": "Experienced web developer with 5+ years in React and Laravel development."
}
```
**Response:**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "city": "New York",
  "role": "TRAVAILLEUR",
  "main_skill": "Web Development",
  "quality_score": 4.5,
  "quality_feedback": "Excellent work",
  "banned": false,
  "ban_reason": null,
  "is_verified": true,
  "phone": "+1234567890",
  "bio": "Experienced web developer with 5+ years in React and Laravel development.",
  "profile_photo_url": "https://example.com/photos/john.jpg",
  "created_at": "2025-07-10T00:00:00.000000Z",
  "updated_at": "2025-07-11T22:48:47.000000Z"
}
```

---

## 5. Frontend Integration Guide

- The `skill` field in PortfolioItem is now a free text string. The frontend is responsible for displaying the correct icon or badge for each skill.
- There is no `/api/skills` endpoint anymore. The frontend should maintain its own list of skills and icons.
- When creating or updating a portfolio item, send the skill name as a string in the `skill` field.
- All other endpoints and relationships remain unchanged.

---

## 6. Changelog (Backend Updates for Frontend)

| Date       | Change Description                                      |
|------------|--------------------------------------------------------|
| 2025-07-10 | Initial Smart Portfolio Builder backend implementation  |
| 2025-07-10 | Added attribute types, enums, and usage notes to README|
| 2025-07-11 | ✅ **COMPLETED: PortfolioController Implementation**    |
| 2025-07-11 | ✅ **COMPLETED: All Portfolio API Endpoints**           |
| 2025-07-11 | ✅ **COMPLETED: Complete API Documentation**            |
| 2025-07-11 | ✅ **COMPLETED: Request/Response Examples**             |
| 2025-07-11 | ✅ **COMPLETED: Media Upload & Management**             |
| 2025-07-11 | ✅ **COMPLETED: Drag & Drop Reordering**                |
| 2025-07-11 | ✅ **COMPLETED: Public Profile & Live Preview**         |
| 2025-07-11 | ✅ **COMPLETED: Skills Integration**                    |
| 2025-07-11 | ✅ **BREAKING CHANGE: Removed Skill model, table, and API. PortfolioItem now has a free-text skill attribute. Frontend must handle skill icons and list.** |
| 2025-07-11 | ✅ **COMPLETED: PortfolioSection & PortfolioItem Controllers** |
| 2025-07-11 | ✅ **COMPLETED: MediaController for File Uploads**     |
| 2025-07-11 | ✅ **COMPLETED: All Routes in api.php**                 |
| 2025-07-11 | ✅ **COMPLETED: Validation & Error Handling**           |
| 2025-07-11 | ✅ **COMPLETED: Authentication & Authorization**        |
| 2025-07-11 | ✅ **COMPLETED: Nested Data Loading with Relationships**|
| 2025-07-11 | ✅ **COMPLETED: File Storage Integration**              |
| 2025-07-11 | ✅ **COMPLETED: Unique URL Validation**                 |
| 2025-07-11 | ✅ **COMPLETED: Order Management for Sections/Items**  |
| 2025-07-11 | ✅ **COMPLETED: Proof Badge System**                    |
| 2025-07-11 | ✅ **COMPLETED: Complete Frontend Integration Guide**  |
| 2025-07-11 | ✅ **COMPLETED: Enhanced workersWithPortfolios Endpoint** |
| 2025-07-11 | ✅ **COMPLETED: Comprehensive Worker Data with Statistics** |
| 2025-07-11 | ✅ **COMPLETED: Portfolio Analytics & Skills Analysis** |
| 2025-07-11 | ✅ **COMPLETED: Review & Interaction Statistics** |
| 2025-07-11 | ✅ **COMPLETED: Flagging System Integration** |
| 2025-07-11 | ✅ **COMPLETED: Performance Optimized Eager Loading** |
| 2025-07-11 | ✅ **COMPLETED: Added Phone & Bio Fields to User Model** |
| 2025-07-11 | ✅ **COMPLETED: User Profile Enhancement** |
| 2025-07-11 | ✅ **COMPLETED: User Profile Update Endpoint** |
| 2025-07-11 | ✅ **COMPLETED: New Portfolio Logic Implementation** |
| 2025-07-11 | ✅ **COMPLETED: Before/After Projects System** |
| 2025-07-11 | ✅ **COMPLETED: Admin Skill Validation System** |
| 2025-07-11 | ✅ **COMPLETED: Removed Flagging System** |
| 2025-07-11 | ✅ **COMPLETED: Media Admin-Only Access** |
| 2025-07-11 | ✅ **COMPLETED: Enhanced Skill Validation Logic - No Duplicate Reviews** |
| 2025-07-11 | ✅ **COMPLETED: User Ban System - Banned Workers Hidden from Clients** |
| 2025-07-11 | ✅ **COMPLETED: Login Prevention for Banned Users** |
| 2025-07-11 | ✅ **COMPLETED: Skill Resubmission System - Hide Rejected Skills from Clients** |

---

## 7. New Portfolio Logic - Frontend Integration Guide

### **🔄 Major Changes for Frontend:**

#### **1. Skills Management (Admin-Controlled)**
- **Media is now admin-only**: Clients cannot see media uploads
- **Skill validation**: Skills show validation status (✅ Validated / ⏳ Pending)
- **Admin workflow**: Admins review and validate skills with notes

#### **2. Before/After Projects (Client-Facing)**
- **New feature**: Workers upload before/after images for client proof
- **Public display**: Before/after projects visible to all clients
- **Quality proof**: Clients see transformation images as proof of quality

#### **3. Removed Features**
- **Flagging system**: No more flagging of portfolio items or media
- **Client media access**: Media uploads are admin-only for skill validation

### **🎯 Frontend Implementation Guide:**

#### **For Workers:**
1. **Portfolio Items**: Upload media for skill validation (admin-only)
2. **Before/After Projects**: Upload transformation images (client-visible)
3. **Skill Status**: Show validation status (pending/validated)

#### **For Clients:**
1. **Portfolio View**: See validated skills with ✅ badge
2. **Before/After Projects**: Browse transformation images
3. **No Media Access**: Cannot see skill validation media

#### **For Admins:**
1. **Skill Validation**: Review pending skills with media
2. **Validation Actions**: Approve/reject skills with notes
3. **Statistics**: View validation statistics

### **📱 UI/UX Recommendations:**
- **Skill Badges**: Show ✅ for validated skills, ⏳ for pending
- **Before/After Gallery**: Display transformation images prominently
- **Admin Dashboard**: Separate interface for skill validation
- **Status Indicators**: Clear visual feedback for skill status

---

## 8. Workers with Portfolios Endpoint Details

### **Endpoint:** `GET /api/workers-with-portfolios`

**Authentication:** Required (Bearer token)

**Description:** Returns comprehensive data for all workers (TRAVAILLEUR role) who have created portfolios, including complete portfolio data, statistics, and related information.

### **Data Structure Breakdown:**

#### **Worker Profile Data:**
- `id`, `name`, `email`, `username`, `city`, `role`
- `main_skill`, `quality_score`, `quality_feedback`
- `is_verified`, `banned`, `ban_reason`
- `profile_photo_url`, `public_url`
- `created_at`, `updated_at`

#### **Portfolio Data:**
- Complete portfolio information with sections, items, and media
- All flagging and admin review data for content moderation
- Ordered sections and items for proper display
- Media attachments with type and URL information

#### **Statistics & Analytics:**
- **Portfolio Stats**: Total sections, items, media, proof items, flagged content
- **Skills Analysis**: List of skills covered and count
- **Review Stats**: Average rating, total reviews, rating distribution
- **Interaction Stats**: Total interactions by type
- **Counts**: Projects, reviews, interactions

#### **Related Data Arrays:**
- `projects`: All projects created by the worker
- `reviews_received`: All reviews received from clients
- `interactions_as_worker`: All interactions where worker was hired

### **Use Cases:**
1. **Worker Discovery**: Find and display all available workers
2. **Portfolio Browsing**: Show complete portfolio data for each worker
3. **Analytics Dashboard**: Display worker statistics and performance metrics
4. **Content Moderation**: Access flagging data for admin review
5. **Skills Matching**: Use skills analysis for job matching
6. **Quality Assessment**: Use review statistics for worker evaluation

### **Performance Notes:**
- Uses eager loading to minimize database queries
- Includes all related data in a single request
- Optimized for frontend consumption
- Suitable for admin dashboards and worker discovery features

---

**This README is the source of truth for frontend-backend coordination. Every backend update must be registered here!**

# 🚀 Portfolio Media & Validation Logic (2025-07-11 Update)

## Cleaned-Up PortfolioItem Model
- Only these fields are relevant for media/validation:
  - `has_proof` (bool): Worker intends to provide proof (media)
  - `skill_validated` (bool): Admin has validated the skill
  - `skill_validated_at`, `validated_by`, `validation_notes`: Validation details
- **Media is stored in the `media` table, related by `item_id`**
- **No more `media_url`, `media_type`, or `proof_attached` on PortfolioItem**

## Correct Media Upload Flow (Frontend)
1. **Create the item** (`POST /api/portfolio/items`)
2. **Get the returned `item_id`**
3. **Upload media** (`POST /api/portfolio/media` with `item_id` and file)
4. (Optional) Refresh the item to see its media (for admin)

## How to Check Skill Status
- **To show “Skill Approved”**: Use `skill_validated` on the item
- **To show “Pending Validation”**: Use `has_proof: true` and `skill_validated: false`
- **To show media (for admin)**: Use the `media` relationship on the item

## What Changed (Backend)
- Removed `media_url`, `media_type`, and `proof_attached` from PortfolioItem
- Only use the `media` table for all media logic
- Added a computed property `proof_attached` (for admin) that checks if media exists
- Updated API responses to only include the clean fields

## What the Frontend Should Do
- **Always:**
  1. Create the item
  2. Get the `item_id`
  3. Upload media with `item_id`
- **To check if proof is attached:**
  - For admin, use the presence of media in the `media` relationship
- **To check if skill is validated:**
  - Use `skill_validated` on the item
- **Do not use or expect `media_url`, `media_type`, or `proof_attached` on the item**

## Example: Full Creation Flow
1. Create item → get `item_id`
2. Upload media with `item_id`
3. Admin sees item with media and can validate skill
4. Clients only see the skill status (validated or pending), never the media

---

**This is the new, clean, and robust way to handle portfolio media and skill validation!**
