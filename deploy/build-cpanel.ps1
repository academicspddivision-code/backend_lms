<#
  Builds a zip ready to upload to cPanel shared hosting (no SSH, Node or Composer needed there).

    powershell -ExecutionPolicy Bypass -File deploy\build-cpanel.ps1

  1. Builds the React SPA (sibling repo ..\) into public\spa
  2. Copies the project to a temp folder without .git, node_modules, .env, caches, logs
  3. Runs composer install --no-dev there (your local vendor\ is left alone)
  4. Writes deploy\out\lms-cpanel.zip: extract it directly in public_html
#>
$ErrorActionPreference = 'Stop'

$project  = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$frontend = (Resolve-Path (Join-Path $project '..')).Path
$outDir   = Join-Path $PSScriptRoot 'out'
$zipPath  = Join-Path $outDir 'lms-cpanel.zip'
$stage    = Join-Path ([IO.Path]::GetTempPath()) 'lms-cpanel-stage'

function Step($msg) { Write-Host "`n==> $msg" -ForegroundColor Cyan }

# 1) React SPA -> public\spa
if (Test-Path (Join-Path $frontend 'package.json')) {
    Step "Building React SPA in $frontend"
    Push-Location $frontend
    try {
        if (-not (Test-Path 'node_modules')) { npm install; if ($LASTEXITCODE) { throw 'npm install failed' } }
        npm run build; if ($LASTEXITCODE) { throw 'npm run build failed' }
    } finally { Pop-Location }
} else {
    Write-Warning "No frontend found at ${frontend}, using the existing public\spa"
}
if (-not (Test-Path (Join-Path $project 'public\spa\manifest.json'))) { throw 'public\spa\manifest.json is missing: the SPA was not built' }

# 2) Copy the project to a clean staging folder
Step "Copying project to $stage"
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
# Top-level folders only (full paths: robocopy would otherwise skip that name at any depth).
$excludeDirs = @('.git', 'node_modules') + (@(
    'vendor', 'deploy', 'docs', 'tests', 'conf', 'scripts', 'home', 'hrms', 'internal', 'private',
    'public_html', 'an tinker', '.phpunit.cache', 'storage\logs', 'storage\framework\cache',
    'storage\framework\sessions', 'storage\framework\views', 'storage\pail', 'bootstrap\cache'
) | ForEach-Object { Join-Path $project $_ })
$excludeFiles = @('*.log') + (@(
    '.env', '.env.backup', '.env.production', '.env.ci', '.cpanel.yml', 'Dockerfile', '.dockerignore',
    'render.yaml', 'test_main_url.php', 'composer.phar', 'public\spa.hot', 'public\hot'
) | ForEach-Object { Join-Path $project $_ })
robocopy $project $stage /E /NFL /NDL /NJH /NJS /NP /XD $excludeDirs /XF $excludeFiles | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed ($LASTEXITCODE)" }

# Empty folders Laravel needs to write to
foreach ($d in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views',
               'storage\logs', 'storage\app\public', 'bootstrap\cache', 'public\storage') {
    New-Item -ItemType Directory -Force -Path (Join-Path $stage $d) | Out-Null
}

# 3) Production PHP dependencies (extensions are checked on the server, not on this PC)
Step 'composer install --no-dev'
Push-Location $stage
try {
    $composer = Join-Path $project 'composer.phar'
    if (Test-Path $composer) { php $composer install --no-dev --optimize-autoloader --no-interaction --no-progress --ignore-platform-req=ext-* }
    else { composer install --no-dev --optimize-autoloader --no-interaction --no-progress --ignore-platform-req=ext-* }
    if ($LASTEXITCODE) { throw 'composer install failed' }
} finally { Pop-Location }

# 4) Zip
Step "Writing $zipPath"
New-Item -ItemType Directory -Force -Path $outDir | Out-Null
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
& "$env:SystemRoot\System32\tar.exe" -a -c -f $zipPath -C $stage .
if ($LASTEXITCODE) { throw 'zip failed' }

$files = (Get-ChildItem $stage -Recurse -File -Force | Measure-Object).Count
$size  = [math]::Round((Get-Item $zipPath).Length / 1MB, 1)
Remove-Item $stage -Recurse -Force
Write-Host "`nDone: $zipPath ($size MB, $files files)" -ForegroundColor Green
Write-Host 'Upload it to public_html, extract, then create .env (see deploy\CPANEL.md).'
