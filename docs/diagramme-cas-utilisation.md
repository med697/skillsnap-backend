# Diagramme de Cas d'Utilisation - SkillSnap API

```mermaid
graph TB
    subgraph "Acteurs"
        CLIENT[👤 CLIENT]
        TRAVAILLEUR[👷 TRAVAILLEUR]
        ADMIN[👨‍💼 ADMIN]
    end

    subgraph "Authentification"
        UC1[S'inscrire]
        UC2[Se connecter]
        UC3[Se déconnecter]
        UC4[Gérer le profil]
    end

    subgraph "Gestion des Offres d'Emploi"
        UC5[Créer une offre d'emploi]
        UC6[Consulter les offres d'emploi]
        UC7[Modifier une offre d'emploi]
        UC8[Fermer une offre d'emploi]
        UC9[Annuler une offre d'emploi]
    end

    subgraph "Gestion des Candidatures"
        UC10[Postuler à une offre]
        UC11[Consulter les candidatures]
        UC12[Accepter une candidature]
        UC13[Rejeter une candidature]
        UC14[Retirer une candidature]
    end

    subgraph "Gestion des Accords de Travail"
        UC15[Créer un accord de travail]
        UC16[Accepter un accord de travail]
        UC17[Refuser un accord de travail]
        UC18[Signer et financer un accord]
        UC19[Démarrer le travail]
        UC20[Soumettre une preuve de travail]
        UC21[Confirmer la complétion]
        UC22[Annuler un accord]
        UC23[Créer un litige]
    end

    subgraph "Gestion du Portfolio"
        UC24[Créer/Gérer un portfolio]
        UC25[Ajouter des sections au portfolio]
        UC26[Ajouter des compétences]
        UC27[Ajouter des médias]
        UC28[Consulter un portfolio]
        UC54[Créer un projet avant/après]
        UC55[Consulter les projets avant/après]
    end

    subgraph "Gestion des Paiements"
        UC29[Créer une intention de paiement]
        UC30[Confirmer un paiement]
        UC31[Libérer un paiement]
        UC32[Configurer Stripe Connect]
    end

    subgraph "Gestion des Avis"
        UC33[Créer un avis]
        UC34[Consulter les avis]
        UC35[Modifier un avis]
        UC36[Supprimer un avis]
    end

    subgraph "Gestion des Projets"
        UC37[Créer un projet]
        UC38[Consulter les projets]
        UC39[Modifier un projet]
    end

    subgraph "Vérification"
        UC40[Soumettre une demande de vérification]
        UC41[Consulter le statut de vérification]
        UC42[Approuver une vérification]
        UC43[Rejeter une vérification]
    end

    subgraph "Administration"
        UC44[Gérer les utilisateurs]
        UC45[Bannir un utilisateur]
        UC46[Débannir un utilisateur]
        UC47[Valider une compétence]
        UC48[Rejeter une compétence]
        UC49[Résoudre un litige]
        UC50[Consulter les statistiques]
        UC51[Gérer les accords de travail]
        UC52[Consulter les litiges]
        UC53[Gérer les paiements]
    end

    %% CLIENT Use Cases
    CLIENT --> UC1
    CLIENT --> UC2
    CLIENT --> UC3
    CLIENT --> UC4
    CLIENT --> UC5
    CLIENT --> UC6
    CLIENT --> UC7
    CLIENT --> UC8
    CLIENT --> UC9
    CLIENT --> UC11
    CLIENT --> UC12
    CLIENT --> UC13
    CLIENT --> UC15
    CLIENT --> UC18
    CLIENT --> UC21
    CLIENT --> UC22
    CLIENT --> UC23
    CLIENT --> UC28
    CLIENT --> UC29
    CLIENT --> UC30
    CLIENT --> UC31
    CLIENT --> UC33
    CLIENT --> UC34
    CLIENT --> UC35
    CLIENT --> UC36
    CLIENT --> UC37
    CLIENT --> UC38
    CLIENT --> UC39
    CLIENT --> UC55

    %% TRAVAILLEUR Use Cases
    TRAVAILLEUR --> UC1
    TRAVAILLEUR --> UC2
    TRAVAILLEUR --> UC3
    TRAVAILLEUR --> UC4
    TRAVAILLEUR --> UC6
    TRAVAILLEUR --> UC10
    TRAVAILLEUR --> UC14
    TRAVAILLEUR --> UC16
    TRAVAILLEUR --> UC17
    TRAVAILLEUR --> UC19
    TRAVAILLEUR --> UC20
    TRAVAILLEUR --> UC23
    TRAVAILLEUR --> UC24
    TRAVAILLEUR --> UC25
    TRAVAILLEUR --> UC26
    TRAVAILLEUR --> UC27
    TRAVAILLEUR --> UC28
    TRAVAILLEUR --> UC32
    TRAVAILLEUR --> UC54
    TRAVAILLEUR --> UC55
    TRAVAILLEUR --> UC34
    TRAVAILLEUR --> UC37
    TRAVAILLEUR --> UC38
    TRAVAILLEUR --> UC39
    TRAVAILLEUR --> UC40
    TRAVAILLEUR --> UC41

    %% ADMIN Use Cases
    ADMIN --> UC2
    ADMIN --> UC3
    ADMIN --> UC4
    ADMIN --> UC28
    ADMIN --> UC42
    ADMIN --> UC43
    ADMIN --> UC44
    ADMIN --> UC45
    ADMIN --> UC46
    ADMIN --> UC47
    ADMIN --> UC48
    ADMIN --> UC49
    ADMIN --> UC50
    ADMIN --> UC51
    ADMIN --> UC52
    ADMIN --> UC53

    style CLIENT fill:#e1f5ff,stroke:#0066cc,stroke-width:2px
    style TRAVAILLEUR fill:#fff4e1,stroke:#cc9900,stroke-width:2px
    style ADMIN fill:#ffe1e1,stroke:#cc0000,stroke-width:2px
```

## Légende

- **CLIENT** : Utilisateur qui cherche des services ou crée des offres d'emploi
- **TRAVAILLEUR** : Utilisateur qui offre des services et postule aux offres
- **ADMIN** : Administrateur du système avec accès complet

## Relations

- Les flèches indiquent qu'un acteur peut exécuter un cas d'utilisation
- Les cas d'utilisation sont regroupés par domaine fonctionnel
- Certains cas d'utilisation sont partagés entre plusieurs acteurs (ex: consulter les offres, consulter les avis)

