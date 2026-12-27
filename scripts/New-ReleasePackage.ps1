[CmdletBinding()]
param(
    [string] $OutputPath,
    [switch] $Force
)

$ErrorActionPreference = 'Stop'

$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$version = (Get-Content -LiteralPath (Join-Path $repoRoot 'VERSION') -Raw).Trim()

if ([string]::IsNullOrWhiteSpace($version)) {
    throw 'VERSION is empty.'
}

$buildManifest = Join-Path $repoRoot 'public/build/manifest.json'
if (-not (Test-Path -LiteralPath $buildManifest -PathType Leaf)) {
    throw 'Built assets are missing. Run `npm ci` and `npm run build` first.'
}

if ([string]::IsNullOrWhiteSpace($OutputPath)) {
    $OutputPath = Join-Path $repoRoot "dist/HelpDeskAI-$version.zip"
} elseif (-not [System.IO.Path]::IsPathRooted($OutputPath)) {
    $OutputPath = Join-Path $repoRoot $OutputPath
}

$OutputPath = [System.IO.Path]::GetFullPath($OutputPath)
if ([System.IO.Path]::GetFileName($OutputPath) -ieq 'helpdeskai.zip') {
    throw 'Refusing to overwrite the protected user archive helpdeskai.zip. Choose a different output path.'
}

if (Test-Path -LiteralPath $OutputPath) {
    if (-not $Force) {
        throw "Output already exists: $OutputPath. Choose another path or pass -Force to replace it."
    }

    Remove-Item -LiteralPath $OutputPath -Force
}

$outputDirectory = Split-Path -Parent $OutputPath
New-Item -ItemType Directory -Path $outputDirectory -Force | Out-Null

$staging = Join-Path ([System.IO.Path]::GetTempPath()) "helpdeskai-release-$([guid]::NewGuid().ToString('N'))"
New-Item -ItemType Directory -Path $staging | Out-Null

$excludedPatterns = @(
    '^\.git/',
    '^vendor/',
    '^node_modules/',
    '^dist/',
    '^database/[^/]+\.(sqlite|sqlite3|db)$',
    '^storage/logs/',
    '^storage/framework/(cache|sessions|testing|views)/',
    '^storage/app/backups/',
    '^storage/app/(private|public|uploads)/(?!\.gitignore$)',
    '^storage/.*\.(sqlite|sqlite3|db)$',
    '^public/[a-f0-9]{32}\.txt$',
    '^public/indexnow-key\.txt$',
    '^bootstrap/cache/[^/]+\.php$',
    '(^|/)\.license\.lock$',
    '(^|/)\.phpunit\.result\.cache$',
    '(^|/)[^/]*\.log$',
    '(^|/)[^/]+\.zip$',
    '^JANGAN_DIHAPUS\.md$',
    '^database/e2e\.sqlite$',
    '^storage/.*\.key$'
)

try {
    $trackedFiles = @(& git -C $repoRoot ls-files --cached)
    if ($LASTEXITCODE -ne 0) {
        throw 'Unable to list tracked project files with Git.'
    }

    $untrackedFiles = @(& git -C $repoRoot ls-files --others --exclude-standard)
    if ($LASTEXITCODE -ne 0) {
        throw 'Unable to list untracked project files with Git.'
    }

    $untrackedSet = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
    foreach ($file in $untrackedFiles) {
        [void] $untrackedSet.Add($file.Replace('\', '/'))
    }

    $files = @($trackedFiles + $untrackedFiles) |
        ForEach-Object { $_.Replace('\', '/') } |
        Where-Object { $_ } |
        Sort-Object -Unique

    foreach ($relativePath in $files) {
        $normalized = $relativePath.TrimStart('/')

        # Do not sweep arbitrary loose root files (notes, local instructions, etc.)
        # into a commercial archive. New untracked source files under project
        # directories are included.
        if (
            $untrackedSet.Contains($normalized) -and
            $normalized -notmatch '/' -and
            $normalized -ne 'playwright.config.js'
        ) {
            continue
        }

        if ($normalized -match '(^|/)\.env($|\.)' -and $normalized -ne '.env.example') {
            continue
        }

        if ($excludedPatterns | Where-Object { $normalized -match $_ }) {
            continue
        }

        $source = Join-Path $repoRoot ($normalized -replace '/', [System.IO.Path]::DirectorySeparatorChar)
        if (-not (Test-Path -LiteralPath $source -PathType Leaf)) {
            continue
        }

        $destination = Join-Path $staging ($normalized -replace '/', [System.IO.Path]::DirectorySeparatorChar)
        $destinationDirectory = Split-Path -Parent $destination
        New-Item -ItemType Directory -Path $destinationDirectory -Force | Out-Null
        Copy-Item -LiteralPath $source -Destination $destination
    }

    $sourceBuild = Join-Path $repoRoot 'public/build'
    $destinationBuild = Join-Path $staging 'public/build'
    New-Item -ItemType Directory -Path $destinationBuild -Force | Out-Null
    Copy-Item -Path (Join-Path $sourceBuild '*') -Destination $destinationBuild -Recurse -Force

    if (-not (Test-Path -LiteralPath (Join-Path $staging '.env.example') -PathType Leaf)) {
        throw '.env.example is missing from the package staging area.'
    }

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $archive = [System.IO.Compression.ZipFile]::Open(
        $OutputPath,
        [System.IO.Compression.ZipArchiveMode]::Create
    )
    try {
        $stagedFiles = Get-ChildItem -LiteralPath $staging -File -Recurse | Sort-Object -Property FullName
        foreach ($file in $stagedFiles) {
            $entryName = $file.FullName.Substring($staging.Length).TrimStart([char[]]@('\', '/')).Replace('\', '/')

            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $archive,
                $file.FullName,
                $entryName,
                [System.IO.Compression.CompressionLevel]::Optimal
            ) | Out-Null
        }
    } finally {
        $archive.Dispose()
    }

    $archive = [System.IO.Compression.ZipFile]::OpenRead($OutputPath)
    try {
        $normalizedEntries = @($archive.Entries | ForEach-Object { $_.FullName.Replace('\', '/') })
        $unsafeEntries = $normalizedEntries | Where-Object {
            ($_ -match '(^|/)\.env($|\.)' -and $_ -ne '.env.example') -or
            $_ -match '(^|/)(vendor|node_modules|logs|backups)/' -or
            ($_ -match '^storage/app/(private|public|uploads)/' -and $_ -notmatch '^storage/app/(private|public|uploads)/\.gitignore$') -or
            $_ -match '(^|/)public/(storage|uploads)/' -or
            $_ -match '(^|/)\.license\.lock$' -or
            $_ -match '(^|/)\.phpunit\.result\.cache$' -or
            $_ -match '(^|/)[^/]*\.(sqlite|sqlite3|db|log)$' -or
            $_ -match '(^|/)[^/]+\.zip$' -or
            $_ -match '^public/[a-f0-9]{32}\.txt$' -or
            $_ -match '^public/indexnow-key\.txt$'
        }

        if ($unsafeEntries) {
            Remove-Item -LiteralPath $OutputPath -Force
            throw "Package contains excluded runtime files: $($unsafeEntries -join ', ')"
        }
    } finally {
        $archive.Dispose()
    }

    $size = [math]::Round((Get-Item -LiteralPath $OutputPath).Length / 1MB, 2)
    Write-Host "Release package created: $OutputPath ($size MB)"
} finally {
    if (Test-Path -LiteralPath $staging) {
        Remove-Item -LiteralPath $staging -Recurse -Force
    }
}
