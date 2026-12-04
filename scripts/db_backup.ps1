param(
    [string]$DbHost = "127.0.0.1",
    [int]$DbPort = 3306,
    [string]$DbName = "ospos",
    [string]$DbUser = "root",
    [string]$DbPass = "",
    [string]$BackupDir = "C:\backups\ospos",
    [int]$RetentionDays = 14,
    [switch]$RestoreTest
)

$ErrorActionPreference = "Stop"
if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$sqlFile = Join-Path $BackupDir "${DbName}_${timestamp}.sql"
$zipFile = "${sqlFile}.zip"

$env:MYSQL_PWD = $DbPass
Write-Host "[$(Get-Date -Format s)] Backing up $DbName to $zipFile..."

& mysqldump --host=$DbHost --port=$DbPort --user=$DbUser --single-transaction --routines --triggers --hex-blob $DbName --result-file=$sqlFile
if ($LASTEXITCODE -ne 0) {
    throw "mysqldump failed with exit code $LASTEXITCODE"
}

Compress-Archive -Path $sqlFile -DestinationPath $zipFile -Force
Remove-Item -Path $sqlFile -Force
Write-Host "[$(Get-Date -Format s)] Backup created: $zipFile"

# Prune old backups
$cutoff = (Get-Date).AddDays(-$RetentionDays)
Get-ChildItem -Path $BackupDir -Filter "${DbName}_*.sql.zip" | Where-Object { $_.LastWriteTime -lt $cutoff } | Remove-Item -Force

if ($RestoreTest) {
    $testDb = "${DbName}_restore_drill_${timestamp}"
    $extractDir = Join-Path $BackupDir "drill_${timestamp}"
    Write-Host "[$(Get-Date -Format s)] Running restore drill into $testDb..."

    Expand-Archive -Path $zipFile -DestinationPath $extractDir -Force
    $restoredSql = (Get-ChildItem -Path $extractDir -Filter "*.sql" | Select-Object -First 1).FullName

    & mysql --host=$DbHost --port=$DbPort --user=$DbUser -e "CREATE DATABASE ``$testDb``;"
    Get-Content -Raw -Path $restoredSql | & mysql --host=$DbHost --port=$DbPort --user=$DbUser $testDb
    $tableCount = & mysql --host=$DbHost --port=$DbPort --user=$DbUser -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$testDb';"
    Write-Host "[$(Get-Date -Format s)] Restore drill succeeded: $tableCount tables restored."

    & mysql --host=$DbHost --port=$DbPort --user=$DbUser -e "DROP DATABASE ``$testDb``;"
    Remove-Item -Path $extractDir -Recurse -Force
}
