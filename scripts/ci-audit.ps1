<#
.SYNOPSIS
    Local CI/CD audit and verification script for AZAKAUNTING (OSPOS).
.DESCRIPTION
    Runs Composer validation, PHP syntax linting across app/ (including all locales),
    PSR-12 dry-run check, frontend asset build, PHPUnit test suite, and deployable
    package hygiene checks.
#>
param(
    [switch]$SkipBuild,
    [switch]$SkipFixer
)

$ErrorActionPreference = 'Continue'
$results = @()

function Add-CheckResult {
    param([string]$Name, [string]$Status, [string]$Details)
    $script:results += [PSCustomObject]@{
        Check   = $Name
        Status  = $Status
        Details = $Details
    }
}

Write-Host "=== 1. Composer Validation ===" -ForegroundColor Cyan
$composerOut = composer validate --strict 2>&1
if ($LASTEXITCODE -eq 0) {
    Add-CheckResult "Composer Validate (--strict)" "PASS" "composer.json and composer.lock are valid"
} else {
    Add-CheckResult "Composer Validate (--strict)" "FAIL" ($composerOut -join " | ")
}

Write-Host "=== 2. PHP Syntax Lint (app/, including locales) ===" -ForegroundColor Cyan
$lintErrors = @()
Get-ChildItem -Path "app" -Filter "*.php" -Recurse | ForEach-Object {
    $out = php -l $_.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        $lintErrors += "$($_.FullName): $out"
    }
}
if ($lintErrors.Count -eq 0) {
    Add-CheckResult "PHP Syntax Lint (app/)" "PASS" "No syntax errors found"
} else {
    Add-CheckResult "PHP Syntax Lint (app/)" "FAIL" "$($lintErrors.Count) file(s) failed lint"
    $lintErrors | ForEach-Object { Write-Host $_ -ForegroundColor Red }
}

if (-not $SkipFixer) {
    Write-Host "=== 3. PHP-CS-Fixer (PSR-12 Dry Run) ===" -ForegroundColor Cyan
    vendor/bin/php-cs-fixer fix --dry-run --config=.php-cs-fixer.no-header.php --using-cache=no --diff
    if ($LASTEXITCODE -eq 0) {
        Add-CheckResult "PHP-CS-Fixer (PSR-12)" "PASS" "Code style compliant"
    } else {
        Add-CheckResult "PHP-CS-Fixer (PSR-12)" "FAIL" "Style violations detected"
    }
}

if (-not $SkipBuild) {
    Write-Host "=== 4. Frontend Build (npm run build) ===" -ForegroundColor Cyan
    npm run build
    if ($LASTEXITCODE -eq 0) {
        Add-CheckResult "Frontend Build (Gulp)" "PASS" "Assets built cleanly"
    } else {
        Add-CheckResult "Frontend Build (Gulp)" "FAIL" "Gulp build failed"
    }
}

Write-Host "=== 5. PHPUnit Test Suite ===" -ForegroundColor Cyan
composer test
if ($LASTEXITCODE -eq 0) {
    Add-CheckResult "PHPUnit (composer test)" "PASS" "All tests passed"
} else {
    Add-CheckResult "PHPUnit (composer test)" "FAIL" "One or more tests failed"
}

Write-Host "=== 6. Package Hygiene Check ===" -ForegroundColor Cyan
$hygieneIssues = @()
if (Test-Path ".env") { $hygieneIssues += ".env exists in workspace" }
$sessionFiles = Get-ChildItem -Path "writable/session" -File -ErrorAction SilentlyContinue | Where-Object { $_.Name -notin @('index.html', '.htaccess') }
if ($sessionFiles) { $hygieneIssues += "$($sessionFiles.Count) session file(s) in writable/session" }
$logFiles = Get-ChildItem -Path "writable/logs" -File -ErrorAction SilentlyContinue | Where-Object { $_.Name -notin @('index.html', '.htaccess') }
if ($logFiles) { $hygieneIssues += "$($logFiles.Count) log file(s) in writable/logs" }

if ($hygieneIssues.Count -eq 0) {
    Add-CheckResult "Package Hygiene" "PASS" "No .env, logs, or session files"
} else {
    Add-CheckResult "Package Hygiene" "WARN" ($hygieneIssues -join "; ")
}

Write-Host "`n=== Summary ===" -ForegroundColor Cyan
$results | Format-Table -AutoSize

if ($results | Where-Object { $_.Status -eq 'FAIL' }) {
    exit 1
}
exit 0
