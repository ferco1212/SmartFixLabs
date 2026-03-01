param(
  [string]$EnvFile = ".env.azure-local",
  [string]$LocalContainerName = "smartfixlab-media-local"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $EnvFile)) {
  throw "No se encontro el archivo $EnvFile"
}

function Get-EnvValue {
  param(
    [string[]]$Lines,
    [string]$Key
  )

  $prefix = "$Key="
  foreach ($line in $Lines) {
    if ($line.StartsWith($prefix)) {
      return $line.Substring($prefix.Length)
    }
  }

  return $null
}

function Set-Or-AddEnvValue {
  param(
    [System.Collections.Generic.List[string]]$Lines,
    [string]$Key,
    [string]$Value
  )

  $prefix = "$Key="
  for ($i = 0; $i -lt $Lines.Count; $i++) {
    if ($Lines[$i].StartsWith($prefix)) {
      $Lines[$i] = "$Key=$Value"
      return
    }
  }

  $Lines.Add("$Key=$Value")
}

$rawLines = Get-Content $EnvFile
$lines = [System.Collections.Generic.List[string]]::new()
$rawLines | ForEach-Object { [void]$lines.Add($_) }

$connectionString = Get-EnvValue -Lines $rawLines -Key "AZURE_STORAGE_CONNECTION_STRING"
if ([string]::IsNullOrWhiteSpace($connectionString)) {
  throw "AZURE_STORAGE_CONNECTION_STRING no esta configurado en $EnvFile"
}

$accountNameMatch = [regex]::Match($connectionString, "AccountName=([^;]+)")
if (-not $accountNameMatch.Success) {
  throw "No se pudo extraer AccountName desde AZURE_STORAGE_CONNECTION_STRING"
}

$accountName = $accountNameMatch.Groups[1].Value
$containerUrl = "https://$accountName.blob.core.windows.net/$LocalContainerName"

Write-Host "Creando/verificando contenedor de media local: $LocalContainerName"
az storage container create `
  --connection-string $connectionString `
  --name $LocalContainerName `
  --public-access off `
  --auth-mode key `
  --only-show-errors | Out-Null

Set-Or-AddEnvValue -Lines $lines -Key "MEDIA_DISK" -Value "azure"
Set-Or-AddEnvValue -Lines $lines -Key "MEDIA_STRICT_MODE" -Value "true"
Set-Or-AddEnvValue -Lines $lines -Key "MEDIA_FALLBACK_TO_PUBLIC" -Value "false"
Set-Or-AddEnvValue -Lines $lines -Key "AZURE_STORAGE_CONTAINER" -Value $LocalContainerName
Set-Or-AddEnvValue -Lines $lines -Key "AZURE_STORAGE_URL" -Value $containerUrl

[System.IO.File]::WriteAllLines((Resolve-Path $EnvFile), $lines)

Write-Host "Configuracion aplicada en $EnvFile"
Write-Host "AZURE_STORAGE_CONTAINER=$LocalContainerName"
Write-Host "AZURE_STORAGE_URL=$containerUrl"
Write-Host ""
Write-Host "Siguiente paso:"
Write-Host "docker compose up -d --force-recreate app"
