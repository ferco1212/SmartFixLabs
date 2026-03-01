param(
    [string]$ImageName = "smartfixapp:local-azure",
    [string]$EnvFile = ".env.azure-local",
    [switch]$SkipFirewallSync,
    [switch]$SkipBuild,
    [switch]$KeepLocalSqlServer,
    [switch]$NoRecreate
)

$ErrorActionPreference = "Stop"

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Resolve-Path (Join-Path $scriptDir "..")

function Invoke-Step([string]$Message, [scriptblock]$Action) {
    Write-Host ""
    Write-Host "==> $Message"
    $global:LASTEXITCODE = 0
    & $Action
    if ($LASTEXITCODE -ne 0) {
        throw "Step failed: $Message (exit code: $LASTEXITCODE)"
    }
}

function Wait-ForHttpReady(
    [string]$Url = "http://localhost:8000/up",
    [int]$MaxAttempts = 30,
    [int]$DelaySeconds = 2
) {
    for ($attempt = 1; $attempt -le $MaxAttempts; $attempt++) {
        try {
            $response = Invoke-WebRequest -Uri $Url -UseBasicParsing -TimeoutSec 10
            if ($response.StatusCode -ge 200 -and $response.StatusCode -lt 500) {
                Write-Host "App reachable at $Url (attempt $attempt/$MaxAttempts)."
                return
            }
        }
        catch {
            # keep retrying until timeout
        }

        Start-Sleep -Seconds $DelaySeconds
    }

    throw "App did not become reachable at $Url after $MaxAttempts attempts."
}

Push-Location $repoRoot
try {
    if (-not (Test-Path $EnvFile)) {
        throw "Env file not found: $EnvFile"
    }

    if (-not $SkipFirewallSync.IsPresent) {
        Invoke-Step "Sync Azure firewall (SQL + Storage) for your current IP" {
            & (Join-Path $scriptDir "sync-local-ip-firewall.ps1")
        }
    }

    if (-not $SkipBuild.IsPresent) {
        Invoke-Step "Build local Docker image: $ImageName" {
            docker build -t $ImageName .
        }
    } else {
        Write-Host "Skipping build. Using existing image: $ImageName"
    }

    $env:APP_IMAGE = $ImageName
    $env:APP_ENV_FILE = $EnvFile

    try {
        Invoke-Step "Start app container with Azure env file: $EnvFile" {
            if ($NoRecreate.IsPresent) {
                docker compose up -d app
            } else {
                docker compose up -d --force-recreate app
            }
        }

        Wait-ForHttpReady

        if (-not $KeepLocalSqlServer.IsPresent) {
            Invoke-Step "Stop local SQL Server container (to avoid confusion)" {
                docker compose stop sqlserver | Out-Null
            }
        }

        $runningImage = (docker inspect smartfixlabs-app --format "{{.Config.Image}}" 2>$null).Trim()
        Write-Host "Container image in use: $runningImage"

        Invoke-Step "Run local smoke test" {
            & (Join-Path $scriptDir "smoke-test-local.ps1") -BaseUrl "http://localhost:8000"
        }

        Write-Host ""
        Write-Host "Local Azure stack is ready on: http://localhost:8000"
        Write-Host "Using Azure SQL + Azure Blob from: $EnvFile"
    }
    finally {
        Remove-Item Env:APP_IMAGE -ErrorAction SilentlyContinue
        Remove-Item Env:APP_ENV_FILE -ErrorAction SilentlyContinue
    }
}
finally {
    Pop-Location
}
