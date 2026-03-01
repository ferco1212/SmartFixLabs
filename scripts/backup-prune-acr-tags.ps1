param(
    [string]$AcrName = "smartfixlabregistry",
    [string]$Repository = "smartfixapp",
    [int]$KeepCount = 30,
    [string]$BackupRoot = "F:\ACRBackups",
    [string]$ResourceGroup = "smartfixlab",
    [string]$WebAppName = "smartfixlab-web-app",
    [switch]$Execute,
    [switch]$PruneLocalAfterBackup
)

$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

function Get-DeployedTag {
    $linuxFxVersion = az webapp show `
        --name $WebAppName `
        --resource-group $ResourceGroup `
        --query "siteConfig.linuxFxVersion" `
        -o tsv

    if ([string]::IsNullOrWhiteSpace($linuxFxVersion)) {
        return $null
    }

    if ($linuxFxVersion -match "DOCKER\|.+:(?<tag>[^:]+)$") {
        return $Matches["tag"]
    }

    return $null
}

function Get-SafeFileName([string]$name) {
    $invalid = [System.IO.Path]::GetInvalidFileNameChars()
    $builder = New-Object System.Text.StringBuilder

    foreach ($char in $name.ToCharArray()) {
        if ($invalid -contains $char) {
            [void]$builder.Append("_")
        } else {
            [void]$builder.Append($char)
        }
    }

    return $builder.ToString()
}

function Ensure-Directory([string]$path) {
    if (-not (Test-Path -LiteralPath $path)) {
        New-Item -ItemType Directory -Path $path -Force | Out-Null
    }
}

Write-Host "Getting tags from ACR $AcrName/$Repository..."
$tagRows = az acr repository show-tags `
    --name $AcrName `
    --repository $Repository `
    --detail `
    --orderby time_desc `
    -o json | ConvertFrom-Json

if (-not $tagRows -or $tagRows.Count -eq 0) {
    throw "No tags found in $AcrName/$Repository."
}

$tagsSorted = $tagRows | Sort-Object { [DateTime]$_.lastUpdateTime } -Descending
$deployedTag = Get-DeployedTag

$protected = New-Object System.Collections.Generic.HashSet[string]([StringComparer]::OrdinalIgnoreCase)
[void]$protected.Add("latest")
if (-not [string]::IsNullOrWhiteSpace($deployedTag)) {
    [void]$protected.Add($deployedTag)
}

$keepSet = New-Object System.Collections.Generic.HashSet[string]([StringComparer]::OrdinalIgnoreCase)
foreach ($row in $tagsSorted | Select-Object -First $KeepCount) {
    [void]$keepSet.Add([string]$row.name)
}
foreach ($tag in $protected) {
    [void]$keepSet.Add([string]$tag)
}

$candidates = @($tagsSorted | Where-Object { -not $keepSet.Contains([string]$_.name) })

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupDir = Join-Path $BackupRoot "$Repository-$timestamp"
Ensure-Directory -path $backupDir

$plan = [pscustomobject]@{
    generated_at_utc = (Get-Date).ToUniversalTime().ToString("o")
    acr_name = $AcrName
    repository = $Repository
    deployed_tag = $deployedTag
    keep_count = $KeepCount
    protected_tags = @($protected)
    keep_tags = @($keepSet)
    candidate_count = $candidates.Count
    backup_directory = $backupDir
    candidates = @($candidates | Select-Object name,digest,createdTime,lastUpdateTime)
}

$planPath = Join-Path $backupDir "plan.json"
$plan | ConvertTo-Json -Depth 8 | Set-Content -Path $planPath -Encoding UTF8

Write-Host "Plan saved: $planPath"
Write-Host "Total tags: $($tagsSorted.Count)"
Write-Host "Kept tags: $($keepSet.Count)"
Write-Host "Candidates for backup/delete: $($candidates.Count)"
Write-Host "Protected tags: $(@($protected) -join ', ')"

if (-not $Execute) {
    Write-Warning "Dry-run only. Re-run with -Execute to backup and delete old tags."
    exit 0
}

Write-Host "Running backup + prune..."
az acr login --name $AcrName --only-show-errors | Out-Null
$acrLoginServer = az acr show --name $AcrName --query "loginServer" -o tsv

$digestBackups = @{}
$report = New-Object System.Collections.Generic.List[object]

foreach ($row in $candidates) {
    $tag = [string]$row.name
    $digest = [string]$row.digest
    $imageRef = "$acrLoginServer/$Repository`:$tag"

    if (-not $digestBackups.ContainsKey($digest)) {
        $safeTag = Get-SafeFileName -name $tag
        $tarPath = Join-Path $backupDir "$Repository-$safeTag.tar"

        Write-Host "Pulling $imageRef"
        docker pull $imageRef | Out-Host

        Write-Host "Saving backup $tarPath"
        docker save -o $tarPath $imageRef

        $digestBackups[$digest] = $tarPath
    } else {
        $tarPath = $digestBackups[$digest]
        Write-Host "Digest already backed up for $tag. Reusing $tarPath"
    }

    Write-Host "Deleting tag from ACR: $Repository`:$tag"
    az acr repository delete `
        --name $AcrName `
        --image "$Repository`:$tag" `
        --yes `
        --only-show-errors | Out-Null

    $report.Add([pscustomobject]@{
        tag = $tag
        digest = $digest
        backup_tar = $tarPath
        deleted_at_utc = (Get-Date).ToUniversalTime().ToString("o")
    })
}

$reportPathJson = Join-Path $backupDir "prune-report.json"
$reportPathCsv = Join-Path $backupDir "prune-report.csv"
$report | ConvertTo-Json -Depth 8 | Set-Content -Path $reportPathJson -Encoding UTF8
$report | Export-Csv -Path $reportPathCsv -NoTypeInformation -Encoding UTF8

if ($PruneLocalAfterBackup) {
    Write-Host "Pruning local docker artifacts..."
    docker image prune -af | Out-Host
    docker builder prune -af | Out-Host
}

Write-Host "Done."
Write-Host "Backups at: $backupDir"
Write-Host "Deleted tags: $($report.Count)"
Write-Host "Unique image backups: $($digestBackups.Keys.Count)"
