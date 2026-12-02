# Ejecuta PHPUnit contra la base hotel_san_antonio_testing del puerto 45327.
# Quita DB_URL y DB_PASSWORD solo en este proceso: Windows define valores ajenos a Laravel.
$ErrorActionPreference = 'Stop'
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path -LiteralPath $php)) { throw 'No se encontró PHP de XAMPP en C:\xampp\php\php.exe.' }
$anterior = [Environment]::GetEnvironmentVariable('DB_URL', 'Process')
try {
    Remove-Item Env:DB_URL -ErrorAction SilentlyContinue
    Remove-Item Env:DB_PASSWORD -ErrorAction SilentlyContinue
    $env:APP_CONFIG_CACHE = 'bootstrap/cache/config-testing.php'
    & $php artisan test @args
    exit $LASTEXITCODE
} finally {
    if ($null -eq $anterior) { Remove-Item Env:DB_URL -ErrorAction SilentlyContinue }
    else { $env:DB_URL = $anterior }
}
