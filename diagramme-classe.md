# Diagramme de Classes - SkillSnap API

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string password
        +string username
        +string city
        +string role
        +string main_skill
        +float quality_score
        +string quality_feedback
        +boolean banned
        +string ban_reason
        +enum verification_status
        +string verification_note
        +string cin_document_url
        +string face_photo_url
        +datetime verified_at
        +string profile_photo
        +string phone
        +text bio
        +decimal hourly_rate
        +boolean trust_flag
        +string stripe_account_id
        +datetime created_at
        +datetime updated_at
        +getPublicUrlAttribute()
        +getProfilePhotoUrlAttribute()
        +isAdmin()
        +isClient()
        +isTravailleur()
    }

    class Portfolio {
        +int id
        +int user_id
        +string public_url
        +datetime created_at
        +datetime updated_at
    }

    class PortfolioSection {
        +int id
        +int portfolio_id
        +enum type
        +int order
        +string title
        +datetime created_at
        +datetime updated_at
    }

    class PortfolioItem {
        +int id
        +int section_id
        +string title
        +text description
        +int order
        +string skill
        +boolean has_proof
        +boolean skill_validated
        +datetime skill_validated_at
        +string validated_by
        +text validation_notes
        +datetime created_at
        +datetime updated_at
        +getProofAttachedAttribute()
    }

    class Media {
        +int id
        +int item_id
        +enum type
        +string url
        +datetime created_at
        +datetime updated_at
    }

    class BeforeAfterProject {
        +int id
        +int user_id
        +string before_image_path
        +string after_image_path
        +text description
        +datetime created_at
        +datetime updated_at
        +getBeforeImageUrlAttribute()
        +getAfterImageUrlAttribute()
    }

    class JobOffer {
        +int id
        +int client_id
        +string title
        +text description
        +string skills_required
        +decimal budget_min
        +decimal budget_max
        +enum status
        +datetime created_at
        +datetime updated_at
    }

    class JobApplication {
        +int id
        +int job_offer_id
        +int worker_id
        +text cover_letter
        +enum status
        +datetime created_at
        +datetime updated_at
    }

    class WorkAgreement {
        +int id
        +int client_id
        +int worker_id
        +int job_offer_id
        +string job_title
        +text job_description
        +date start_date
        +date end_date
        +decimal total_price
        +enum status
        +string agreement_pdf_url
        +enum payment_status
        +datetime client_signed_at
        +datetime worker_signed_at
        +datetime created_at
        +datetime updated_at
        +... (autres attributs)
    }

    class Project {
        +int id
        +int user_id
        +string title
        +text description
        +string media_url
        +string tags
        +string detected_skill
        +float project_quality_score
        +datetime created_at
        +datetime updated_at
    }

    %% Relationships
    User "1" --> "0..1" Portfolio : hasOne
    User "1" --> "*" BeforeAfterProject : hasMany
    User "1" --> "*" Project : hasMany
    User "1" --> "*" JobOffer : creates
    User "1" --> "*" JobApplication : applies
    User "1" --> "*" WorkAgreement : client
    User "1" --> "*" WorkAgreement : worker

    Portfolio "1" --> "*" PortfolioSection : hasMany
    PortfolioSection "1" --> "*" PortfolioItem : hasMany
    PortfolioItem "1" --> "*" Media : hasMany

    JobOffer "1" --> "*" JobApplication : hasMany
    JobOffer "1" --> "0..1" WorkAgreement : hasOne

    JobApplication "1" --> "0..1" WorkAgreement : hasOne
    JobApplication "1" --> "1" JobOffer : belongsTo
    JobApplication "1" --> "1" User : worker

    WorkAgreement "1" --> "1" User : client
    WorkAgreement "1" --> "1" User : worker
    WorkAgreement "1" --> "0..1" JobOffer : belongsTo
    WorkAgreement "1" --> "0..1" JobApplication : belongsTo

    note for WorkAgreement "Attributs simplifiés:\nSeuls les attributs essentiels\nsont affichés. La classe contient\nbeaucoup plus d'attributs (paiements,\npreuves, litiges, etc.)"
```

## Légende

### Classes Principales

- **User** : Utilisateur du système (CLIENT, TRAVAILLEUR, ou ADMIN)
- **Portfolio** : Portfolio d'un travailleur
- **PortfolioSection** : Section du portfolio (SKILLS, WORK_SAMPLES, CERTIFICATIONS, EXPERIENCE)
- **PortfolioItem** : Élément du portfolio (compétence, échantillon de travail, etc.)
- **Media** : Média attaché à un PortfolioItem (image, vidéo, PDF)
- **BeforeAfterProject** : Projet avant/après pour montrer le travail réalisé
- **JobOffer** : Offre d'emploi créée par un client
- **JobApplication** : Candidature d'un travailleur à une offre
- **WorkAgreement** : Accord de travail entre client et travailleur
- **Project** : Projet créé par un utilisateur

### Relations

- **1 → 0..1** : Relation un-à-un (hasOne)
- **1 → *** : Relation un-à-plusieurs (hasMany)
- **1 → 1** : Relation un-à-un obligatoire (belongsTo)

### Notes

- **WorkAgreement** : Les attributs ont été simplifiés pour améliorer la lisibilité. La classe contient en réalité plus d'attributs (dates de paiement, litiges, etc.) mais seuls les principaux sont affichés.
- **Classes exclues** : AiMetadata, Interaction, et Review ne sont pas incluses dans ce diagramme.

