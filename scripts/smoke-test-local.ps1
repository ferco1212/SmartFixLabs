param(
    [string]$BaseUrl = "http://localhost:8000"
)

$ErrorActionPreference = "Stop"

function Assert-Status200 {
    param(
        [string]$Url
    )

    $response = Invoke-WebRequest -Uri $Url -UseBasicParsing -TimeoutSec 45
    if ($response.StatusCode -ne 200) {
        throw "Expected HTTP 200 for $Url, got $($response.StatusCode)"
    }
    return $response
}

Write-Host "Running smoke test against $BaseUrl"

$homeResp = Assert-Status200 "$BaseUrl/"
$login = Assert-Status200 "$BaseUrl/login"
$track = Assert-Status200 "$BaseUrl/track"
$robots = Assert-Status200 "$BaseUrl/robots.txt"
$sitemap = Assert-Status200 "$BaseUrl/sitemap.xml"
$bootstrap = Assert-Status200 "$BaseUrl/vendor/bootstrap/css/bootstrap.min.css"
$fontawesome = Assert-Status200 "$BaseUrl/vendor/fontawesome/css/all.min.css"

$requiredHomeMarkers = @(
    "SmartFixLabs",
    "Preguntas Frecuentes",
    "Soporte",
    "vendor/bootstrap/css/bootstrap.min.css",
    "vendor/fontawesome/css/all.min.css"
)

foreach ($marker in $requiredHomeMarkers) {
    if ($homeResp.Content -notmatch [regex]::Escape($marker)) {
        throw "Home page missing marker: $marker"
    }
}

$requiredSitemapMarkers = @(
    "<urlset",
    "<loc>",
    "<changefreq>daily</changefreq>"
)

foreach ($marker in $requiredSitemapMarkers) {
    if ($sitemap.Content -notmatch [regex]::Escape($marker)) {
        throw "Sitemap missing marker: $marker"
    }
}

if ($robots.Content -notmatch "Sitemap: ") {
    throw "robots.txt does not include Sitemap directive"
}

Write-Host ""
Write-Host "Smoke test passed."
Write-Host "Home        : $($homeResp.StatusCode)"
Write-Host "Login       : $($login.StatusCode)"
Write-Host "Track       : $($track.StatusCode)"
Write-Host "Robots      : $($robots.StatusCode)"
Write-Host "Sitemap     : $($sitemap.StatusCode)"
Write-Host "Bootstrap   : $($bootstrap.StatusCode)"
Write-Host "FontAwesome : $($fontawesome.StatusCode)"
