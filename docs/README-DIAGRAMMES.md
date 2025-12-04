# Guide des Diagrammes Mermaid - SkillSnap API

Ce dossier contient les diagrammes Mermaid pour la documentation de l'API SkillSnap.

## Fichiers Disponibles

1. **`diagramme-cas-utilisation.md`** - Diagramme de cas d'utilisation complet
2. **`diagramme-sequence.md`** - Diagrammes de séquence pour les principaux flux
3. **`diagrammes-mermaid.md`** - Fichier combiné avec tous les diagrammes

## Comment Utiliser

### Visualisation en ligne
1. Copiez le code Mermaid (entre les balises ```mermaid)
2. Visitez [Mermaid Live Editor](https://mermaid.live/)
3. Collez le code et visualisez le diagramme

### Visualisation dans VS Code
1. Installez l'extension "Markdown Preview Mermaid Support"
2. Ouvrez le fichier `.md`
3. Utilisez la prévisualisation Markdown

### Visualisation dans GitHub/GitLab
Les diagrammes Mermaid sont automatiquement rendus dans les fichiers Markdown sur GitHub et GitLab.

## Diagramme de Cas d'Utilisation

Le diagramme de cas d'utilisation montre :
- **3 Acteurs principaux** : CLIENT, TRAVAILLEUR, ADMIN
- **53 Cas d'utilisation** organisés en 9 domaines fonctionnels :
  - Authentification (4 cas)
  - Gestion des Offres d'Emploi (5 cas)
  - Gestion des Candidatures (5 cas)
  - Gestion des Accords de Travail (9 cas)
  - Gestion du Portfolio (5 cas)
  - Gestion des Paiements (4 cas)
  - Gestion des Avis (4 cas)
  - Gestion des Projets (3 cas)
  - Vérification (4 cas)
  - Administration (10 cas)

## Diagrammes de Séquence

### 1. Cycle de Vie Complet d'un Accord de Travail
Montre les 6 phases principales :
- Création de l'accord
- Acceptation par le worker
- Signature et financement
- Démarrage du travail
- Soumission de la preuve
- Confirmation de complétion

### 2. Processus d'Offre d'Emploi et Candidature
Montre le flux complet :
- Création d'une offre
- Candidatures multiples
- Sélection et acceptation
- Création automatique d'un WorkAgreement

### 3. Authentification et Gestion de Profil
Montre les opérations d'authentification :
- Inscription
- Connexion
- Consultation du profil
- Mise à jour du profil
- Déconnexion

### 4. Gestion du Portfolio
Montre la création et gestion d'un portfolio :
- Création du portfolio
- Ajout de sections
- Ajout de compétences
- Ajout de médias
- Validation par l'admin

## États des Accords de Travail

Le système utilise 9 états différents pour les accords de travail :

1. `pending_worker_acceptance` - En attente d'acceptation
2. `pending_client_action` - En attente de signature/financement
3. `funded_waiting_completion` - Financé, en attente de travail
4. `work_in_progress` - Travail en cours
5. `awaiting_client_review` - En attente de révision
6. `completed_paid` - Complété et payé
7. `disputed` - En litige
8. `declined` - Refusé
9. `cancelled_refunded` - Annulé et remboursé

## Personnalisation

Pour modifier les diagrammes :
1. Éditez les fichiers `.md`
2. Modifiez le code Mermaid selon vos besoins
3. Consultez la [documentation Mermaid](https://mermaid.js.org/) pour la syntaxe

## Notes Techniques

- Les diagrammes sont basés sur l'analyse du code source réel
- Tous les endpoints et flux sont documentés selon l'implémentation actuelle
- Les notifications sont incluses dans les diagrammes de séquence
- Les intégrations externes (Stripe) sont représentées


