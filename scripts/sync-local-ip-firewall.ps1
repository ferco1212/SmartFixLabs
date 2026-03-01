param(
    [string]$ResourceGroup = "smartfixlab",
    [string]$SqlServerName = "smartfixlab",
    [string]$StorageAccountName = "smartfixlab",
    [string]$SqlRuleName = "local-dev-auto"
)

$ErrorActionPreference = "Stop"

function Confirm-AzureSession {
    try {
        az account show --only-show-errors --output none
    }
    catch {
        throw "No active Azure CLI session. Run 'az login' first."
    }
}

function Get-PublicIp {
    $ip = (Invoke-RestMethod -Uri "https://api.ipify.org").ToString().Trim()
    if ($ip -notmatch "^\d{1,3}(\.\d{1,3}){3}$") {
        throw "Could not resolve a valid public IPv4 address. Got: '$ip'"
    }

    return $ip
}

function Ensure-SqlFirewallRule([string]$ip) {
    Write-Host "Syncing Azure SQL firewall rule '$SqlRuleName' with IP $ip..."
    az sql server firewall-rule create `
        --resource-group $ResourceGroup `
        --server $SqlServerName `
        --name $SqlRuleName `
        --start-ip-address $ip `
        --end-ip-address $ip `
        --only-show-errors `
        --output none
}

function Ensure-StorageFirewallRule([string]$ip) {
    $existing = az storage account show `
        --resource-group $ResourceGroup `
        --name $StorageAccountName `
        --query "networkRuleSet.ipRules[].ipAddressOrRange" `
        -o tsv

    if ($existing -split "[\r\n]+" | Where-Object { $_ -eq $ip }) {
        Write-Host "Storage firewall already contains IP $ip."
        return
    }

    Write-Host "Adding IP $ip to Storage firewall..."
    az storage account network-rule add `
        --resource-group $ResourceGroup `
        --account-name $StorageAccountName `
        --ip-address $ip `
        --only-show-errors `
        --output none
}

Confirm-AzureSession
$publicIp = Get-PublicIp
Ensure-SqlFirewallRule -ip $publicIp
Ensure-StorageFirewallRule -ip $publicIp

Write-Host "Done. Local public IP $publicIp is allowed for SQL + Storage."
