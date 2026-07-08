$Root = Split-Path -Parent $PSScriptRoot
$Releases = Join-Path $Root "releases"

if (!(Test-Path $Releases)) {
    New-Item -ItemType Directory -Path $Releases | Out-Null
}

Write-Host "Oskaraz Suite Build"
Write-Host "Root: $Root"
Write-Host "Releases: $Releases"

Write-Host "Build system initialized."