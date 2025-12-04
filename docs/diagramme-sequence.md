# Diagrammes de Séquence - SkillSnap API

## 1. Diagramme de Séquence - Cycle de Vie Complet d'un Accord de Travail

```mermaid
sequenceDiagram
    participant C as 👤 CLIENT
    participant API as API Controller
    participant DB as Base de Données
    participant W as 👷 TRAVAILLEUR
    participant S as Service Stripe
    participant N as Système de Notifications

    Note over C,N: Phase 1: Création de l'Accord de Travail

    C->>API: POST /work-agreements<br/>(worker_id, job_title, description, total_price)
    API->>API: Valider les données
    API->>DB: Vérifier que le worker existe
    DB-->>API: Worker trouvé
    API->>API: Calculer platform_fee (5%)<br/>Calculer escrow_amount
    API->>DB: Créer WorkAgreement<br/>(status: pending_worker_acceptance)
    DB-->>API: Accord créé
    API->>N: Envoyer notification au worker
    N->>W: Notification: Nouvel accord créé
    API-->>C: 201 Created<br/>(Accord créé, en attente d'acceptation)

    Note over C,N: Phase 2: Acceptation par le Worker

    W->>API: POST /work-agreements/{id}/accept
    API->>DB: Récupérer l'accord
    DB-->>API: Accord (status: pending_worker_acceptance)
    API->>API: Vérifier le statut
    API->>DB: Mettre à jour<br/>(status: pending_client_action,<br/>worker_signed_at: now)
    DB-->>API: Accord mis à jour
    API->>N: Envoyer notification au client
    N->>C: Notification: Accord accepté
    API-->>W: 200 OK<br/>(En attente de signature et financement)

    Note over C,N: Phase 3: Signature et Financement

    Note over C,N: Prérequis: Worker doit avoir Stripe Connect configuré
    
    C->>API: POST /payments/create-intent<br/>(agreement_id)
    API->>DB: Vérifier worker a stripe_account_id
    DB-->>API: Worker a Stripe Connect
    API->>API: Calculer escrow_amount<br/>(total_price + 5% platform fee)
    API->>S: Créer PaymentIntent avec transfer_data
    S-->>API: payment_intent_id + client_secret
    API-->>C: payment_intent_id + client_secret

    C->>API: POST /signature/init
    API->>DB: Générer signature_token
    DB-->>API: signature_token
    API-->>C: signature_token

    Note over C,N: Client complète le paiement via Stripe Elements (frontend)
    
    C->>API: POST /payments/confirm<br/>(agreement_id, payment_intent_id)
    API->>S: Vérifier le paiement
    S-->>API: Paiement confirmé
    
    C->>API: POST /work-agreements/{id}/sign-and-fund<br/>(payment_intent_id, signature_token)
    API->>API: Vérifier signature_token
    API->>S: Confirmer le paiement
    S-->>API: Paiement confirmé
    API->>DB: Mettre à jour<br/>(status: funded_waiting_completion,<br/>client_signed_at: now,<br/>payment_status: completed)
    DB-->>API: Accord mis à jour
    API->>N: Envoyer notification au worker
    N->>W: Notification: Accord financé
    API-->>C: 200 OK<br/>(Accord signé et financé)

    Note over C,N: Phase 4: Démarrage du Travail

    W->>API: POST /work-agreements/{id}/start-work
    API->>DB: Récupérer l'accord
    DB-->>API: Accord (status: funded_waiting_completion)
    API->>DB: Mettre à jour<br/>(status: work_in_progress,<br/>work_started_at: now)
    DB-->>API: Accord mis à jour
    API->>N: Envoyer notification au client
    N->>C: Notification: Travail démarré
    API-->>W: 200 OK<br/>(Travail en cours)

    Note over C,N: Phase 5: Soumission de la Preuve

    W->>API: POST /work-agreements/{id}/submit-proof<br/>(proof_description, proof_files)
    API->>API: Valider les fichiers
    API->>DB: Uploader les fichiers
    DB-->>API: URLs des fichiers
    API->>DB: Mettre à jour<br/>(status: awaiting_client_review,<br/>proof_of_work_urls,<br/>proof_submitted_at: now)
    DB-->>API: Accord mis à jour
    API->>N: Envoyer notification au client
    N->>C: Notification: Preuve soumise
    API-->>W: 200 OK<br/>(En attente de révision)

    Note over C,N: Phase 6: Confirmation de Complétion

    C->>API: POST /work-agreements/{id}/confirm-completion
    API->>DB: Récupérer l'accord
    DB-->>API: Accord (status: awaiting_client_review)
    API->>S: Libérer le paiement au worker
    S-->>API: Paiement libéré
    API->>DB: Mettre à jour<br/>(status: completed_paid,<br/>work_completed_at: now)
    DB-->>API: Accord mis à jour
    API->>N: Envoyer notification au client
    API->>N: Envoyer notification au worker
    N->>C: Notification: Travail complété
    N->>W: Notification: Travail complété et payé
    API-->>C: 200 OK<br/>(Travail complété, paiement libéré)

    Note over C,N: Alternative: Litige

    alt Litige créé
        C->>API: POST /work-agreements/{id}/dispute<br/>(dispute_reason)
        API->>DB: Mettre à jour<br/>(status: disputed,<br/>dispute_reason,<br/>disputed_by: client_id)
        DB-->>API: Accord mis à jour
        API-->>C: 200 OK<br/>(Litige créé, admin va réviser)
    end
```

## 2. Diagramme de Séquence - Processus d'Offre d'Emploi et Candidature

```mermaid
sequenceDiagram
    participant C as 👤 CLIENT
    participant API as API Controller
    participant DB as Base de Données
    participant W1 as 👷 TRAVAILLEUR 1
    participant W2 as 👷 TRAVAILLEUR 2
    participant N as Système de Notifications
    participant WA as WorkAgreement

    Note over C,WA: Phase 1: Création de l'Offre d'Emploi

    C->>API: POST /job-offers<br/>(title, description, skills_required, budget)
    API->>API: Valider les données
    API->>DB: Créer JobOffer<br/>(status: OPEN)
    DB-->>API: Offre créée
    API-->>C: 201 Created<br/>(Offre d'emploi créée)

    Note over C,WA: Phase 2: Candidatures

    W1->>API: POST /job-offers/{id}/apply<br/>(cover_letter)
    API->>DB: Vérifier si déjà candidaté
    API->>DB: Créer JobApplication<br/>(status: PENDING)
    DB-->>API: Candidature créée
    API->>N: Envoyer notification au client
    N->>C: Notification: Nouvelle candidature reçue
    API-->>W1: 201 Created<br/>(Candidature soumise)

    W2->>API: POST /job-offers/{id}/apply<br/>(cover_letter)
    API->>DB: Créer JobApplication<br/>(status: PENDING)
    DB-->>API: Candidature créée
    API->>N: Envoyer notification au client
    N->>C: Notification: Nouvelle candidature reçue
    API-->>W2: 201 Created<br/>(Candidature soumise)

    Note over C,WA: Phase 3: Révision des Candidatures

    C->>API: GET /job-offers/{id}/applications
    API->>DB: Récupérer les candidatures
    DB-->>API: Liste des candidatures
    API-->>C: 200 OK<br/>(Liste des candidatures)

    Note over C,WA: Phase 4: Acceptation d'une Candidature

    C->>API: POST /job-applications/{id}/accept
    API->>DB: Récupérer la candidature
    DB-->>API: Candidature (W1)
    API->>DB: Mettre à jour candidature<br/>(status: ACCEPTED)
    API->>DB: Rejeter autres candidatures<br/>(status: REJECTED)
    API->>DB: Mettre à jour JobOffer<br/>(status: IN_PROGRESS)
    API->>DB: Créer WorkAgreement<br/>(status: pending_client_action)
    DB-->>API: WorkAgreement créé
    API->>N: Envoyer notification au worker accepté
    API->>N: Envoyer notification aux workers rejetés
    N->>W1: Notification: Candidature acceptée
    N->>W2: Notification: Candidature rejetée
    API-->>C: 200 OK<br/>(Candidature acceptée, accord créé)

    Note over C,WA: Phase 5: Suite du Processus WorkAgreement

    Note over C,WA: Le processus continue comme dans le diagramme précédent<br/>(sign-and-fund, start-work, submit-proof, confirm-completion)
```

## 3. Diagramme de Séquence - Authentification et Gestion de Profil

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant API as AuthController
    participant DB as Base de Données
    participant Auth as Laravel Sanctum

    Note over U,Auth: Inscription

    U->>API: POST /auth/register<br/>(name, email, password, role)
    API->>API: Valider les données
    API->>DB: Vérifier email unique
    DB-->>API: Email disponible
    API->>DB: Créer User<br/>(password hashé)
    DB-->>API: User créé
    API->>Auth: Créer token d'authentification
    Auth-->>API: Token généré
    API-->>U: 201 Created<br/>(User + Token)

    Note over U,Auth: Connexion

    U->>API: POST /auth/login<br/>(email, password)
    API->>DB: Vérifier email
    DB-->>API: User trouvé
    API->>API: Vérifier si banni
    API->>API: Vérifier password
    API->>Auth: Créer token d'authentification
    Auth-->>API: Token généré
    API-->>U: 200 OK<br/>(User + Token)

    Note over U,Auth: Consultation du Profil

    U->>API: GET /auth/profile<br/>(Header: Bearer Token)
    API->>Auth: Vérifier token
    Auth-->>API: Token valide
    API->>DB: Récupérer user
    DB-->>API: User data
    API-->>U: 200 OK<br/>(User profile)

    Note over U,Auth: Mise à jour du Profil

    U->>API: PUT /auth/profile<br/>(name, city, main_skill)
    API->>Auth: Vérifier token
    Auth-->>API: Token valide
    API->>API: Valider les données
    API->>DB: Mettre à jour User
    DB-->>API: User mis à jour
    API-->>U: 200 OK<br/>(User updated)

    Note over U,Auth: Déconnexion

    U->>API: POST /auth/logout<br/>(Header: Bearer Token)
    API->>Auth: Vérifier token
    Auth-->>API: Token valide
    API->>Auth: Supprimer token
    Auth-->>API: Token supprimé
    API-->>U: 200 OK<br/>(Logged out)
```

## 4. Diagramme de Séquence - Gestion du Portfolio

```mermaid
sequenceDiagram
    participant W as 👷 TRAVAILLEUR
    participant API as PortfolioController
    participant DB as Base de Données
    participant Storage as Stockage Fichiers

    Note over W,Storage: Création du Portfolio

    W->>API: POST /portfolio<br/>(title, description)
    API->>API: Valider les données
    API->>DB: Créer ou mettre à jour Portfolio
    DB-->>API: Portfolio créé/mis à jour
    API-->>W: 200 OK<br/>(Portfolio créé)

    Note over W,Storage: Ajout d'une Section

    W->>API: POST /portfolio/sections<br/>(portfolio_id, type, title)
    API->>API: Valider les données
    API->>DB: Créer PortfolioSection
    DB-->>API: Section créée
    API-->>W: 201 Created<br/>(Section créée)

    Note over W,Storage: Ajout d'une Compétence

    W->>API: POST /portfolio/items<br/>(section_id, title, description)
    API->>API: Valider les données
    API->>DB: Créer PortfolioItem<br/>(status: pending_validation)
    DB-->>API: Item créé
    API-->>W: 201 Created<br/>(Compétence soumise, en attente de validation)

    Note over W,Storage: Ajout de Médias

    W->>API: POST /portfolio/media<br/>(item_id, file, type)
    API->>API: Valider le fichier
    API->>Storage: Uploader le fichier
    Storage-->>API: URL du fichier
    API->>DB: Créer Media<br/>(url, type)
    DB-->>API: Media créé
    API-->>W: 201 Created<br/>(Média ajouté)

    Note over W,Storage: Validation par Admin

    Note over W,Storage: Admin->>API: POST /admin/skill-validation/{id}/validate
    API->>DB: Mettre à jour PortfolioItem<br/>(status: validated)
    DB-->>API: Item validé
    API-->>Admin: 200 OK<br/>(Compétence validée)
```

## 5. Diagramme de Séquence - Configuration Stripe Connect (Worker)

```mermaid
sequenceDiagram
    participant W as 👷 TRAVAILLEUR
    participant API as PaymentController
    participant DB as Base de Données
    participant S as Service Stripe
    participant Stripe as Stripe Connect

    Note over W,Stripe: Phase 1: Initialisation Stripe Connect

    W->>API: POST /api/stripe/connect
    API->>API: Vérifier le rôle (TRAVAILLEUR)
    API->>DB: Vérifier si compte existe déjà
    DB-->>API: Pas de compte existant
    API->>S: Créer compte Stripe Connect
    S->>Stripe: Créer Express Account
    Stripe-->>S: account_id créé
    S-->>API: account_id + onboarding_url
    API->>DB: Mettre à jour User<br/>(stripe_account_id: account_id)
    DB-->>API: User mis à jour
    API-->>W: 200 OK<br/>(onboarding_url pour compléter)

    Note over W,Stripe: Phase 2: Onboarding Stripe

    W->>Stripe: Redirection vers onboarding_url
    Stripe->>W: Formulaire d'onboarding<br/>(Informations bancaires, identité)
    W->>Stripe: Soumettre informations
    Stripe->>Stripe: Vérification KYC
    Stripe-->>W: Redirection vers callback URL

    Note over W,Stripe: Phase 3: Vérification du Statut

    W->>API: GET /api/stripe/connect/status
    API->>S: Récupérer détails du compte
    S->>Stripe: Get Account Details
    Stripe-->>S: Account status (charges_enabled, payouts_enabled)
    S-->>API: Statut du compte
    API->>DB: Récupérer stripe_account_id
    DB-->>API: account_id
    API-->>W: 200 OK<br/>(Statut: connected, charges_enabled, payouts_enabled)
```

## 6. Diagramme de Séquence - Résolution de Litige

```mermaid
sequenceDiagram
    participant C as 👤 CLIENT
    participant W as 👷 TRAVAILLEUR
    participant API as DisputeController
    participant DB as Base de Données
    participant Admin as 👨‍💼 ADMIN
    participant S as Service Stripe

    Note over C,S: Phase 1: Création du Litige

    C->>API: POST /work-agreements/{id}/dispute<br/>(dispute_reason)
    API->>DB: Récupérer l'accord
    DB-->>API: Accord (status: awaiting_client_review)
    API->>DB: Mettre à jour<br/>(status: disputed,<br/>dispute_reason,<br/>disputed_by: client_id)
    DB-->>API: Accord mis à jour
    API-->>C: 200 OK<br/>(Litige créé)

    Note over C,S: Phase 2: Upload de Preuves

    C->>API: POST /disputes/{agreementId}/evidence<br/>(evidence_files, description)
    API->>DB: Uploader les fichiers
    DB-->>API: URLs des fichiers
    API->>DB: Mettre à jour dispute_evidence
    DB-->>API: Preuves ajoutées
    API-->>C: 200 OK<br/>(Preuves uploadées)

    W->>API: POST /disputes/{agreementId}/evidence<br/>(evidence_files, description)
    API->>DB: Uploader les fichiers
    DB-->>API: URLs des fichiers
    API->>DB: Mettre à jour dispute_evidence
    DB-->>API: Preuves ajoutées
    API-->>W: 200 OK<br/>(Preuves uploadées)

    Note over C,S: Phase 3: Révision par l'Admin

    Admin->>API: GET /admin/disputes
    API->>DB: Récupérer tous les litiges
    DB-->>API: Liste des litiges avec preuves
    API-->>Admin: 200 OK<br/>(Liste des litiges)

    Admin->>API: GET /disputes/{agreementId}/export
    API->>DB: Récupérer toutes les données
    DB-->>API: Accord, preuves, paiements
    API->>API: Générer PDF
    API-->>Admin: PDF téléchargé<br/>(Rapport complet)

    Note over C,S: Phase 4: Résolution par l'Admin

    Admin->>API: POST /admin/disputes/{agreementId}/resolve<br/>(decision, decision_reason)
    API->>API: Vérifier la décision<br/>(release_payment, refund_client, split_payment)
    
    alt Décision: Libérer le paiement
        API->>S: Transfer to worker
        S-->>API: Transfer réussi
        API->>DB: Mettre à jour<br/>(status: completed_paid,<br/>admin_decision: release_payment)
    else Décision: Rembourser le client
        API->>S: Refund to client
        S-->>API: Refund réussi
        API->>DB: Mettre à jour<br/>(status: cancelled_refunded,<br/>admin_decision: refund_client)
    else Décision: Partage du paiement
        API->>S: Split payment<br/>(percentage)
        S-->>API: Split réussi
        API->>DB: Mettre à jour<br/>(status: completed_paid,<br/>admin_decision: split_payment)
    end
    
    DB-->>API: Accord mis à jour
    API-->>Admin: 200 OK<br/>(Litige résolu)
```

## 7. Diagramme de Séquence - Vérification Utilisateur

```mermaid
sequenceDiagram
    participant W as 👷 TRAVAILLEUR
    participant API as VerificationController
    participant DB as Base de Données
    participant Storage as Stockage Fichiers
    participant Admin as 👨‍💼 ADMIN

    Note over W,Admin: Phase 1: Soumission de Vérification

    W->>API: POST /verification/submit<br/>(cin_document, face_photo)
    API->>API: Valider les fichiers
    API->>Storage: Uploader CIN document
    Storage-->>API: cin_document_url
    API->>Storage: Uploader photo faciale
    Storage-->>API: face_photo_url
    API->>DB: Mettre à jour User<br/>(verification_status: pending,<br/>cin_document_url,<br/>face_photo_url)
    DB-->>API: User mis à jour
    API-->>W: 200 OK<br/>(Vérification soumise, en attente)

    Note over W,Admin: Phase 2: Révision par l'Admin

    Admin->>API: GET /admin/verifications
    API->>DB: Récupérer utilisateurs<br/>(verification_status: pending)
    DB-->>API: Liste des vérifications en attente
    API-->>Admin: 200 OK<br/>(Liste avec CIN et photos)

    alt Admin Approuve
        Admin->>API: POST /admin/verifications/{userId}/approve
        API->>DB: Mettre à jour User<br/>(verification_status: approved,<br/>verified_at: now)
        DB-->>API: User mis à jour
        API-->>Admin: 200 OK<br/>(Vérification approuvée)
    else Admin Rejette
        Admin->>API: POST /admin/verifications/{userId}/reject<br/>(verification_note)
        API->>DB: Mettre à jour User<br/>(verification_status: rejected,<br/>verification_note)
        DB-->>API: User mis à jour
        API-->>Admin: 200 OK<br/>(Vérification rejetée)
    end

    Note over W,Admin: Phase 3: Consultation du Statut

    W->>API: GET /verification/status
    API->>DB: Récupérer User
    DB-->>API: User (verification_status)
    API-->>W: 200 OK<br/>(Statut: pending/approved/rejected)

    alt Statut: Rejected
        W->>API: POST /verification/retry<br/>(cin_document, face_photo)
        API->>Storage: Uploader nouveaux fichiers
        Storage-->>API: URLs mis à jour
        API->>DB: Mettre à jour User<br/>(verification_status: pending)
        DB-->>API: User mis à jour
        API-->>W: 200 OK<br/>(Nouvelle soumission)
    end
```

## États des Accords de Travail

Les différents états d'un `WorkAgreement` dans le système :

1. **pending_worker_acceptance** : En attente d'acceptation par le worker
2. **pending_client_action** : Worker a accepté, en attente de signature et financement par le client
3. **funded_waiting_completion** : Signé et financé, en attente de démarrage du travail
4. **work_in_progress** : Travail en cours
5. **awaiting_client_review** : Preuve soumise, en attente de révision par le client
6. **completed_paid** : Travail complété et payé
7. **disputed** : Litige créé, en attente de résolution par l'admin
8. **declined** : Refusé par le worker
9. **cancelled_refunded** : Annulé et remboursé

