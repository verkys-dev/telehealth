# 🏥 TeleMed – Plateforme de Télémédecine

TeleMed est une application web de télémédecine qui permet aux patients de consulter des médecins à distance, de gérer leurs rendez-vous, leurs prescriptions et leur dossier médical en ligne.

---

## ✨ Fonctionnalités

- **Authentification sécurisée** – Inscription, connexion avec gestion des sessions et protection contre les tentatives de force brute
- **Trois types d'utilisateurs** – Patient, Médecin et Administrateur, chacun avec son propre tableau de bord
- **Gestion des rendez-vous** – Prise et suivi de rendez-vous entre patients et médecins
- **Dossier médical patient** – Historique médical, allergies, médicaments en cours, groupe sanguin, contact d'urgence
- **Messagerie intégrée** – Communication directe entre médecins et patients
- **Ordonnances en ligne** – Création et consultation de prescriptions médicales
- **Notes médicales** – Les médecins peuvent rédiger et consulter des notes par patient
- **Gestion de documents** – Upload et consultation de documents médicaux
- **Notifications** – Système d'alertes en temps réel
- **Conversations IA** – Intégration d'un assistant IA pour orienter les patients

---

## 🛠️ Technologies utilisées

| Côté | Technologies |
|------|-------------|
| Frontend | HTML5, CSS3, Tailwind CSS, JavaScript |
| Backend | PHP |
| Base de données | MySQL |

---

## 📁 Structure du projet

```
tele_med/
├── index.php               # Page d'accueil
├── login.php               # Connexion
├── register.php            # Inscription
├── logout.php              # Déconnexion
├── profile.php             # Profil utilisateur
├── patient_dashboard.php   # Tableau de bord patient
├── medecin_dashboard.php   # Tableau de bord médecin
├── admin_dashboard.php     # Tableau de bord administrateur
├── about.html              # Page À propos
├── contact.html            # Page Contact
├── avis.html               # Page Avis
├── config/
│   └── database.php        # Configuration base de données
├── database.sql            # Script de création de la BDD
└── pic/                    # Images et ressources visuelles
```

---

## ⚙️ Installation et configuration

### Prérequis

- PHP >= 7.4
- MySQL >= 5.7
- Serveur web (Apache / Nginx) ou XAMPP / WAMP en local

### Étapes

1. **Cloner le dépôt**
   ```bash
   git clone https://github.com/votre-username/tele_med.git
   cd tele_med
   ```

2. **Créer la base de données**
   ```sql
   CREATE DATABASE tele_med;
   ```

3. **Importer le schéma SQL**
   ```bash
   mysql -u root -p tele_med < database.sql
   ```

4. **Configurer la connexion à la base de données**
   
   Ouvrir `config/database.php` et renseigner vos identifiants :
   ```php
   $host = 'localhost';
   $dbname = 'tele_med';
   $username = 'votre_username';
   $password = 'votre_mot_de_passe';
   ```

5. **Lancer le serveur**
   
   Avec XAMPP : placer le projet dans le dossier `htdocs` et accéder à `http://localhost/tele_med`

---

## 👤 Comptes par défaut

| Rôle | Description |
|------|-------------|
| Patient | Peut prendre des rendez-vous et consulter son dossier médical |
| Médecin | Peut gérer ses consultations, rédiger des ordonnances et notes |
| Admin | Accès complet à la gestion de la plateforme |

---

## 📸 Aperçu

*(Ajouter ici des captures d'écran de l'application)*

---

## 📄 Licence

Ce projet est développé à des fins éducatives.
