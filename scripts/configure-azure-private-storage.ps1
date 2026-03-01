param(
    [string]$ResourceGroup = "smartfixlab",
    [string]$Location = "canadacentral",
    [string]$WebAppName = "smartfixlab-web-app",
    [string]$StorageAccountName = "smartfixlab",
    [string]$VnetName = "vnet-smartfixlab-cc",
    [string]$IntegrationSubnetName = "snet-appsvc-integration",
    [string]$PrivateEndpointSubnetName = "snet-private-endpoints",
    [string]$VnetAddressPrefix = "10.42.0.0/16",
    [string]$IntegrationSubnetPrefix = "10.42.1.0/24",
    [string]$PrivateEndpointSubnetPrefix = "10.42.2.0/24",
    [string]$PrivateDnsZoneName = "privatelink.blob.core.windows.net",
    [string]$PrivateDnsLinkName = "link-vnet-smartfixlab-cc-blob",
    [string]$PrivateEndpointName = "pe-smartfixlab-blob",
    [string]$PrivateEndpointConnectionName = "conn-smartfixlab-blob",
    [string]$PrivateDnsZoneGroupName = "zg-blob",
    [switch]$DisableStoragePublicNetworkAccess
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

function Ensure-Vnet {
    $exists = az network vnet list --resource-group $ResourceGroup --query "[?name=='$VnetName'].name | [0]" -o tsv
    if (-not $exists) {
        Write-Host "Creating VNet $VnetName..."
        az network vnet create `
            --resource-group $ResourceGroup `
            --location $Location `
            --name $VnetName `
            --address-prefixes $VnetAddressPrefix `
            --subnet-name $IntegrationSubnetName `
            --subnet-prefixes $IntegrationSubnetPrefix `
            --only-show-errors `
            --output none
    }
}

function Ensure-IntegrationSubnet {
    $exists = az network vnet subnet list --resource-group $ResourceGroup --vnet-name $VnetName --query "[?name=='$IntegrationSubnetName'].name | [0]" -o tsv
    if (-not $exists) {
        Write-Host "Creating integration subnet $IntegrationSubnetName..."
        az network vnet subnet create `
            --resource-group $ResourceGroup `
            --vnet-name $VnetName `
            --name $IntegrationSubnetName `
            --address-prefixes $IntegrationSubnetPrefix `
            --delegations Microsoft.Web/serverFarms `
            --only-show-errors `
            --output none
    }
    else {
        az network vnet subnet update `
            --resource-group $ResourceGroup `
            --vnet-name $VnetName `
            --name $IntegrationSubnetName `
            --delegations Microsoft.Web/serverFarms `
            --only-show-errors `
            --output none
    }
}

function Ensure-PrivateEndpointSubnet {
    $exists = az network vnet subnet list --resource-group $ResourceGroup --vnet-name $VnetName --query "[?name=='$PrivateEndpointSubnetName'].name | [0]" -o tsv
    if (-not $exists) {
        Write-Host "Creating private endpoint subnet $PrivateEndpointSubnetName..."
        az network vnet subnet create `
            --resource-group $ResourceGroup `
            --vnet-name $VnetName `
            --name $PrivateEndpointSubnetName `
            --address-prefixes $PrivateEndpointSubnetPrefix `
            --private-endpoint-network-policies Disabled `
            --only-show-errors `
            --output none
    }
    else {
        az network vnet subnet update `
            --resource-group $ResourceGroup `
            --vnet-name $VnetName `
            --name $PrivateEndpointSubnetName `
            --private-endpoint-network-policies Disabled `
            --only-show-errors `
            --output none
    }
}

function Ensure-PrivateDnsZoneAndLink {
    $zoneExists = az network private-dns zone list --resource-group $ResourceGroup --query "[?name=='$PrivateDnsZoneName'].name | [0]" -o tsv
    if (-not $zoneExists) {
        Write-Host "Creating private DNS zone $PrivateDnsZoneName..."
        az network private-dns zone create `
            --resource-group $ResourceGroup `
            --name $PrivateDnsZoneName `
            --only-show-errors `
            --output none
    }

    $linkExists = az network private-dns link vnet list --resource-group $ResourceGroup --zone-name $PrivateDnsZoneName --query "[?name=='$PrivateDnsLinkName'].name | [0]" -o tsv
    if (-not $linkExists) {
        Write-Host "Linking private DNS zone to VNet..."
        az network private-dns link vnet create `
            --resource-group $ResourceGroup `
            --zone-name $PrivateDnsZoneName `
            --name $PrivateDnsLinkName `
            --virtual-network $VnetName `
            --registration-enabled false `
            --only-show-errors `
            --output none
    }
}

function Ensure-StoragePrivateEndpoint {
    $storageId = az storage account show --name $StorageAccountName --resource-group $ResourceGroup --query id -o tsv
    if (-not $storageId) {
        throw "Storage account '$StorageAccountName' not found in resource group '$ResourceGroup'."
    }

    $subnetId = az network vnet subnet show --resource-group $ResourceGroup --vnet-name $VnetName --name $PrivateEndpointSubnetName --query id -o tsv
    if (-not $subnetId) {
        throw "Private endpoint subnet '$PrivateEndpointSubnetName' not found."
    }

    $peExists = az network private-endpoint list --resource-group $ResourceGroup --query "[?name=='$PrivateEndpointName'].name | [0]" -o tsv
    if (-not $peExists) {
        Write-Host "Creating private endpoint $PrivateEndpointName..."
        az network private-endpoint create `
            --resource-group $ResourceGroup `
            --location $Location `
            --name $PrivateEndpointName `
            --subnet $subnetId `
            --private-connection-resource-id $storageId `
            --group-id blob `
            --connection-name $PrivateEndpointConnectionName `
            --only-show-errors `
            --output none
    }

    $zoneGroupExists = az network private-endpoint dns-zone-group list --resource-group $ResourceGroup --endpoint-name $PrivateEndpointName --query "[?name=='$PrivateDnsZoneGroupName'].name | [0]" -o tsv
    if (-not $zoneGroupExists) {
        Write-Host "Creating private DNS zone-group for private endpoint..."
        az network private-endpoint dns-zone-group create `
            --resource-group $ResourceGroup `
            --endpoint-name $PrivateEndpointName `
            --name $PrivateDnsZoneGroupName `
            --private-dns-zone $PrivateDnsZoneName `
            --zone-name "zoneblob" `
            --only-show-errors `
            --output none
    }
}

function Ensure-WebAppVnetIntegration {
    $subnetResourceId = az network vnet subnet show --resource-group $ResourceGroup --vnet-name $VnetName --name $IntegrationSubnetName --query id -o tsv
    if (-not $subnetResourceId) {
        throw "Integration subnet '$IntegrationSubnetName' not found."
    }

    $integrationExists = az webapp vnet-integration list --resource-group $ResourceGroup --name $WebAppName --query "[?vnetResourceId=='$subnetResourceId'].name | [0]" -o tsv
    if (-not $integrationExists) {
        Write-Host "Adding VNet integration for web app $WebAppName..."
        az webapp vnet-integration add `
            --resource-group $ResourceGroup `
            --name $WebAppName `
            --vnet $VnetName `
            --subnet $IntegrationSubnetName `
            --only-show-errors `
            --output none
    }
}

function Configure-WebAppSettings {
    Write-Host "Applying App Service settings for private networking..."
    az webapp config appsettings set `
        --resource-group $ResourceGroup `
        --name $WebAppName `
        --settings `
            WEBSITE_VNET_ROUTE_ALL=1 `
            WEBSITE_DNS_SERVER=168.63.129.16 `
            MEDIA_DISK=azure `
            MEDIA_FALLBACK_TO_PUBLIC=false `
            MEDIA_STRICT_MODE=true `
        --only-show-errors `
        --output none

    if ($DisableStoragePublicNetworkAccess.IsPresent) {
        Write-Host "Disabling public network access on storage account..."
        az storage account update `
            --resource-group $ResourceGroup `
            --name $StorageAccountName `
            --public-network-access Disabled `
            --only-show-errors `
            --output none
    }

    Write-Host "Restarting web app..."
    az webapp restart `
        --resource-group $ResourceGroup `
        --name $WebAppName `
        --only-show-errors `
        --output none
}

Confirm-AzureSession
Ensure-Vnet
Ensure-IntegrationSubnet
Ensure-PrivateEndpointSubnet
Ensure-PrivateDnsZoneAndLink
Ensure-StoragePrivateEndpoint
Ensure-WebAppVnetIntegration
Configure-WebAppSettings

Write-Host "Done. Azure private Blob networking is configured for $WebAppName."
