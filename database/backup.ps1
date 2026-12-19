# ============================================================
#  Резервное копирование базы warsztat (mysqldump)
#  Запуск:
#     powershell -NoProfile -ExecutionPolicy Bypass -File database\backup.ps1
#  Параметры:
#     -OutputDir "D:\backups\warsztat"   куда сохранять (по умолчанию backups\)
#     -Keep 7                            сколько последних копий хранить
# ============================================================

[CmdletBinding()]
param(
    [string]$OutputDir = "",
    [ValidateRange(1, 365)]
    [int]$Keep = 7
)

$ErrorActionPreference = "Stop"

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
if ($OutputDir -eq "") {
    $OutputDir = Join-Path $projectRoot "backups"
}
if (-not (Test-Path $OutputDir)) {
    New-Item -ItemType Directory -Path $OutputDir -Force | Out-Null
}
$OutputDir = (Resolve-Path $OutputDir).Path

function Read-DotEnv([string]$Path) {
    if (-not (Test-Path $Path)) {
        throw "Nie znaleziono pliku .env: $Path"
    }

    $result = @{}
    foreach ($rawLine in Get-Content -Path $Path -Encoding UTF8) {
        $line = $rawLine.Trim()
        if ($line -eq "" -or $line.StartsWith("#")) {
            continue
        }

        $eq = $line.IndexOf("=")
        if ($eq -lt 1) {
            continue
        }

        $key   = $line.Substring(0, $eq).Trim()
        $value = $line.Substring($eq + 1).Trim()

        $len = $value.Length
        if ($len -ge 2) {
            $first = $value[0]
            $last  = $value[$len - 1]
            if (($first -eq '"' -and $last -eq '"') -or ($first -eq "'" -and $last -eq "'")) {
                $value = $value.Substring(1, $len - 2)
            }
        }

        $result[$key] = $value
    }
    return $result
}

$config = Read-DotEnv (Join-Path $projectRoot ".env")

function Get-ConfigValue([string]$Name, [string]$Default = "") {
    if ($script:config.ContainsKey($Name) -and -not [string]::IsNullOrWhiteSpace($script:config[$Name])) {
        return $script:config[$Name]
    }
    if ($Default -ne "") {
        return $Default
    }
    throw "Brak wymaganej zmiennej $Name w .env"
}

$dbHost    = Get-ConfigValue "DB_HOST" "127.0.0.1"
$dbPort    = Get-ConfigValue "DB_PORT" "3306"
$dbName    = Get-ConfigValue "DB_NAME"
$backupUser = Get-ConfigValue "BACKUP_USER"
$backupPass = Get-ConfigValue "BACKUP_PASS"

$mysqldump = "C:\xampp\mysql\bin\mysqldump.exe"
if (-not (Test-Path $mysqldump)) {
    $cmd = Get-Command "mysqldump.exe" -ErrorAction SilentlyContinue
    if ($null -eq $cmd) {
        throw "Nie znaleziono mysqldump.exe (oczekiwano w C:\xampp\mysql\bin)."
    }
    $mysqldump = $cmd.Source
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$baseName  = "warsztat_$timestamp"
$outFile   = Join-Path $OutputDir "$baseName.sql"
$suffix    = 1
while (Test-Path $outFile) {
    $outFile = Join-Path $OutputDir "${baseName}_$suffix.sql"
    $suffix++
}

$tempCnf = [System.IO.Path]::GetTempFileName()
$dumpOk  = $false

try {
    $cnfContent = "[client]`r`nhost=$dbHost`r`nport=$dbPort`r`nuser=$backupUser`r`npassword=$backupPass`r`n"
    [System.IO.File]::WriteAllText($tempCnf, $cnfContent, (New-Object System.Text.UTF8Encoding($false)))

    $dumpArgs = @(
        "--defaults-extra-file=$tempCnf",
        "--single-transaction",
        "--quick",
        "--routines",
        "--triggers",
        "--events",
        "--no-tablespaces",
        "--default-character-set=utf8mb4",
        "--result-file=$outFile",
        $dbName
    )

    $dumpOutput = & $mysqldump @dumpArgs 2>&1
    $exitCode   = $LASTEXITCODE

    if ($exitCode -ne 0) {
        throw "mysqldump zakończył się błędem (kod $exitCode): $($dumpOutput -join ' ')"
    }

    if (-not (Test-Path $outFile) -or (Get-Item $outFile).Length -eq 0) {
        throw "Plik kopii nie został utworzony lub jest pusty."
    }

    $tail = (Get-Content -Path $outFile -Tail 5 -Encoding UTF8) -join "`n"
    if ($tail -notmatch "-- Dump completed") {
        throw "Plik kopii wygląda na niekompletny (brak znacznika '-- Dump completed')."
    }

    $dumpOk = $true
}
finally {
    Remove-Item -Path $tempCnf -Force -ErrorAction SilentlyContinue
    if (-not $dumpOk -and (Test-Path $outFile)) {
        Remove-Item -Path $outFile -Force -ErrorAction SilentlyContinue
    }
}

# Контрольная сумма SHA-256 для проверки целостности копии
$hash = (Get-FileHash -Path $outFile -Algorithm SHA256).Hash.ToLowerInvariant()
$hashFile = "$outFile.sha256"
$hashLine = "$hash *$(Split-Path $outFile -Leaf)`n"
[System.IO.File]::WriteAllText($hashFile, $hashLine, (New-Object System.Text.UTF8Encoding($false)))

# Ротация: удаляем старые копии сверх -Keep
$oldBackups = Get-ChildItem -Path $OutputDir -Filter "warsztat_*.sql" -File |
    Sort-Object LastWriteTime -Descending |
    Select-Object -Skip $Keep

foreach ($old in $oldBackups) {
    Remove-Item -Path $old.FullName -Force
    Remove-Item -Path "$($old.FullName).sha256" -Force -ErrorAction SilentlyContinue
}

$sizeKb = [Math]::Round((Get-Item $outFile).Length / 1KB, 1)

Write-Output "Kopia zapasowa utworzona:"
Write-Output "  Plik:   $outFile"
Write-Output "  Rozmiar: $sizeKb KB"
Write-Output "  SHA256: $hash"
Write-Output "  Baza:   $dbName (jako $backupUser)"
if ($oldBackups.Count -gt 0) {
    Write-Output "  Usunięto starych kopii: $($oldBackups.Count) (limit: $Keep)"
}
