<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Local Docker Setup (Azure Parity)

Use the same container image and Azure SQL settings as production to avoid "works local, fails in Azure" issues.

1. Prepare env file for local parity:

```bash
cp .env.azure-local.example .env.azure-local
```

2. Fill `.env.azure-local` with your real Azure SQL and storage values, and set a valid `APP_KEY`.
   Recommended DB settings for Azure SQL parity:
   - `DB_CONNECTION=sqlsrv`
   - `DB_ENCRYPT=true`
   - `DB_TRUST_SERVER_CERTIFICATE=false`
   - `DB_QUERY_TIMEOUT=30`

   Recommended startup settings:
   - `RUN_MIGRATIONS=true`
   - `MIGRATION_FAIL_FAST=true` (prevents booting with partial/broken schema)

3. Login to ACR and pull the same image used by App Service:

```bash
az login
az acr login --name smartfixlabregistry
docker pull smartfixlabregistry.azurecr.io/smartfixapp:latest
```

4. Start app container with Azure SQL + Azure Storage settings:

```bash
docker compose up -d
```

5. Create a dedicated Azure Blob container for local media (recommended):

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-local-media-container.ps1 -EnvFile .env.azure-local -LocalContainerName smartfixlab-media-local
docker compose up -d --force-recreate app
```

This keeps local uploads isolated from production media.

5. Validate schema + DB connectivity from the running container:

```bash
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status
```

6. Optional: run local SQL Server container (no MySQL) when you need isolated local DB testing:

```bash
docker compose --profile local-sqlserver up -d sqlserver
```

If you use local SQL Server instead of Azure SQL, update `.env.azure-local`:
- `DB_HOST=sqlserver`
- `DB_DATABASE=smartfixlabs`
- `DB_USERNAME=sa`
- `DB_PASSWORD=<MSSQL_SA_PASSWORD>`
- `DB_TRUST_SERVER_CERTIFICATE=true` (local container only)

Notes:
- `.env`, `.env.*` real files are ignored by git. Only `*.example` files are versioned.
- If Azure SQL firewall blocks local access, add your public IP in Azure SQL Server networking rules.
- Azure App Service secrets should stay in App Settings, not in committed files.

### Auto-sync local IP to Azure firewalls

For local Docker development with Azure SQL + Azure Storage, run:

```powershell
./scripts/sync-local-ip-firewall.ps1
```

This updates:
- Azure SQL firewall rule `local-dev-auto`
- Storage account IP firewall rules

Use this when your ISP/public IP changes.

## Azure Media Storage (App Service)

To persist profile/cover/background images in Azure, store media in Blob Storage (not container local storage).

Required App Settings in Azure App Service:

```text
MEDIA_DISK=azure
AZURE_STORAGE_CONNECTION_STRING=DefaultEndpointsProtocol=...;AccountName=...;AccountKey=...;EndpointSuffix=core.windows.net
AZURE_STORAGE_CONTAINER=smartfix-media
AZURE_STORAGE_URL=https://<account>.blob.core.windows.net/smartfix-media
AZURE_STORAGE_USE_TEMP_URLS=true
MEDIA_FALLBACK_TO_PUBLIC=false
MEDIA_STRICT_MODE=true
MEDIA_PREFIX=businesses
```

Notes:
- `MEDIA_DISK=azure` forces uploads to Blob Storage.
- `MEDIA_FALLBACK_TO_PUBLIC=false` avoids silent fallback to container local storage (which is ephemeral on restart).
- `MEDIA_STRICT_MODE=true` blocks fallback to ephemeral disk when Azure media credentials are missing.
- If your container is public and you prefer stable non-expiring URLs, set `AZURE_STORAGE_USE_TEMP_URLS=false`.
- After changing App Settings, restart the App Service.

## Azure Production Hardening (Private Blob Access)

To avoid maintaining outbound IP allowlists for App Service, configure private connectivity:

```powershell
./scripts/configure-azure-private-storage.ps1
```

This script configures:
- VNet in `canadacentral` with dedicated subnets
- Private Endpoint for Blob (`privatelink.blob.core.windows.net`)
- Private DNS zone link to the VNet
- App Service VNet integration
- App settings: `WEBSITE_VNET_ROUTE_ALL=1`, `WEBSITE_DNS_SERVER=168.63.129.16`

Optional hard lock (only private access to Storage):

```powershell
./scripts/configure-azure-private-storage.ps1 -DisableStoragePublicNetworkAccess
```

Note: if you disable Storage public network access, local Docker must run from a network path that can resolve/reach the private endpoint (VPN/ExpressRoute/self-hosted runner in VNet).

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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
