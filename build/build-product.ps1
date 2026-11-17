param(
    [Parameter(Mandatory = $true)]
    [string]$ProjectRoot,

    [Parameter(Mandatory = $true)]
    [string]$ProductId,

    [Parameter(Mandatory = $true)]
    [string]$Version,

    [ValidateSet("standalone", "rollback")]
    [string]$Mode = "standalone",

    [switch]$UpdateManifestVersion,

    [switch]$NoOpen
)

$ErrorActionPreference = "Stop"

. (Join-Path $PSScriptRoot "common.ps1")

$products = @(Get-Products $ProjectRoot)

$product = $products |
    Where-Object { [string]$_.id -eq $ProductId } |
    Select-Object -First 1

if ($null -eq $product) {
    throw "Nežinomas produkto ID: $ProductId"
}

if ($null -eq $product.layout -or [string]::IsNullOrWhiteSpace([string]$product.layout)) {
    throw "Produkte '$ProductId' products.json faile nenurodytas layout."
}

$layout = ([string]$product.layout).Trim()

$source = Resolve-ProductSource `
    -Product $product `
    -ProjectRoot $ProjectRoot

if (-not (Test-Path -LiteralPath $source)) {
    throw "Nerastas produkto katalogas: $source"
}

if ($Version -notmatch '^[0-9A-Za-z._-]+$') {
    throw "Netinkamas versijos formatas: $Version"
}

$manifestName = [string]$product.manifest

if ([string]::IsNullOrWhiteSpace($manifestName)) {
    throw "Produkte '$ProductId' products.json faile nenurodytas manifestas."
}

$manifestPath = Join-Path $source $manifestName

if (-not (Test-Path -LiteralPath $manifestPath)) {
    throw "Nerastas nurodytas manifestas: $manifestPath"
}

$manifests = @(Get-JoomlaManifests $source)

if ($manifests.Count -ne 1) {
    $names = if ($manifests.Count -gt 0) {
        ($manifests | ForEach-Object { $_.Name }) -join ", "
    }
    else {
        "(nerasta)"
    }

    throw "Produkto šaknyje turi būti vienas manifestas. Rasta: $($manifests.Count). $names"
}

if ($manifests[0].Name -ne $manifestName) {
    throw "Rastas manifestas $($manifests[0].Name), tačiau products.json nurodo $manifestName."
}

$currentVersion = Get-ManifestVersion $manifestPath

if ($UpdateManifestVersion) {
    Set-ManifestVersion `
        -ManifestPath $manifestPath `
        -Version $Version
}
elseif ($currentVersion -ne $Version) {
    throw "Manifesto versija ($currentVersion) nesutampa su kuriama versija ($Version)."
}

Show-Info "Produktas: $([string]$product.name)"
Show-Info "Produkto ID: $ProductId"
Show-Info "Tipas: $([string]$product.type)"
Show-Info "Layout: $layout"
Show-Info "Šaltinis: $source"
Show-Info "Versija: $Version"

$phpResult = Test-PhpSyntax $source
$phpErrors = @($phpResult.Errors)

if ($phpResult.Available) {
    Show-Info "PHP sintaksė: patikrinta failų $($phpResult.Checked)"
}
else {
    Show-Warning "PHP CLI nerastas PATH aplinkoje. PHP sintaksės patikra praleista."
}

if ($phpResult.Available -and $phpErrors.Count -gt 0) {
    throw ("PHP sintaksės klaidos:`n" + ($phpErrors -join "`n"))
}

$targetDir = if ($Mode -eq "rollback") {
    Join-Path $ProjectRoot "dist\rollback"
}
else {
    Join-Path $ProjectRoot "dist\standalone"
}

New-Item `
    -ItemType Directory `
    -Path $targetDir `
    -Force |
    Out-Null

$suffix = if ($Mode -eq "rollback") {
    "-rollback-" + (Get-Date -Format "yyyyMMdd-HHmmss")
}
else {
    ""
}

$zipName = ([string]$product.packageName) +
    "-" +
    $Version +
    $suffix +
    ".zip"

$zipPath = Join-Path $targetDir $zipName

$temp = New-CleanTempDirectory (
    "oskaraz-" + [string]$product.id
)

try {
    switch ($layout) {
        "communication-bundle" {
            foreach ($childId in @("communication", "communication_task")) {
                $childArgs = @{
                    ProjectRoot = $ProjectRoot; ProductId = $childId; Version = $Version
                    Mode = "standalone"; NoOpen = $true
                }
                if ($UpdateManifestVersion) { $childArgs.UpdateManifestVersion = $true }
                & (Join-Path $PSScriptRoot "build-product.ps1") @childArgs
            }
            Copy-Item -LiteralPath $manifestPath -Destination (Join-Path $temp $manifestName)
            Copy-Item -LiteralPath (Join-Path $ProjectRoot "dist/standalone/com_memberreminders-$Version.zip") -Destination (Join-Path $temp "com_memberreminders.zip")
            Copy-Item -LiteralPath (Join-Path $ProjectRoot "dist/standalone/plg_task_okomunikacija-$Version.zip") -Destination (Join-Path $temp "plg_task_okomunikacija.zip")
            break
        }

        "notifications-bundle" {
            foreach ($childId in @("notifications", "notifications_task")) {
                $childArgs = @{
                    ProjectRoot = $ProjectRoot; ProductId = $childId; Version = $Version
                    Mode = "standalone"; NoOpen = $true
                }
                if ($UpdateManifestVersion) { $childArgs.UpdateManifestVersion = $true }
                & (Join-Path $PSScriptRoot "build-product.ps1") @childArgs
            }
            Copy-Item -LiteralPath $manifestPath -Destination (Join-Path $temp $manifestName)
            Copy-Item -LiteralPath (Join-Path $ProjectRoot "dist/standalone/com_opranesimai-$Version.zip") -Destination (Join-Path $temp "com_opranesimai.zip")
            Copy-Item -LiteralPath (Join-Path $ProjectRoot "dist/standalone/plg_task_opranesimai-$Version.zip") -Destination (Join-Path $temp "plg_task_opranesimai.zip")
            break
        }

        "component-root" {
            Copy-CleanDirectoryContent `
                -SourcePath $source `
                -DestinationPath $temp

            break
        }

        "component-admin-folder" {
            Copy-SelectedFoldersToAdminLayout `
                -SourcePath $source `
                -DestinationPath $temp `
                -ManifestName $manifestName

            break
        }

        "plugin-root" {
            Copy-CleanDirectoryContent `
                -SourcePath $source `
                -DestinationPath $temp

            break
        }

        "library-root" {
            Copy-CleanDirectoryContent `
                -SourcePath $source `
                -DestinationPath $temp

            break
        }

        default {
            throw "Nežinomas produkto layout: '$layout'. Produktas: '$ProductId'."
        }
    }

    New-JoomlaZip `
        -SourceDirectory $temp `
        -ZipPath $zipPath

    if (-not (Test-ZipManifest `
        -ZipPath $zipPath `
        -ManifestName $manifestName
    )) {
        throw "ZIP patikra nepavyko: manifestas nėra ZIP šaknyje arba dubliuojasi."
    }

    if (-not (Test-ZipUsesForwardSlashes `
        -ZipPath $zipPath
    )) {
        throw "ZIP patikra nepavyko: archyve aptikti Windows kelio skirtukai."
    }
}
finally {
    if (Test-Path -LiteralPath $temp) {
        Remove-Item `
            -LiteralPath $temp `
            -Recurse `
            -Force
    }
}

Show-Success "Sukurtas Joomla paketas: $zipPath"

if (-not $NoOpen) {
    Start-Process -FilePath "explorer.exe" -ArgumentList "/select,`"$zipPath`""
}