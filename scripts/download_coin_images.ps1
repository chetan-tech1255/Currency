param(
    [string]$ProjectRoot = "D:\xampp\htdocs\myProject",
    [int]$Limit = 0,
    [int]$PauseMs = 250,
    [bool]$GeneratePlaceholderOnFail = $false,
    [switch]$RefreshExisting,
    [switch]$DeleteWhenNoRealImage
)

$ErrorActionPreference = 'Stop'

$dataDir = Join-Path $ProjectRoot 'data'
$imagesDir = Join-Path $ProjectRoot 'images'
$reportPath = Join-Path $dataDir 'image_download_report.json'

if (-not (Test-Path $imagesDir)) {
    New-Item -ItemType Directory -Path $imagesDir | Out-Null
}

function Get-SafeFileName([string]$name) {
    $safe = ($name.ToLower() -replace '[^a-z0-9._-]+', '_').Trim('_')
    if ([string]::IsNullOrWhiteSpace($safe)) { return $null }
    return $safe
}

function Invoke-CommonsSearch([string]$query) {
    $url = "https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrnamespace=6&gsrsearch=$([uri]::EscapeDataString($query))&gsrlimit=8&prop=imageinfo&iiprop=url|mime|extmetadata&iiurlwidth=1200&format=json"
    return Invoke-RestMethod -Uri $url -Method Get -TimeoutSec 20 -Headers @{ 'User-Agent' = 'NumismaticEncyclopediaBot/1.0' }
}

function Get-WikipediaPageImage([string]$sourceUrl) {
    if ([string]::IsNullOrWhiteSpace($sourceUrl)) { return $null }

    try {
        $uri = [uri]$sourceUrl
    } catch {
        return $null
    }

    if ($uri.Host -notlike '*.wikipedia.org' -and $uri.Host -ne 'wikipedia.org') {
        return $null
    }

    $title = $null
    $parts = $uri.AbsolutePath.Trim('/') -split '/'
    if ($parts.Count -ge 2 -and $parts[0] -eq 'wiki') {
        $title = [uri]::UnescapeDataString($parts[1])
    }

    if ([string]::IsNullOrWhiteSpace($title)) {
        return $null
    }

    $apiUrl = "https://$($uri.Host)/w/api.php?action=query&titles=$([uri]::EscapeDataString($title))&prop=pageimages&piprop=original&pithumbsize=1600&format=json"
    try {
        $res = Invoke-RestMethod -Uri $apiUrl -Method Get -TimeoutSec 15 -Headers @{ 'User-Agent' = 'NumismaticEncyclopediaBot/1.0' }
        $pages = $res.query.pages.PSObject.Properties.Value
        foreach ($p in $pages) {
            if ($null -ne $p.original -and -not [string]::IsNullOrWhiteSpace([string]$p.original.source)) {
                return [string]$p.original.source
            }
            if ($null -ne $p.thumbnail -and -not [string]::IsNullOrWhiteSpace([string]$p.thumbnail.source)) {
                return [string]$p.thumbnail.source
            }
        }
    } catch {
        return $null
    }

    return $null
}

function Get-WikipediaSearchImageCandidates([string]$query) {
    $results = New-Object 'System.Collections.Generic.List[string]'
    if ([string]::IsNullOrWhiteSpace($query)) { return $results }

    $apiUrl = "https://en.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=$([uri]::EscapeDataString($query))&gsrlimit=6&prop=pageimages&piprop=original&pithumbsize=1600&format=json"
    try {
        $res = Invoke-RestMethod -Uri $apiUrl -Method Get -TimeoutSec 20 -Headers @{ 'User-Agent' = 'NumismaticEncyclopediaBot/1.0' }
        $pages = $res.query.pages.PSObject.Properties.Value
        foreach ($p in $pages) {
            if ($null -ne $p.original -and -not [string]::IsNullOrWhiteSpace([string]$p.original.source)) {
                [void]$results.Add([string]$p.original.source)
            }
            if ($null -ne $p.thumbnail -and -not [string]::IsNullOrWhiteSpace([string]$p.thumbnail.source)) {
                [void]$results.Add([string]$p.thumbnail.source)
            }
        }
    } catch {
        return $results
    }

    return $results
}

function Test-DownloadedImage([byte[]]$bytes) {
    if ($null -eq $bytes -or $bytes.Length -lt 4096) { return $false }

    Add-Type -AssemblyName System.Drawing
    try {
        $ms = New-Object System.IO.MemoryStream(,$bytes)
        $img = [System.Drawing.Image]::FromStream($ms)
        $ok = ($img.Width -ge 280 -and $img.Height -ge 280)
        $img.Dispose()
        $ms.Dispose()
        return $ok
    } catch {
        return $false
    }
}

function Get-FileSha256([string]$path) {
    if (-not (Test-Path $path)) { return $null }
    return (Get-FileHash -Algorithm SHA256 -Path $path).Hash
}

function Test-LegacyPlaceholderImage([string]$path) {
    if (-not (Test-Path $path)) { return $false }

    Add-Type -AssemblyName System.Drawing
    try {
        $img = [System.Drawing.Image]::FromFile($path)
        if ($img.Width -ne 1200 -or $img.Height -ne 900) {
            $img.Dispose()
            return $false
        }

        $bmp = New-Object System.Drawing.Bitmap($img)
        $img.Dispose()

        $c1 = $bmp.GetPixel(20, 20)
        $c2 = $bmp.GetPixel(600, 450)
        $c3 = $bmp.GetPixel(320, 180)
        $bmp.Dispose()

        $isDarkTopLeft = ($c1.R -le 55 -and $c1.G -le 60 -and $c1.B -le 75)
        $isGoldCenter = ($c2.R -ge 120 -and $c2.R -le 215 -and $c2.G -ge 95 -and $c2.G -le 180 -and $c2.B -ge 35 -and $c2.B -le 115)
        $isGoldUpper = ($c3.R -ge 120 -and $c3.R -le 240 -and $c3.G -ge 95 -and $c3.G -le 200 -and $c3.B -ge 35 -and $c3.B -le 120)

        return ($isDarkTopLeft -and $isGoldCenter -and $isGoldUpper)
    } catch {
        return $false
    }
}

function Add-CandidateUrl([System.Collections.Generic.List[string]]$list, [string]$url) {
    if ([string]::IsNullOrWhiteSpace($url)) { return }
    $normalized = $url.Trim()
    if ($normalized.StartsWith('//')) {
        $normalized = 'https:' + $normalized
    }

    if ($normalized -notmatch '^https?://') { return }
    if (-not $list.Contains($normalized)) {
        [void]$list.Add($normalized)
    }
}

function New-CoinPlaceholderJpg([string]$targetPath, [string]$coinName) {
    Add-Type -AssemblyName System.Drawing

    $width = 1200
    $height = 900
    $bmp = New-Object System.Drawing.Bitmap($width, $height)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit

    $bg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(24, 28, 40))
    $g.FillRectangle($bg, 0, 0, $width, $height)

    $coinBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(219, 177, 72))
    $innerBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(180, 140, 56))
    $g.FillEllipse($coinBrush, 260, 130, 680, 680)
    $g.FillEllipse($innerBrush, 305, 175, 590, 590)

    $titleFont = New-Object System.Drawing.Font('Segoe UI', 44, [System.Drawing.FontStyle]::Bold)
    $subFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Regular)
    $textBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(20, 20, 20))
    $whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(235, 235, 235))

    $formatCenter = New-Object System.Drawing.StringFormat
    $formatCenter.Alignment = [System.Drawing.StringAlignment]::Center
    $formatCenter.LineAlignment = [System.Drawing.StringAlignment]::Center

    $safeName = if ([string]::IsNullOrWhiteSpace($coinName)) { 'Coin' } else { $coinName }
    if ($safeName.Length -gt 36) {
        $safeName = $safeName.Substring(0, 36) + '...'
    }

    $g.DrawString($safeName, $titleFont, $textBrush, (New-Object System.Drawing.RectangleF(220, 360, 760, 120)), $formatCenter)
    $g.DrawString('Numismatic Coin', $subFont, $whiteBrush, (New-Object System.Drawing.RectangleF(0, 820, 1200, 60)), $formatCenter)

    $bmp.Save($targetPath, [System.Drawing.Imaging.ImageFormat]::Jpeg)

    $titleFont.Dispose(); $subFont.Dispose(); $textBrush.Dispose(); $whiteBrush.Dispose();
    $coinBrush.Dispose(); $innerBrush.Dispose(); $bg.Dispose();
    $g.Dispose(); $bmp.Dispose(); $formatCenter.Dispose();
}

$records = @{}
$jsonFiles = Get-ChildItem -Path $dataDir -Filter *.json -File

foreach ($jsonFile in $jsonFiles) {
    $raw = Get-Content -Path $jsonFile.FullName -Raw -ErrorAction SilentlyContinue
    if ([string]::IsNullOrWhiteSpace($raw)) { continue }

    $parsed = $null
    try { $parsed = $raw | ConvertFrom-Json -ErrorAction Stop } catch { continue }

    if ($parsed -isnot [System.Collections.IEnumerable] -or $parsed -is [string]) { continue }

    foreach ($item in $parsed) {
        if ($null -eq $item) { continue }
        $name = [string]($item.name)
        $image = [string]($item.image)
        if ([string]::IsNullOrWhiteSpace($name) -or [string]::IsNullOrWhiteSpace($image)) { continue }

        $file = Get-SafeFileName $image
        if ([string]::IsNullOrWhiteSpace($file)) { continue }

        $sourceUrl = [string]($item.source_url)

        if (-not $records.ContainsKey($file)) {
            $records[$file] = [PSCustomObject]@{
                name = $name
                file = $file
                source_url = $sourceUrl
            }
        }
    }
}

$allItems = $records.Values | Sort-Object file
if ($Limit -gt 0) {
    $allItems = $allItems | Select-Object -First $Limit
}

$existingHashes = @{}
Get-ChildItem -Path $imagesDir -File -ErrorAction SilentlyContinue | ForEach-Object {
    try {
        $hash = Get-FileSha256 $_.FullName
        if (-not [string]::IsNullOrWhiteSpace($hash) -and -not $existingHashes.ContainsKey($hash)) {
            $existingHashes[$hash] = $_.Name
        }
    } catch {
        # Ignore unreadable files; downloader will continue for the rest.
    }
}

$downloadedUrls = New-Object 'System.Collections.Generic.HashSet[string]'

$summary = [ordered]@{
    total = @($allItems).Count
    downloaded = 0
    skipped_existing = 0
    skipped_duplicate = 0
    failed = 0
    items = @()
}

foreach ($record in $allItems) {
    $targetPath = Join-Path $imagesDir $record.file
    $existingFileOk = (Test-Path $targetPath) -and ((Get-Item $targetPath).Length -gt 1024)
    $existingLooksPlaceholder = $false
    $existingHashForTarget = $null

    if ($existingFileOk) {
        $existingHashForTarget = Get-FileSha256 $targetPath
        if (-not [string]::IsNullOrWhiteSpace($existingHashForTarget) -and $existingHashes.ContainsKey($existingHashForTarget) -and $existingHashes[$existingHashForTarget] -eq $record.file) {
            $existingHashes.Remove($existingHashForTarget)
        }
    }

    if ($existingFileOk) {
        $existingLooksPlaceholder = Test-LegacyPlaceholderImage $targetPath
    }

    if ($existingFileOk -and -not $RefreshExisting -and -not $existingLooksPlaceholder) {
        $summary.skipped_existing++
        $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'exists' }
        continue
    }

    $queries = @(
        "$($record.name) coin",
        "$($record.name) obverse reverse",
        "$($record.name) numismatics",
        "$($record.name) currency"
    )

    $candidateUrls = New-Object 'System.Collections.Generic.List[string]'

    # 1) Try direct image from source article if possible.
    if (-not [string]::IsNullOrWhiteSpace($record.source_url)) {
        Add-CandidateUrl $candidateUrls (Get-WikipediaPageImage $record.source_url)

        if ($candidateUrls.Count -eq 0) {
        try {
            $pageResp = Invoke-WebRequest -Uri $record.source_url -UseBasicParsing -TimeoutSec 15 -Headers @{ 'User-Agent' = 'NumismaticEncyclopediaBot/1.0' }
            $content = [string]$pageResp.Content
            $ogMatch = [regex]::Match($content, 'property=["'']og:image["'']\s+content=["'']([^"'']+)["'']', [System.Text.RegularExpressions.RegexOptions]::IgnoreCase)
            if (-not $ogMatch.Success) {
                $ogMatch = [regex]::Match($content, 'content=["'']([^"'']+)["'']\s+property=["'']og:image["'']', [System.Text.RegularExpressions.RegexOptions]::IgnoreCase)
            }
            if ($ogMatch.Success) {
                Add-CandidateUrl $candidateUrls ([string]$ogMatch.Groups[1].Value)
            }
        } catch {
            # continue to Wikimedia search fallback
        }
        }
    }

    # 1.5) Try Wikipedia search using coin name for additional real image candidates.
    $wikiQueries = @(
        "$($record.name) coin",
        "$($record.name) numismatics",
        "$($record.name) currency"
    )
    foreach ($wq in $wikiQueries) {
        $wikiCandidates = Get-WikipediaSearchImageCandidates $wq
        foreach ($wc in $wikiCandidates) {
            Add-CandidateUrl $candidateUrls $wc
        }
        if ($candidateUrls.Count -ge 16) {
            break
        }
    }

    # 2) Add Wikimedia search candidates as robust fallback options.
    foreach ($q in $queries) {
        try {
            $res = Invoke-CommonsSearch $q
            $pages = $res.query.pages.PSObject.Properties.Value
            foreach ($page in $pages) {
                $imageInfo = $page.imageinfo[0]
                if ($null -eq $imageInfo) { continue }
                $mime = [string]$imageInfo.mime
                if (-not [string]::IsNullOrWhiteSpace($mime) -and $mime -notlike 'image/*') { continue }

                Add-CandidateUrl $candidateUrls ([string]$imageInfo.thumburl)
                Add-CandidateUrl $candidateUrls ([string]$imageInfo.url)
                if ($null -ne $page.thumbnail) {
                    Add-CandidateUrl $candidateUrls ([string]$page.thumbnail.source)
                }
            }
        } catch {
            # Ignore this query and continue with next one.
        }

        if ($candidateUrls.Count -ge 12) {
            break
        }
    }

    if ($candidateUrls.Count -eq 0) {
        if ($GeneratePlaceholderOnFail) {
            try {
                New-CoinPlaceholderJpg -targetPath $targetPath -coinName $record.name
                $summary.downloaded++
                $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'placeholder_generated' }
                continue
            } catch {
                # continue with failed report below
            }
        }

        if ($DeleteWhenNoRealImage -and (Test-Path $targetPath)) {
            Remove-Item $targetPath -Force -ErrorAction SilentlyContinue
        }

        $summary.failed++
        $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'failed'; reason = 'no_image_found' }
        continue
    }

    $downloaded = $false
    $lastUrl = $null
    foreach ($candidateUrl in $candidateUrls) {
        $lastUrl = $candidateUrl
        if ($downloadedUrls.Contains($candidateUrl)) {
            continue
        }

        try {
            $response = Invoke-WebRequest -Uri $candidateUrl -UseBasicParsing -TimeoutSec 20 -Headers @{ 'User-Agent' = 'NumismaticEncyclopediaBot/1.0' }
            $bytes = $response.Content
            if ($bytes -is [string]) {
                $bytes = [System.Text.Encoding]::UTF8.GetBytes($bytes)
            }

            if (-not (Test-DownloadedImage $bytes)) {
                continue
            }

            [System.IO.File]::WriteAllBytes($targetPath, $bytes)
            $hash = Get-FileSha256 $targetPath
            if (-not [string]::IsNullOrWhiteSpace($hash) -and $existingHashes.ContainsKey($hash) -and $existingHashes[$hash] -ne $record.file) {
                Remove-Item $targetPath -Force -ErrorAction SilentlyContinue
                $summary.skipped_duplicate++
                $summary.items += [ordered]@{
                    name = $record.name
                    file = $record.file
                    status = 'duplicate_hash'
                    duplicate_of = $existingHashes[$hash]
                    url = $candidateUrl
                }
                $downloaded = $true
                break
            }

            if (-not [string]::IsNullOrWhiteSpace($hash)) {
                $existingHashes[$hash] = $record.file
            }
            [void]$downloadedUrls.Add($candidateUrl)

            $summary.downloaded++
            $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'downloaded'; url = $candidateUrl }
            $downloaded = $true
            break
        } catch {
            # Try next candidate URL.
        }
    }

    if (-not $downloaded) {
        if ($GeneratePlaceholderOnFail) {
            try {
                New-CoinPlaceholderJpg -targetPath $targetPath -coinName $record.name
                $summary.downloaded++
                $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'placeholder_generated' }
                continue
            } catch {
                # continue with failed report below
            }
        }

        if ($DeleteWhenNoRealImage -and (Test-Path $targetPath)) {
            Remove-Item $targetPath -Force -ErrorAction SilentlyContinue
        }

        $summary.failed++
        $summary.items += [ordered]@{ name = $record.name; file = $record.file; status = 'failed'; reason = 'download_error'; url = $lastUrl }
        if (($DeleteWhenNoRealImage -or -not $existingFileOk) -and (Test-Path $targetPath)) {
            Remove-Item $targetPath -Force -ErrorAction SilentlyContinue
        }
    }

    if ($existingFileOk -and -not [string]::IsNullOrWhiteSpace($existingHashForTarget) -and -not $existingHashes.ContainsKey($existingHashForTarget)) {
        $currentHash = Get-FileSha256 $targetPath
        if ([string]::IsNullOrWhiteSpace($currentHash) -or $currentHash -ne $existingHashForTarget) {
            # Target changed, so keep the new hash map set by successful download.
        } else {
            $existingHashes[$existingHashForTarget] = $record.file
        }
    }

    if ($PauseMs -gt 0) {
        Start-Sleep -Milliseconds $PauseMs
    }
}

$summary | ConvertTo-Json -Depth 6 | Set-Content -Path $reportPath -Encoding UTF8

Write-Output "Total: $($summary.total)"
Write-Output "Downloaded: $($summary.downloaded)"
Write-Output "Existing: $($summary.skipped_existing)"
Write-Output "Duplicate skipped: $($summary.skipped_duplicate)"
Write-Output "Failed: $($summary.failed)"
Write-Output "Report: $reportPath"
