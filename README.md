# IM-SYSTEM — Site vitrine

Site marketing + CMS léger pour **IM-SYSTEM** (INVESTEE-GROUP) sur **[imsystem.cd](https://imsystem.cd)**.

| Domaine | Rôle |
|---------|------|
| `imsystem.cd` | Site vitrine + admin + API licences |
| `app.imsystem.cd` | Application Flutter |
| `api.imsystem.cd/real_db_apis` | APIs ERP multi-tenant |

## Prérequis (Laragon)

- PHP 8.1+ (PDO MySQL, mbstring, fileinfo)
- MySQL / MariaDB
- Apache avec `mod_rewrite` et `mod_headers`

## Installation

1. Cloner / placer le projet dans `C:\laragon\www\imsystem`
2. Créer l’hôte virtuel `imsystem.test` (Laragon → Menu → Apache → aliases)
3. Copier `.env.example` vers `.env` et ajuster :

```env
APP_ENV=local
APP_BASE_URL=http://imsystem.test
DB_HOST=127.0.0.1
DB_NAME=imsystem
DB_USER=root
DB_PASS=
ADMIN_PASSWORD_HASH=
TUTORIALS_URL=https://www.youtube.com/@votre-chaine
```

La **documentation** et les **tutoriels YouTube** se gèrent dans l’admin (**Docs & tutos**) : guides lisibles sur le site, vidéos avec vignette et lecture intégrée. `TUTORIALS_URL` (optionnel) affiche le lien vers la chaîne.4. Générer le hash admin :

```bash
php -r "echo password_hash('votre_mot_de_passe', PASSWORD_DEFAULT);"
```

Coller le résultat dans `ADMIN_PASSWORD_HASH` du `.env`.

5. Ouvrir `http://imsystem.test/install.php` (uniquement si `APP_ENV=local`) pour créer la base et les seeds.

6. Admin : `http://imsystem.test/admin/`

## Production

- Mettre `APP_ENV=production` dans `.env`
- Changer le mot de passe admin (nouveau hash)
- Les scripts `install.php`, `seed_samples.php`, `cli_install.php` sont bloqués hors local
- Ne pas committer le fichier `.env`

## Structure

| Dossier | Rôle |
|---------|------|
| `config/` | App, DB, env, sécurité, contenu CMS |
| `includes/` | Sections de la page d’accueil |
| `admin/` | Back-office CMS |
| `api/` | Contact, chat, public, CTA, **licences ERP** |
| `database/migrations/` | SQL de référence |
| `database/tenant/` | Schéma ERP (`sync_db_schema.php`) pour provisionnement licence |

## Licences ERP (Flutter)

Admin : **Licences ERP** (`/admin/?tab=licences`) — création, modules, renouvellement (+12 mois), PC liés.

À la **création** d’une licence (case cochée), le système :
1. crée la base MySQL de l’entreprise (`ims_…`)
2. exécute le schéma ERP (`database/tenant/sync_db_schema.php`)

Configurer un compte MySQL avec droit `CREATE` :

```env
TENANT_DB_HOST=127.0.0.1
TENANT_DB_USER=root
TENANT_DB_PASS=
```

Bouton **Sync schéma** pour rejouer le schéma sur une licence existante (idempotent).

Endpoints (compatibles avec l’ancien `investee-group.com`) :

| Méthode | URL | Usage |
|---------|-----|--------|
| `POST` | `/api/verify_licence.php` | Vérification `licence_key` + `pc_identifier` |
| `GET` | `/api/licence_modules.php?licence_key=…` | Modules autorisés |

Configurer dans Flutter (`constants.dart`) :

```dart
static const String baseUrl = 'https://api.imsystem.cd/real_db_apis';
static const String licenceApiUrl = 'https://imsystem.cd/api';
```

## Admin multi-utilisateurs & CRM

Connexion : email + mot de passe (`/admin/`). Au premier démarrage, un `super_admin` est créé depuis `ADMIN_PASSWORD_HASH` + `ADMIN_EMAIL` (défaut `admin@imsystem.cd`).

| Onglet | Rôle |
|--------|------|
| Utilisateurs | Comptes admin (CRUD) |
| Clients CRM | Pipeline prospect → licence → formation → suivi |
| Suivi & recouvrement | Abonnements consultance + échéances |
| Tickets | Suivi / corrections / internes |
| Feedback app | Erreurs envoyées par Flutter |

Cycle automatisé (fiche client) : convertir un lead → licence → planifier/clôturer formation → abonnement + échéance → tickets → feedback.

### Rapports, contrats, sync & partage

| Onglet | Rôle |
|--------|------|
| Rapports | Analyse multi-modules (stocks, ventes, caisse, compta, …) depuis la BD tenant |
| Contrats | Contrats de consultance + export PDF |
| Sync | Journal sync schéma + heartbeat app |

- Prévisualisation admin : `/admin/?tab=crm_report&client_id=…`
- Lien client sécurisé : `/rapport.php?t=TOKEN` (+ `&format=pdf`)
- PDF via FPDF (`vendor/fpdf/`)

Sync ping API :

| Méthode | URL | Auth |
|---------|-----|------|
| `POST` | `/api/app_sync_ping.php` | `licence_key` active **ou** `X-Feedback-Token` |

```json
{ "licence_key": "XXXX-…", "type": "app", "message": "heartbeat", "payload": { "build": "1.2.0" } }
```

Feedback API :

| Méthode | URL | Auth |
|---------|-----|------|
| `POST` | `/api/app_feedback.php` | Header `X-Feedback-Token` (`APP_FEEDBACK_TOKEN`) **ou** `licence_key` valide |

```json
{
  "licence_key": "XXXX-…",
  "severity": "error",
  "message": "Null check failed on…",
  "context": { "screen": "caisse", "build": "1.2.0" }
}
```

| `GET/POST` | `/api/licence_export.php?token=…` | Export JSON des licences (migration) |

### Migrer les licences (ancien → nouveau serveur)

**Depuis un dump SQL investee** (`inves2504808*.sql`) :

```bash
# Sur le VPS (dans le dossier du site)
php tools/import_investee_sql_dump.php /chemin/inves2504808.sql --create-crm

# Options utiles
php tools/import_investee_sql_dump.php dump.sql --dry-run
php tools/import_investee_sql_dump.php dump.sql --remap-ims   # renomme BD → ims_*
php tools/import_investee_sql_dump.php dump.sql --skip-pcs
```

Le script mappe `tlicence` + `t_modules`/`tlicence_modules` → catalogue IM-SYSTEM + `tlicence_pc`, et peut créer les fiches CRM. Un SQL résumé est généré dans `database/migrations/007_import_investee_licences.sql`.

**Via API / URL** :

1. **Ancien serveur** : dans `.env`, définir `LICENCE_EXPORT_TOKEN=un-secret-fort`, déployer `api/licence_export.php` (ou utiliser un export JSON téléchargé).
2. **Nouveau serveur** (celui-ci) : dans `.env` :
   ```env
   LICENCE_IMPORT_SOURCE_URL=https://ancien-domaine.com/api
   LICENCE_IMPORT_SOURCE_TOKEN=un-secret-fort
   ```
3. Admin → **Licences ERP** → section *Importer / exporter* → **Importer depuis l’URL**.
4. Alternative : MySQL distant (`LICENCE_SOURCE_DB_*`) ou fichier JSON.

## Sécurité intégrée

- Comptes admin hashés (`password_verify`) + RBAC (`super_admin` = tout)
- CSRF sur admin, contact et chat
- Rate-limit + honeypot anti-spam
- Liens rapport tokenisés (expiration / révocation)
- Icônes CMS échappées (pas de HTML libre)
- Headers HTTP via `.htaccess`
