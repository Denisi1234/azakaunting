param(
    [string]$BaseUrl = 'http://localhost:8080'
)

$ErrorActionPreference = 'Stop'
$base = $BaseUrl.TrimEnd('/')
$checks = @(
    @{ Path = '/login'; Status = '200'; Redirect = '' }
    @{ Path = '/register'; Status = '200'; Redirect = '' }
    @{ Path = '/home'; Status = '302'; Redirect = '/login' }
    @{ Path = '/login/mfa'; Status = '302'; Redirect = '/login' }
)

$failures = 0
foreach ($check in $checks) {
    $result = & curl.exe --silent --show-error --max-time 20 --output NUL --write-out '%{http_code} %{redirect_url}' "$base$($check.Path)"
    $status, $redirect = $result -split ' ', 2
    $redirectPath = if ($redirect) { ([uri]$redirect).AbsolutePath } else { '' }

    if ($LASTEXITCODE -eq 0 -and $status -eq $check.Status -and $redirectPath -eq $check.Redirect) {
        Write-Output "PASS $($check.Path) $status"
    } else {
        Write-Output "FAIL $($check.Path) returned $status $redirectPath"
        $failures++
    }
}

if ($failures -gt 0) {
    throw "$failures authentication smoke checks failed."
}
