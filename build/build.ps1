Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "      Oskaraz Suite Build System"
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""

$Version = "0.1.0"

$ProjectRoot = Split-Path $PSScriptRoot -Parent
$Dist = Join-Path $ProjectRoot "dist"

if (!(Test-Path $Dist))
{
    New-Item -ItemType Directory -Path $Dist | Out-Null
}

Write-Host "Project : $ProjectRoot"
Write-Host "Version : $Version"
Write-Host "Output  : $Dist"

Write-Host ""
Write-Host "Build completed (prototype)." -ForegroundColor Green