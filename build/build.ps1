param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)

$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "common.ps1")

Add-Type -AssemblyName Microsoft.VisualBasic
Add-Type -AssemblyName System.Windows.Forms

$products = @(Get-Products $ProjectRoot)
$available = @($products | Where-Object {
    $_.enabled -eq $true -and (Test-Path (Resolve-ProductSource $_ $ProjectRoot))
})

if ($available.Count -eq 0) {
    throw "Nerastas nė vienas įjungtas produktas."
}

$menu = New-Object System.Text.StringBuilder
[void]$menu.AppendLine("Pasirink produktą:")
[void]$menu.AppendLine("")

for ($i = 0; $i -lt $available.Count; $i++) {
    [void]$menu.AppendLine(("{0}. {1} [{2}]" -f ($i + 1), $available[$i].name, $available[$i].shortName))
}

[void]$menu.AppendLine("")
[void]$menu.AppendLine("A. Audituoti visus įjungtus produktus")

$choice = [Microsoft.VisualBasic.Interaction]::InputBox(
    $menu.ToString(),
    "Oskaraz Build sistema",
    "1"
)

if ([string]::IsNullOrWhiteSpace($choice)) {
    exit 0
}

if ($choice.Trim().ToUpperInvariant() -eq "A") {
    foreach ($product in $available) {
        & powershell.exe -NoProfile -ExecutionPolicy Bypass `
            -File (Join-Path $PSScriptRoot "audit-product.ps1") `
            -ProjectRoot $ProjectRoot `
            -ProductId $product.id
    }

    exit 0
}

$number = 0

if (-not [int]::TryParse($choice.Trim(), [ref]$number)) {
    throw "Netinkamas pasirinkimas."
}

if ($number -lt 1 -or $number -gt $available.Count) {
    throw "Pasirinkimas už leistinų ribų."
}

$product = $available[$number - 1]
$manifestPath = Join-Path (Resolve-ProductSource $product $ProjectRoot) $product.manifest
$manifestVersion = if (Test-Path $manifestPath) {
    Get-ManifestVersion $manifestPath
}
else {
    "1.0.0"
}

$version = [Microsoft.VisualBasic.Interaction]::InputBox(
    "Įrašyk versiją:",
    ($product.name + " – versija"),
    $manifestVersion
)

if ([string]::IsNullOrWhiteSpace($version)) {
    exit 0
}

$modeChoice = [System.Windows.Forms.MessageBox]::Show(
    "Yes – Standalone paketas`nNo – Rollback paketas`nCancel – Atšaukti",
    ($product.name + " – paketo tipas"),
    [System.Windows.Forms.MessageBoxButtons]::YesNoCancel,
    [System.Windows.Forms.MessageBoxIcon]::Question
)

if ($modeChoice -eq [System.Windows.Forms.DialogResult]::Cancel) {
    exit 0
}

$mode = if ($modeChoice -eq [System.Windows.Forms.DialogResult]::No) {
    "rollback"
}
else {
    "standalone"
}

$updateVersion = [System.Windows.Forms.MessageBox]::Show(
    "Ar automatiškai pakeisti versiją manifesto faile į " + $version + "?",
    "Manifesto versija",
    [System.Windows.Forms.MessageBoxButtons]::YesNo,
    [System.Windows.Forms.MessageBoxIcon]::Question
)

$args = @(
    "-NoProfile",
    "-ExecutionPolicy", "Bypass",
    "-File", (Join-Path $PSScriptRoot "build-product.ps1"),
    "-ProjectRoot", $ProjectRoot,
    "-ProductId", $product.id,
    "-Version", $version,
    "-Mode", $mode
)

if ($updateVersion -eq [System.Windows.Forms.DialogResult]::Yes) {
    $args += "-UpdateManifestVersion"
}

& powershell.exe @args

if ($LASTEXITCODE -ne 0) {
    throw "Paketo kūrimas nepavyko."
}
