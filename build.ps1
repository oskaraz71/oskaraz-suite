param(
    [string]$ProjectRoot = $PSScriptRoot
)

$ErrorActionPreference = "Stop"

$Main = Join-Path $ProjectRoot "build\build.ps1"

if (-not (Test-Path $Main)) {
    throw "Nerastas pagrindinis build skriptas: $Main"
}

& powershell.exe -NoProfile -ExecutionPolicy Bypass -File $Main -ProjectRoot $ProjectRoot
exit $LASTEXITCODE
