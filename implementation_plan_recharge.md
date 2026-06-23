# Système de Gestion des Rechargements

Ce document détaille l'architecture et les étapes d'implémentation du système de gestion des rechargements des comptes contribuables par les agents de recouvrement.

## 1. Architecture de la Base de Données

### Table `historique_recharges` (Mise à jour)
| Colonne | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Identifiant unique |
| `commercant_id` | ForeignId | Contribuable concerné |
| `agent_id` | ForeignId | Agent ayant effectué l'opération |
| `montant` | Decimal(10,2) | Montant rechargé |
| `reference` | String (Unique) | Référence unique de transaction |
| `mode_paiement` | String | Espèces, Chèque, etc. |
| `statut` | String | réussi, échoué |
| `created_at` | Timestamp | Date et heure de l'opération |

## 2. Fonctionnalités Principales

### Côté Agent (Recouvrement)
1.  **Identification du Contribuable** :
    *   **Scan QR Code** : Utilisation de la bibliothèque `html5-qrcode`.
    *   **Saisie Manuelle** : Recherche par `num_commerce`.
2.  **Traitement du Rechargement** :
    *   Affichage du solde actuel et des infos (nom, tel).
    *   Saisie du montant et choix du mode de paiement (par défaut "Espèces").
    *   Validation et mise à jour atomique du solde.

### Côté Administrateur (Financier)
1.  **Suivi et Rapports** :
    *   Historique global des rechargements.
    *   Filtres multicritères : Agent, Période, Contribuable.
    *   Exportation des données (Excel/PDF).

## 3. Sécurité et Intégrité
*   **Contrôle d'Accès** : Middleware `auth:agent` pour les opérations et `auth:mairie,finance` pour les rapports.
*   **Transactions BD** : Utilisation de `DB::transaction()` pour garantir que le solde n'est incrémenté que si l'historique est enregistré.
*   **Validation** : Vérification stricte des montants (positifs) et de l'existence des entités.

## 4. Plan de Développement

### Étape 1 : Base de données
*   [ ] Créer une migration pour ajouter `agent_id` à `historique_recharges`.
*   [ ] Mettre à jour le modèle `HistoriqueRecharge`.

### Étape 2 : Backend (Agent)
*   [ ] Créer `Agent\RechargeController`.
*   [ ] Implémenter les méthodes `index`, `search`, `confirm` et `store`.

### Étape 3 : Frontend (Agent)
*   [ ] Développer la vue `agent/recharge/index` (Scan/Recherche).
*   [ ] Développer la vue `agent/recharge/create` (Formulaire de montant).

### Étape 4 : Admin & Reporting
*   [ ] Ajouter une option "Historique des Rechargements" dans le tableau de bord financier.
*   [ ] Implémenter les filtres de recherche.

### Étape 5 : Navigation
*   [ ] Mettre à jour le sidebar de l'agent.
*   [ ] Définir les routes dans `web.php`.
