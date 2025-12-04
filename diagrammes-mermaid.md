# Diagrammes Mermaid - SkillSnap API

## 1. Diagramme de Cas d'Utilisation (Use Case Diagram)

```mermaid
graph TB
    CLIENT[👤 CLIENT]
    TRAVAILLEUR[👷 TRAVAILLEUR]
    ADMIN[👨‍💼 ADMIN]
    SYSTEM[🎯 SkillSnap System]

    %% Authentication Use Cases
    CLIENT -->|S'inscrire| UC1[S'inscrire]
    TRAVAILLEUR -->|S'inscrire| UC1
    CLIENT -->|Se connecter| UC2[Se connecter]
    TRAVAILLEUR -->|Se connecter| UC2
    ADMIN -->|Se connecter| UC2
    CLIENT -->|Se déconnecter| UC3[Se déconnecter]
    TRAVAILLEUR -->|Se déconnecter| UC3
    ADMIN -->|Se déconnecter| UC3
    CLIENT -->|Gérer le profil| UC4[Gérer le profil]
    TRAVAILLEUR -->|Gérer le profil| UC4
    ADMIN -->|Gérer le profil| UC4

    %% Job Offer Use Cases
    CLIENT -->|Créer une offre d'emploi| UC5[Créer une offre d'emploi]
    CLIENT -->|Consulter les offres| UC6[Consulter les offres d'emploi]
    TRAVAILLEUR -->|Consulter les offres| UC6
    CLIENT -->|Modifier une offre| UC7[Modifier une offre d'emploi]
    CLIENT -->|Fermer une offre| UC8[Fermer une offre d'emploi]
    CLIENT -->|Annuler une offre| UC9[Annuler une offre d'emploi]

    %% Job Application Use Cases
    TRAVAILLEUR -->|Postuler à une offre| UC10[Postuler à une offre]
    CLIENT -->|Consulter les candidatures| UC11[Consulter les candidatures]
    CLIENT -->|Accepter une candidature| UC12[Accepter une candidature]
    CLIENT -->|Rejeter une candidature| UC13[Rejeter une candidature]
    TRAVAILLEUR -->|Retirer une candidature| UC14[Retirer une candidature]

    %% Work Agreement Use Cases
    CLIENT -->|Créer un accord de travail| UC15[Créer un accord de travail]
    TRAVAILLEUR -->|Accepter un accord| UC16[Accepter un accord de travail]
    TRAVAILLEUR -->|Refuser un accord| UC17[Refuser un accord de travail]
    CLIENT -->|Signer et financer| UC18[Signer et financer un accord]
    TRAVAILLEUR -->|Démarrer le travail| UC19[Démarrer le travail]
    TRAVAILLEUR -->|Soumettre une preuve| UC20[Soumettre une preuve de travail]
    CLIENT -->|Confirmer la complétion| UC21[Confirmer la complétion]
    CLIENT -->|Annuler un accord| UC22[Annuler un accord]
    CLIENT -->|Créer un litige| UC23[Créer un litige]
    TRAVAILLEUR -->|Créer un litige| UC23

    %% Portfolio Use Cases
    TRAVAILLEUR -->|Créer un portfolio| UC24[Créer/Gérer un portfolio]
    TRAVAILLEUR -->|Ajouter des sections| UC25[Ajouter des sections au portfolio]
    TRAVAILLEUR -->|Ajouter des compétences| UC26[Ajouter des compétences]
    TRAVAILLEUR -->|Ajouter des médias| UC27[Ajouter des médias]
    CLIENT -->|Consulter un portfolio| UC28[Consulter un portfolio]
    TRAVAILLEUR -->|Consulter un portfolio| UC28

    %% Payment Use Cases
    CLIENT -->|Créer un paiement| UC29[Créer une intention de paiement]
    CLIENT -->|Confirmer un paiement| UC30[Confirmer un paiement]
    CLIENT -->|Libérer un paiement| UC31[Libérer un paiement]
    TRAVAILLEUR -->|Configurer Stripe Connect| UC32[Configurer Stripe Connect]

    %% Review Use Cases
    CLIENT -->|Créer un avis| UC33[Créer un avis]
    CLIENT -->|Consulter les avis| UC34[Consulter les avis]
    TRAVAILLEUR -->|Consulter les avis| UC34
    CLIENT -->|Modifier un avis| UC35[Modifier un avis]
    CLIENT -->|Supprimer un avis| UC36[Supprimer un avis]

    %% Project Use Cases
    CLIENT -->|Créer un projet| UC37[Créer un projet]
    TRAVAILLEUR -->|Créer un projet| UC37
    CLIENT -->|Consulter les projets| UC38[Consulter les projets]
    TRAVAILLEUR -->|Consulter les projets| UC38
    CLIENT -->|Modifier un projet| UC39[Modifier un projet]
    TRAVAILLEUR -->|Modifier un projet| UC39

    %% Verification Use Cases
    TRAVAILLEUR -->|Soumettre une vérification| UC40[Soumettre une demande de vérification]
    TRAVAILLEUR -->|Consulter le statut| UC41[Consulter le statut de vérification]
    ADMIN -->|Approuver une vérification| UC42[Approuver une vérification]
    ADMIN -->|Rejeter une vérification| UC43[Rejeter une vérification]

    %% Admin Use Cases
    ADMIN -->|Gérer les utilisateurs| UC44[Gérer les utilisateurs]
    ADMIN -->|Bannir un utilisateur| UC45[Bannir un utilisateur]
    ADMIN -->|Débannir un utilisateur| UC46[Débannir un utilisateur]
    ADMIN -->|Valider une compétence| UC47[Valider une compétence]
    ADMIN -->|Rejeter une compétence| UC48[Rejeter une compétence]
    ADMIN -->|Résoudre un litige| UC49[Résoudre un litige]
    ADMIN -->|Consulter les statistiques| UC50[Consulter les statistiques]
    ADMIN -->|Gérer les accords| UC51[Gérer les accords de travail]
    ADMIN -->|Consulter les litiges| UC52[Consulter les litiges]
    ADMIN -->|Gérer les paiements| UC53[Gérer les paiements]

    style CLIENT fill:#e1f5ff
    style TRAVAILLEUR fill:#fff4e1
    style ADMIN fill:#ffe1e1
    style SYSTEM fill:#f0f0f0
```

## 2. Diagramme de Séquence - Création et Complétion d'un Accord de Travail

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

    C->>API: POST /payments/create-intent<br/>(amount: escrow_amount)
    API->>S: Créer PaymentIntent
    S-->>API: payment_intent_id
    API-->>C: payment_intent_id + client_secret

    C->>API: POST /signature/init
    API->>DB: Générer signature_token
    DB-->>API: signature_token
    API-->>C: signature_token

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

## 3. Diagramme de Séquence - Processus d'Offre d'Emploi et Candidature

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


