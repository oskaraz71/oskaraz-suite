Set-StrictMode -Version Latest

function Show-Info([string]$Message) {
    Write-Host $Message -ForegroundColor Cyan
}

function Show-Success([string]$Message) {
    Write-Host $Message -ForegroundColor Green
}

function Show-Warning([string]$Message) {
    Write-Host $Message -ForegroundColor Yellow
}

function Get-Products([string]$ProjectRoot) {
    $configPath = Join-Path $ProjectRoot "build\products.json"

    if (-not (Test-Path $configPath)) {
        throw "Nerastas produktų registras: $configPath"
    }

    $config = Get-Content -Path $configPath -Raw -Encoding UTF8 | ConvertFrom-Json

    return @($config.products)
}

function Resolve-ProductSource($Product, [string]$ProjectRoot) {
    return [System.IO.Path]::GetFullPath(
        (Join-Path $ProjectRoot ([string]$Product.source))
    )
}

function Get-ManifestVersion {
    param(
        [Parameter(Mandatory = $true)]
        [string]$ManifestPath
    )

    if (-not (Test-Path $ManifestPath)) {
        throw "Manifestas nerastas: $ManifestPath"
    }

    [xml]$xml = Get-Content `
        -Path $ManifestPath `
        -Raw `
        -Encoding UTF8

    $versionNode = $xml.SelectSingleNode("/extension/version")

    if ($null -eq $versionNode) {
        throw "Manifeste nerastas /extension/version elementas: $ManifestPath"
    }

    $version = [string]$versionNode.InnerText

    if ([string]::IsNullOrWhiteSpace($version)) {
        throw "Manifeste nenurodyta produkto versija: $ManifestPath"
    }

    return $version.Trim()
}

function Set-ManifestVersion {
    param(
        [Parameter(Mandatory = $true)]
        [string]$ManifestPath,

        [Parameter(Mandatory = $true)]
        [string]$Version
    )

    if (-not (Test-Path $ManifestPath)) {
        throw "Manifestas nerastas: $ManifestPath"
    }

    [xml]$xml = Get-Content `
        -Path $ManifestPath `
        -Raw `
        -Encoding UTF8

    $versionNode = $xml.SelectSingleNode("/extension/version")

    if ($null -eq $versionNode) {
        throw "Manifeste nerastas /extension/version elementas: $ManifestPath"
    }

    $versionNode.InnerText = [string]$Version

    $settings = [System.Xml.XmlWriterSettings]::new()
    $settings.Indent = $true
    $settings.IndentChars = "    "
    $settings.Encoding = [System.Text.UTF8Encoding]::new($false)

    $writer = [System.Xml.XmlWriter]::Create(
        $ManifestPath,
        $settings
    )

    try {
        $xml.Save($writer)
    }
    finally {
        $writer.Dispose()
    }
}

function Test-PhpSyntax([string]$SourcePath) {
    $php = Get-Command php -ErrorAction SilentlyContinue

    if (-not $php) {
        return [pscustomobject]@{
            Available = $false
            Errors    = @()
            Checked   = 0
        }
    }

    $errors = New-Object System.Collections.Generic.List[string]
    $files = @(
        Get-ChildItem `
            -Path $SourcePath `
            -Filter "*.php" `
            -File `
            -Recurse
    )

    foreach ($file in $files) {
        $result = & php -l $file.FullName 2>&1

        if ($LASTEXITCODE -ne 0) {
            $errors.Add(($result -join " "))
        }
    }

    return [pscustomobject]@{
        Available = $true
        Errors    = @($errors)
        Checked   = $files.Count
    }
}

function Get-JoomlaManifests([string]$SourcePath) {
    return @(
        Get-ChildItem `
            -Path $SourcePath `
            -Filter "*.xml" `
            -File |
        Where-Object {
            Select-String `
                -Path $_.FullName `
                -Pattern '<extension\s+type="(component|plugin|package|library)"' `
                -Quiet
        }
    )
}

function New-CleanTempDirectory([string]$Prefix) {
    $path = Join-Path `
        $env:TEMP `
        ($Prefix + "-" + [guid]::NewGuid().ToString("N"))

    New-Item `
        -ItemType Directory `
        -Path $path `
        -Force |
    Out-Null

    return $path
}

function Test-IsExcluded([System.IO.FileSystemInfo]$Item) {
    $excludedDirectories = @(
        ".git",
        ".github",
        ".idea",
        ".vscode",
        "node_modules",
        "dist",
        "build",
        "backup",
        "backups"
    )

    $excludedExtensions = @(
        ".bak",
        ".tmp",
        ".log",
        ".ps1"
    )

    $excludedNames = @(
        "Thumbs.db",
        ".DS_Store"
    )

    if ($Item.PSIsContainer) {
        return $excludedDirectories -contains $Item.Name
    }

    if ($excludedExtensions -contains $Item.Extension.ToLowerInvariant()) {
        return $true
    }

    return $excludedNames -contains $Item.Name
}

function Copy-CleanDirectoryContent(
    [string]$SourcePath,
    [string]$DestinationPath
) {
    New-Item `
        -ItemType Directory `
        -Path $DestinationPath `
        -Force |
    Out-Null

    foreach ($item in Get-ChildItem -Path $SourcePath -Force) {
        if (Test-IsExcluded $item) {
            continue
        }

        Copy-Item `
            -Path $item.FullName `
            -Destination $DestinationPath `
            -Recurse `
            -Force
    }
}

function Copy-SelectedFoldersToAdminLayout(
    [string]$SourcePath,
    [string]$DestinationPath,
    [string]$ManifestName
) {
    New-Item `
        -ItemType Directory `
        -Path $DestinationPath `
        -Force |
    Out-Null

    Copy-Item `
        -Path (Join-Path $SourcePath $ManifestName) `
        -Destination (Join-Path $DestinationPath $ManifestName) `
        -Force

    $adminDestination = Join-Path $DestinationPath "admin"

    New-Item `
        -ItemType Directory `
        -Path $adminDestination `
        -Force |
    Out-Null

    $adminFolders = @(
        "services",
        "src",
        "tmpl",
        "sql",
        "language"
    )

    foreach ($folder in $adminFolders) {
        $folderSource = Join-Path $SourcePath $folder

        if (-not (Test-Path $folderSource)) {
            throw "Trūksta administracinio šaltinio katalogo: $folderSource"
        }

        Copy-Item `
            -Path $folderSource `
            -Destination $adminDestination `
            -Recurse `
            -Force
    }

    foreach ($optional in @("site", "media")) {
        $optionalSource = Join-Path $SourcePath $optional

        if (Test-Path $optionalSource) {
            Copy-Item `
                -Path $optionalSource `
                -Destination $DestinationPath `
                -Recurse `
                -Force
        }
    }
}

function New-JoomlaZip(
    [string]$SourceDirectory,
    [string]$ZipPath
) {
    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem

    if (Test-Path $ZipPath) {
        Remove-Item $ZipPath -Force
    }

    $stream = [System.IO.File]::Open(
        $ZipPath,
        [System.IO.FileMode]::CreateNew
    )

    try {
        $archive = New-Object System.IO.Compression.ZipArchive(
            $stream,
            [System.IO.Compression.ZipArchiveMode]::Create,
            $false
        )

        try {
            $files = @(
                Get-ChildItem `
                    -Path $SourceDirectory `
                    -File `
                    -Recurse
            )

            foreach ($file in $files) {
                $relativePath = $file.FullName.Substring(
                    $SourceDirectory.Length
                ).TrimStart("\", "/")

                $entryName = $relativePath.Replace("\", "/")

                $entry = $archive.CreateEntry(
                    $entryName,
                    [System.IO.Compression.CompressionLevel]::Optimal
                )

                $entryStream = $entry.Open()
                $fileStream = [System.IO.File]::OpenRead($file.FullName)

                try {
                    $fileStream.CopyTo($entryStream)
                }
                finally {
                    $fileStream.Dispose()
                    $entryStream.Dispose()
                }
            }
        }
        finally {
            $archive.Dispose()
        }
    }
    finally {
        $stream.Dispose()
    }
}

function Get-ZipEntryNames([string]$ZipPath) {
    Add-Type -AssemblyName System.IO.Compression.FileSystem

    $archive = [System.IO.Compression.ZipFile]::OpenRead($ZipPath)

    try {
        return @(
            $archive.Entries |
            ForEach-Object {
                $_.FullName
            }
        )
    }
    finally {
        $archive.Dispose()
    }
}

function Test-ZipManifest(
    [string]$ZipPath,
    [string]$ManifestName
) {
    $entries = @(Get-ZipEntryNames $ZipPath)

    return @(
        $entries |
        Where-Object {
            $_ -eq $ManifestName
        }
    ).Count -eq 1
}

function Test-ZipUsesForwardSlashes([string]$ZipPath) {
    $entries = @(Get-ZipEntryNames $ZipPath)

    return @(
        $entries |
        Where-Object {
            $_ -match '\\'
        }
    ).Count -eq 0
}