Write-Host ""
Write-Host "Oskaraz Suite Build" -ForegroundColor Cyan
Write-Host ""

$ProjectRoot = Split-Path $PSScriptRoot -Parent
$Source = Join-Path $ProjectRoot "packages\component\com_oskarazsuite"
$Dist = Join-Path $ProjectRoot "dist"
$Zip = Join-Path $Dist "com_oskarazsuite.zip"
$Manifest = Join-Path $Source "oskarazsuite.xml"

if (!(Test-Path $Manifest)) {
    Write-Host "ERROR: Manifest not found: $Manifest" -ForegroundColor Red
    exit 1
}

if (Test-Path $Dist) {
    Remove-Item $Dist -Recurse -Force
}

New-Item -ItemType Directory -Path $Dist | Out-Null

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$archive = [System.IO.Compression.ZipFile]::Open($Zip, 'Create')

try {
    # Manifest first
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
        $archive,
        $Manifest,
        "oskarazsuite.xml",
        [System.IO.Compression.CompressionLevel]::Optimal
    ) | Out-Null

    Get-ChildItem $Source -Recurse -File |
        Where-Object { $_.FullName -ne $Manifest } |
        ForEach-Object {
            $relative = $_.FullName.Substring($Source.Length + 1).Replace('\', '/')

            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $archive,
                $_.FullName,
                $relative,
                [System.IO.Compression.CompressionLevel]::Optimal
            ) | Out-Null
        }
}
finally {
    $archive.Dispose()
}

Write-Host "ZIP created:" -ForegroundColor Green
Write-Host $Zip

Write-Host ""
Write-Host "ZIP content check:" -ForegroundColor Yellow

[System.IO.Compression.ZipFile]::OpenRead($Zip).Entries |
    Select-Object -First 10 |
    ForEach-Object { Write-Host $_.FullName }

Write-Host ""
Write-Host "Build completed." -ForegroundColor Green