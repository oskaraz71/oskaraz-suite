param(
    [Parameter(Mandatory = $true)]
    [string]$ProjectRoot,

    [Parameter(Mandatory = $true)]
    [string]$ProductId
)

$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "common.ps1")

$products = Get-Products $ProjectRoot
$product = $products | Where-Object { $_.id -eq $ProductId } | Select-Object -First 1

if (-not $product) {
    throw "Nežinomas produkto ID: $ProductId"
}

$source = Resolve-ProductSource $product $ProjectRoot

if (-not (Test-Path $source)) {
    throw "Nerastas produkto katalogas: $source"
}

$reportDir = Join-Path $ProjectRoot "build\reports"
New-Item -ItemType Directory -Path $reportDir -Force | Out-Null

$reportFile = Join-Path $reportDir ($product.id + "-audit-" + (Get-Date -Format "yyyyMMdd-HHmmss") + ".txt")
$lines = New-Object System.Collections.Generic.List[string]

function Add-ReportLine([string]$Text = "") {
    $lines.Add($Text)
    Write-Host $Text
}

Add-ReportLine ("PRODUKTO AUDITAS: " + $product.name)
Add-ReportLine ("Kelias: " + $source)
Add-ReportLine ("Data: " + (Get-Date -Format "yyyy-MM-dd HH:mm:ss"))
Add-ReportLine ("=" * 80)
Add-ReportLine ""

Add-ReportLine "1. ŠAKNIES TURINYS"

Get-ChildItem -Path $source -Force |
    Sort-Object -Property @{Expression = { $_.PSIsContainer }; Descending = $true}, @{Expression = { $_.Name }; Descending = $false} |
    ForEach-Object {
        $kind = if ($_.PSIsContainer) { "[DIR] " } else { "[FILE]" }
        Add-ReportLine ("{0} {1}" -f $kind, $_.Name)
    }

Add-ReportLine ""
Add-ReportLine ("=" * 80)
Add-ReportLine "2. MANIFESTAI"

$manifests = @(Get-JoomlaManifests $source)

if ($manifests.Count -eq 0) {
    Add-ReportLine "KLAIDA: nerastas manifestas."
}
else {
    foreach ($manifest in $manifests) {
        Add-ReportLine ("Manifestas: " + $manifest.Name)

        try {
            [xml]$xml = Get-Content -Path $manifest.FullName -Raw -Encoding UTF8
            Add-ReportLine ("  tipas: " + $xml.extension.type)
            Add-ReportLine ("  name: " + $xml.extension.name)
            Add-ReportLine ("  version: " + $xml.extension.version)
            $namespaceNode = $xml.SelectSingleNode('/extension/namespace')
            if ($null -ne $namespaceNode) { Add-ReportLine ("  namespace: " + $namespaceNode.InnerText) }
            $adminFilesNode = $xml.SelectSingleNode('/extension/administration/files')
            if ($null -ne $adminFilesNode) { Add-ReportLine ("  administration/files folder: " + $adminFilesNode.GetAttribute('folder')) }
        }
        catch {
            Add-ReportLine ("  XML klaida: " + $_.Exception.Message)
        }
    }
}

if ($manifests.Count -gt 1) {
    Add-ReportLine ""
    Add-ReportLine "KLAIDA: produkto šaknyje rasti keli manifestai."
}

Add-ReportLine ""
Add-ReportLine ("=" * 80)
Add-ReportLine "3. KONFIGŪRACIJOS MANIFESTAS"

$expectedManifest = Join-Path $source $product.manifest

if (Test-Path $expectedManifest) {
    Add-ReportLine ("RASTAS: " + $product.manifest)
}
else {
    Add-ReportLine ("KLAIDA: nerastas products.json nurodytas manifestas: " + $product.manifest)
}

Add-ReportLine ""
Add-ReportLine ("=" * 80)
Add-ReportLine "4. DUBLIUOJAMI ADMIN KATALOGAI"

$adminPath = Join-Path $source "admin"
$folders = @("language", "services", "sql", "src", "tmpl")

foreach ($folder in $folders) {
    $rootPath = Join-Path $source $folder
    $nestedPath = Join-Path $adminPath $folder
    $rootExists = Test-Path $rootPath
    $nestedExists = Test-Path $nestedPath

    Add-ReportLine ("{0}: šaknis={1}; admin={2}" -f $folder, $rootExists, $nestedExists)

    if ($rootExists -and $nestedExists) {
        Add-ReportLine ("  ĮSPĖJIMAS: katalogas dubliuojamas.")
    }
}

Add-ReportLine ""
Add-ReportLine ("=" * 80)
Add-ReportLine "5. PHP SINTAKSĖ"

$phpResult = Test-PhpSyntax $source

if (-not $phpResult.Available) {
    Add-ReportLine "PHP CLI nerastas PATH aplinkoje."
}
elseif ($phpResult.Errors.Count -gt 0) {
    Add-ReportLine ("PHP sintaksės klaidų: " + $phpResult.Errors.Count)
    foreach ($errorItem in $phpResult.Errors) {
        Add-ReportLine ("  " + $errorItem)
    }
}
else {
    Add-ReportLine ("PHP sintaksė tvarkinga. Patikrinta failų: " + $phpResult.Checked)
}

$lines | Set-Content -Path $reportFile -Encoding UTF8
Show-Success ("Ataskaita sukurta: " + $reportFile)
Start-Process notepad.exe $reportFile
