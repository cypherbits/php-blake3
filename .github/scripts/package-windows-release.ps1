[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string] $PhpVersion,

    [string] $SourceDir = 'artifacts',

    [string] $OutputDir = 'windows-release'
)

$ErrorActionPreference = 'Stop'

$archive = Get-ChildItem -Path $SourceDir -Filter 'php_blake3-*.zip' -File | Select-Object -First 1
if ($null -eq $archive) {
    throw "No php_blake3 build archive found in '$SourceDir'."
}

$tempDir = Join-Path ([System.IO.Path]::GetTempPath()) ("php-blake3-package-" + [guid]::NewGuid().ToString('N'))
try {
    $extractDir = Join-Path $tempDir 'extracted'
    $packageDir = Join-Path $tempDir 'package'
    New-Item -ItemType Directory -Path $extractDir -Force | Out-Null
    New-Item -ItemType Directory -Path $packageDir -Force | Out-Null

    Expand-Archive -Path $archive.FullName -DestinationPath $extractDir -Force

    $dll = Get-ChildItem -Path $extractDir -Filter '*.dll' -File | Select-Object -First 1
    if ($null -eq $dll) {
        throw "No extension DLL found in '$($archive.FullName)'."
    }

    Copy-Item -Path $dll.FullName -Destination (Join-Path $packageDir 'php_blake3.dll')

    $license = Join-Path $extractDir 'LICENSE'
    if (Test-Path -Path $license -PathType Leaf) {
        Copy-Item -Path $license -Destination (Join-Path $packageDir 'LICENSE')
    }

    New-Item -ItemType Directory -Path $OutputDir -Force | Out-Null
    $assetName = 'blake3-windows-php{0}-nts-x64.zip' -f $PhpVersion
    $assetPath = Join-Path $OutputDir $assetName
    if (Test-Path -Path $assetPath) {
        Remove-Item -Path $assetPath -Force
    }

    Compress-Archive -Path (Join-Path $packageDir '*') -DestinationPath $assetPath -Force

    Write-Output $assetPath
} finally {
    if (Test-Path -Path $tempDir) {
        Remove-Item -Path $tempDir -Recurse -Force
    }
}
