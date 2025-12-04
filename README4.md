# Job Offer & Application System API Guide

## Entities

### User
- Base entity (Client or Worker)

### JobOffer
- `id`, `client_id`, `title`, `description`, `skills_required`, `budget_min`, `budget_max`, `status`, `created_at`, `updated_at`
- Status: `OPEN`, `CLOSED`, `CANCELLED`, `IN_PROGRESS`, `COMPLETED`

### JobApplication
- `id`, `job_offer_id`, `worker_id`, `cover_letter`, `status`, `created_at`, `updated_at`
- Status: `PENDING`, `ACCEPTED`, `REJECTED`, `WITHDRAWN`

### WorkAgreement
- `id`, `job_offer_id`, `application_id`, `client_id`, `worker_id`, `terms`, `status`, `created_at`, `updated_at`
- Status: `DRAFT`, `PENDING_SIGNATURE`, `SIGNED`, `IN_PROGRESS`, `AWAITING_APPROVAL`, `COMPLETED`, `DISPUTED`, `CANCELLED`

---

## Workflow

1. **Client creates Job Offer**
   - POST `/api/job-offers`
2. **Worker applies to Job Offer**
   - POST `/api/job-offers/{jobOfferId}/apply`
3. **Client reviews applications**
   - GET `/api/job-offers/{jobOfferId}/applications`
   - Accept: POST `/api/job-applications/{applicationId}/accept` (auto-creates WorkAgreement)
   - Reject: POST `/api/job-applications/{applicationId}/reject`
4. **Worker can withdraw application**
   - POST `/api/job-applications/{applicationId}/withdraw`
5. **Work Agreement flow continues as before using the existing endpoints**

---

## Endpoints

### Job Offers
- `GET /api/job-offers` — List all job offers (global, for workers)
- `GET /api/my/job-offers` — List only offers created by the authenticated client
- `POST /api/job-offers` — Create job offer (Client)
- `GET /api/job-offers/{id}` — View job offer details
- `PUT /api/job-offers/{id}` — Update job offer (Client, if OPEN)
- `POST /api/job-offers/{id}/close` — Close job offer (Client)
- `POST /api/job-offers/{id}/cancel` — Cancel job offer (Client)
- `DELETE /api/job-offers/{id}` — Delete job offer (Client, only if not OPEN)

#### Example: List My Job Offers
```http
GET /api/my/job-offers
Authorization: Bearer {client_token}
```

#### Example: Delete a Job Offer
```http
DELETE /api/job-offers/1
Authorization: Bearer {client_token}
```

### Job Applications
- `POST /api/job-offers/{jobOfferId}/apply` — Worker applies
- `GET /api/job-offers/{jobOfferId}/applications` — List applications (Client)
- `GET /api/my/applications` — List all jobs the worker applied to
- `GET /api/job-applications/{id}` — Get single application details
- `POST /api/job-applications/{applicationId}/accept` — Client accepts (auto-creates WorkAgreement)
- `POST /api/job-applications/{applicationId}/reject` — Client rejects
- `POST /api/job-applications/{applicationId}/withdraw` — Worker withdraws

#### Example: List My Applications
```http
GET /api/my/applications
Authorization: Bearer {worker_token}
```

#### Example: Get Application Details
```http
GET /api/job-applications/1
Authorization: Bearer {worker_token}
```

---

## Work Agreement Flow
- Continues as before, using the existing endpoints in your API (see WorkAgreementController and routes/api.php for details).
- No new endpoints were added for WorkAgreement actions; use the original flow and endpoints.

---

## Status Flows

### JobOffer
- `OPEN` → `IN_PROGRESS` (when application accepted)
- `IN_PROGRESS` → `COMPLETED` (when work agreement completed)
- `OPEN` → `CLOSED` or `CANCELLED` (by client)

### JobApplication
- `PENDING` → `ACCEPTED` (by client)
- `PENDING` → `REJECTED` (by client)
- `PENDING` → `WITHDRAWN` (by worker)

### WorkAgreement
- `DRAFT` → `PENDING_SIGNATURE` → `SIGNED` → `IN_PROGRESS` → `AWAITING_APPROVAL` → `COMPLETED` (see original endpoints)
- `DISPUTED`, `CANCELLED` as needed

---

## Frontend Integration Tips
- Always create a JobOffer first, then apply as Worker.
- Client must accept an application to generate a WorkAgreement.
- Use the returned IDs to link flows.
- All status transitions are handled by backend endpoints.
- See example requests above for payloads and responses.

---

## Contact
For questions, contact backend team.
