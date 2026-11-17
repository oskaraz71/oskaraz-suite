param([string]$Version='0.3.4')
$ErrorActionPreference='Stop'
if($Version -notmatch '^\d+\.\d+\.\d+$'){throw 'Invalid version'}
$root=Split-Path $PSScriptRoot -Parent
$stage=Join-Path ([IO.Path]::GetTempPath()) ('osuite-vilnius-'+[guid]::NewGuid())
New-Item -ItemType Directory -Path $stage | Out-Null
Copy-Item (Join-Path $root 'build') $stage -Recurse
foreach($rel in @('packages/component/com_opranesimai','packages/plugins/task/opranesimai','packages/package/pkg_opranesimai')){
 $dest=Join-Path $stage $rel
 New-Item -ItemType Directory -Path (Split-Path $dest -Parent) -Force | Out-Null
 Copy-Item (Join-Path $root $rel) $dest -Recurse
}
$app=Join-Path $stage 'packages/component/com_opranesimai/media/app'
$utf8=New-Object Text.UTF8Encoding($false)
foreach($name in @('index.html','sw.js')){
 $path=Join-Path $app $name
 $text=[IO.File]::ReadAllText($path).Replace('Jūsų bendruomenės naujienos ir pranešimai','Vilniaus demokratų naujienos ir pranešimai')
 $text=$text -replace '0\.3\.2',($Version+'-vilnius')
 [IO.File]::WriteAllText($path,$text,$utf8)
}
Add-Type -AssemblyName System.Drawing
$src=[Drawing.Image]::FromFile((Join-Path $root 'branding/vilniaus-demokratai/logo-approved.png'))
foreach($size in @(192,512)){
 $bmp=New-Object Drawing.Bitmap($size,$size)
 $g=[Drawing.Graphics]::FromImage($bmp)
 $g.Clear([Drawing.Color]::Transparent)
 $g.InterpolationMode=[Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
 $width=[int]($size*0.76);$height=[int]($width*$src.Height/$src.Width)
 $g.DrawImage($src,[int](($size-$width)/2),[int](($size-$height)/2),$width,$height)
 $bmp.Save((Join-Path $app "icon-$size.png"),[Drawing.Imaging.ImageFormat]::Png)
 $g.Dispose();$bmp.Dispose()
}
$src.Dispose()
# Separate home-screen assets: preserve original in-app and notification icons.
foreach($size in @(192,512)){
 $icon=New-Object Drawing.Bitmap((Join-Path $app "icon-$size.png"))
 for($y=0;$y -lt $icon.Height;$y++){
  for($x=0;$x -lt $icon.Width;$x++){
   $pixel=$icon.GetPixel($x,$y)
   if($pixel.A -gt 0 -and $pixel.B -gt $pixel.G -and $pixel.B -gt $pixel.R){
    $icon.SetPixel($x,$y,[Drawing.Color]::FromArgb($pixel.A,255,255,255))
   }
  }
 }
 $icon.Save((Join-Path $app "home-white-$size.png"),[Drawing.Imaging.ImageFormat]::Png)
 $icon.Dispose()
}
$path=Join-Path $app 'index.html'
$text=[IO.File]::ReadAllText($path).Replace('rel="apple-touch-icon" href="icon-192.png"','rel="apple-touch-icon" href="home-white-192.png"')
[IO.File]::WriteAllText($path,$text,$utf8)
$path=Join-Path $app 'sw.js'
$text=[IO.File]::ReadAllText($path).Replace("'./manifest.webmanifest',","'./manifest.webmanifest','./home-white-192.png','./home-white-512.png',")
[IO.File]::WriteAllText($path,$text,$utf8)
$p=Join-Path $app 'manifest.webmanifest'
$m=[IO.File]::ReadAllText($p)|ConvertFrom-Json
$m.icons[0].src='home-white-192.png';$m.icons[1].src='home-white-512.png'
$m.name='oPranešimai';$m.short_name='oPranešimai';$m.icons[1].purpose='any'
[IO.File]::WriteAllText($p,($m|ConvertTo-Json -Depth 6),$utf8)
& (Join-Path $stage 'build/build-product.ps1') -ProjectRoot $stage -ProductId notifications_full -Version $Version -UpdateManifestVersion -NoOpen
$out=Join-Path $root 'dist/vilniaus-demokratai'
New-Item -ItemType Directory -Path $out -Force | Out-Null
Copy-Item (Join-Path $stage "dist/standalone/pkg_opranesimai-$Version.zip") (Join-Path $out "pkg_opranesimai-$Version-vilnius.zip") -Force
Write-Host "Sukurta: $out\pkg_opranesimai-$Version-vilnius.zip"
