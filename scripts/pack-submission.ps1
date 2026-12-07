<#
Buduje zip do oddania bez .git, .env, vendor, cache i lokalnych artefaktów.
Użycie:  .\scripts\pack-submission.ps1
         .\scripts\pack-submission.ps1 -OutFile .\email-routing-service.zip
#>
param(
    [string]$OutFile = (Join-Path (Get-Location) ("email-routing-service-{0:yyyyMMdd}.zip" -f (Get-Date)))
)

$root = Split-Path -Parent $PSScriptRoot
if (-not (Test-Path (Join-Path $root "docker-compose.yml"))) {
    throw "Uruchom z repo (brak docker-compose.yml obok scripts/)."
}

$staging = Join-Path $env:TEMP ("ers-pack-" + [guid]::NewGuid().ToString("n"))
New-Item -ItemType Directory -Path $staging | Out-Null

try {
    $excludeDirs = @(
        '\.git\', '\.idea\', '\.vscode\', '\vendor\', '\node_modules\',
        '\ollama-data\', '\mailpit-data\', '\api\storage\app\keys\',
        '\api\storage\framework\cache\', '\api\storage\logs\',
        '\api\bootstrap\cache\'
    )
    $excludeNames = @('.env', '.env.local', 'database.sqlite', '.phpunit.result.cache')

    Get-ChildItem -Path $root -Recurse -Force | Where-Object {
        $full = $_.FullName
        $rel = $full.Substring($root.Length)
        foreach ($d in $excludeDirs) {
            if ($rel -like "*$d*") { return $false }
        }
        if ($excludeNames -contains $_.Name) { return $false }
        if ($_.Name -like 'results-*.txt') { return $false }
        if ($_.Name -like 'email-routing-service-*.zip') { return $false }
        return -not $_.PSIsContainer
    } | ForEach-Object {
        $rel = $_.FullName.Substring($root.Length).TrimStart('\', '/')
        $dest = Join-Path $staging $rel
        $dir = Split-Path $dest -Parent
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
        Copy-Item $_.FullName $dest -Force
    }

    if (Test-Path $OutFile) { Remove-Item $OutFile -Force }
    Compress-Archive -Path (Join-Path $staging '*') -DestinationPath $OutFile -CompressionLevel Optimal
    Write-Host "OK: $OutFile"
    Write-Host ("Rozmiar: {0:N1} MB" -f ((Get-Item $OutFile).Length / 1MB))
}
finally {
    Remove-Item $staging -Recurse -Force -ErrorAction SilentlyContinue
}
