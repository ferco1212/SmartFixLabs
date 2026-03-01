param(
  [string]$ResourceGroup = "smartfixlab",
  [string]$WebAppName = "smartfixlab-web-app",
  [string]$OutputRoot = "backups",
  [string]$DbBackupContainer = "smartfixlab-db-backups",
  [int]$ExportWaitMinutes = 30,
  [switch]$SkipMediaDownload
)

$ErrorActionPreference = "Stop"

function Get-AppSettingMap {
  param(
    [string]$Group,
    [string]$App
  )

  $raw = az webapp config appsettings list `
    --resource-group $Group `
    --name $App `
    -o json | ConvertFrom-Json

  $map = @{}
  foreach ($item in $raw) {
    if ($null -ne $item.name -and $null -ne $item.value) {
      $map[$item.name] = [string]$item.value
    }
  }

  return $map
}

function Get-ConnStringPart {
  param(
    [string]$ConnectionString,
    [string]$Key
  )

  $regex = [regex]::new("(^|;)$Key=([^;]+)")
  $match = $regex.Match($ConnectionString)
  if (-not $match.Success) {
    return $null
  }

  return $match.Groups[2].Value
}

if (-not (Get-Command az -ErrorAction SilentlyContinue)) {
  throw "Azure CLI (az) no esta instalado en este equipo."
}

$settings = Get-AppSettingMap -Group $ResourceGroup -App $WebAppName

$requiredKeys = @(
  "AZURE_STORAGE_CONNECTION_STRING",
  "AZURE_STORAGE_CONTAINER",
  "DB_HOST",
  "DB_DATABASE",
  "DB_USERNAME",
  "DB_PASSWORD"
)

foreach ($key in $requiredKeys) {
  if (-not $settings.ContainsKey($key) -or [string]::IsNullOrWhiteSpace($settings[$key])) {
    throw "Falta app setting requerido: $key"
  }
}

$connectionString = $settings["AZURE_STORAGE_CONNECTION_STRING"]
$mediaContainer = $settings["AZURE_STORAGE_CONTAINER"]
$dbHost = $settings["DB_HOST"]
$dbName = $settings["DB_DATABASE"]
$dbUser = $settings["DB_USERNAME"]
$dbPassword = $settings["DB_PASSWORD"]

$serverName = $dbHost.Split(".")[0]
$storageAccount = Get-ConnStringPart -ConnectionString $connectionString -Key "AccountName"
$storageKey = Get-ConnStringPart -ConnectionString $connectionString -Key "AccountKey"

if ([string]::IsNullOrWhiteSpace($storageAccount) -or [string]::IsNullOrWhiteSpace($storageKey)) {
  throw "No se pudo obtener AccountName/AccountKey desde AZURE_STORAGE_CONNECTION_STRING."
}

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupDir = Join-Path $OutputRoot "azure-$timestamp"
$mediaDir = Join-Path $backupDir "media"
$dbDir = Join-Path $backupDir "database"

New-Item -ItemType Directory -Path $mediaDir -Force | Out-Null
New-Item -ItemType Directory -Path $dbDir -Force | Out-Null

if (-not $SkipMediaDownload) {
  Write-Host "[1/5] Descargando blobs de media ($mediaContainer) ..."
  az storage blob download-batch `
    --connection-string $connectionString `
    --source $mediaContainer `
    --destination $mediaDir `
    --overwrite `
    --only-show-errors | Out-Null

  if ($LASTEXITCODE -ne 0) {
    throw "Fallo la descarga de blobs de media."
  }
} else {
  Write-Host "[1/5] Descarga de media omitida (SkipMediaDownload)."
}

Write-Host "[2/5] Creando/verificando contenedor de backup SQL ($DbBackupContainer) ..."
az storage container create `
  --connection-string $connectionString `
  --name $DbBackupContainer `
  --public-access off `
  --auth-mode key `
  --only-show-errors | Out-Null

$randomSuffix = [Guid]::NewGuid().ToString("N").Substring(0, 8)
$bacpacName = "$dbName-$timestamp-$randomSuffix.bacpac"
$bacpacBlobUri = "https://$storageAccount.blob.core.windows.net/$DbBackupContainer/$bacpacName"
$localBacpacPath = Join-Path $dbDir $bacpacName

Write-Host "[3/5] Lanzando export de Azure SQL a BACPAC ..."
$exportOutput = az sql db export `
  --resource-group $ResourceGroup `
  --server $serverName `
  --name $dbName `
  --admin-user $dbUser `
  --admin-password $dbPassword `
  --storage-key-type StorageAccessKey `
  --storage-key $storageKey `
  --storage-uri $bacpacBlobUri `
  --only-show-errors 2>&1

if ($LASTEXITCODE -ne 0) {
  throw "Fallo el export de Azure SQL. Detalle: $($exportOutput -join ' ')"
}

Write-Host "[4/5] Esperando disponibilidad del BACPAC ..."
$maxChecks = [Math]::Max(1, [int](($ExportWaitMinutes * 60) / 15))
$bacpacReady = $false
for ($i = 0; $i -lt $maxChecks; $i++) {
  $exists = az storage blob exists `
    --connection-string $connectionString `
    --container-name $DbBackupContainer `
    --name $bacpacName `
    --auth-mode key `
    --query "exists" `
    -o tsv

  if ($exists -eq "true") {
    $bacpacReady = $true
    break
  }

  Start-Sleep -Seconds 15
}

if (-not $bacpacReady) {
  throw "Timeout esperando el BACPAC ($bacpacName). Revisa actividad de exportacion en Azure SQL."
}

Write-Host "[5/5] Descargando BACPAC a local ..."
az storage blob download `
  --connection-string $connectionString `
  --container-name $DbBackupContainer `
  --name $bacpacName `
  --file $localBacpacPath `
  --auth-mode key `
  --only-show-errors | Out-Null

$manifestPath = Join-Path $backupDir "manifest.txt"
$manifest = @(
  "backup_timestamp=$timestamp",
  "resource_group=$ResourceGroup",
  "webapp=$WebAppName",
  "azure_sql_server=$serverName",
  "azure_sql_database=$dbName",
  "media_container=$mediaContainer",
  "media_local_path=$mediaDir",
  "bacpac_blob_uri=$bacpacBlobUri",
  "bacpac_local_path=$localBacpacPath"
)
$manifest | Set-Content -Path $manifestPath -Encoding UTF8

Write-Host "Backup completado en: $backupDir"
Write-Host "Manifest: $manifestPath"
