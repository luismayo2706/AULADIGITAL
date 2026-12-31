# AULA DIGITAL UNOi - Instalador Windows (AppServ/XAMPP/WAMP)
# Ejecutar como: powershell -ExecutionPolicy Bypass -File .\INSTALAR.ps1
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Write-Host "== AULA DIGITAL UNOi :: Instalador ==" -ForegroundColor Green
Write-Host "Carpeta: $root"
Write-Host ""

function Find-Php {
  $candidates = @(
    "C:\AppServ\php7\php.exe",
    "C:\AppServ\php8\php.exe",
    "C:\xampp\php\php.exe",
    "C:\wamp64\bin\php\php*\php.exe"
  )
  foreach ($c in $candidates) {
    $found = Get-Item $c -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($found) { return $found.FullName }
  }
  $cmd = Get-Command php -ErrorAction SilentlyContinue
  if ($cmd) { return $cmd.Source }
  return $null
}

function Find-Mysql {
  $candidates = @(
    "C:\AppServ\MySQL8\bin\mysql.exe",
    "C:\AppServ\MySQL\bin\mysql.exe",
    "C:\xampp\mysql\bin\mysql.exe",
    "C:\wamp64\bin\mysql\mysql*\bin\mysql.exe"
  )
  foreach ($c in $candidates) {
    $found = Get-Item $c -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($found) { return $found.FullName }
  }
  $cmd = Get-Command mysql -ErrorAction SilentlyContinue
  if ($cmd) { return $cmd.Source }
  return $null
}

$php = Find-Php
$mysql = Find-Mysql
if (-not $php) { throw "No se encontró PHP. Instala AppServ/XAMPP o agrega php.exe al PATH." }
if (-not $mysql) { throw "No se encontró mysql.exe. Instala AppServ/XAMPP o agrega mysql al PATH." }
Write-Host "PHP:   $php"
Write-Host "MySQL: $mysql"
Write-Host ""

$dbName = Read-Host "Nombre de base de datos [cobach_ada]"
if ([string]::IsNullOrWhiteSpace($dbName)) { $dbName = 'cobach_ada' }
$dbUser = Read-Host "Usuario MySQL de la app [cobach_app]"
if ([string]::IsNullOrWhiteSpace($dbUser)) { $dbUser = 'cobach_app' }
$dbPass = Read-Host "Contraseña MySQL de la app [Cda_2026_Gro#Ada]"
if ([string]::IsNullOrWhiteSpace($dbPass)) { $dbPass = 'Cda_2026_Gro#Ada' }
$rootUser = Read-Host "Usuario admin MySQL [root]"
if ([string]::IsNullOrWhiteSpace($rootUser)) { $rootUser = 'root' }
$rootPass = Read-Host "Contraseña admin MySQL (se usa solo para crear BD/usuario)"

Write-Host "" 
Write-Host "Creando base de datos y usuario..." -ForegroundColor Cyan
$sql = @"
CREATE DATABASE IF NOT EXISTS ``$dbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$dbUser'@'localhost' IDENTIFIED BY '$dbPass';
CREATE USER IF NOT EXISTS '$dbUser'@'127.0.0.1' IDENTIFIED BY '$dbPass';
ALTER USER '$dbUser'@'localhost' IDENTIFIED BY '$dbPass';
ALTER USER '$dbUser'@'127.0.0.1' IDENTIFIED BY '$dbPass';
GRANT ALL PRIVILEGES ON ``$dbName``.* TO '$dbUser'@'localhost';
GRANT ALL PRIVILEGES ON ``$dbName``.* TO '$dbUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@
$tmpSql = Join-Path $env:TEMP 'aula_unoi_setup.sql'
[IO.File]::WriteAllText($tmpSql, $sql)
$mysqlArgs = @("-u", $rootUser)
if ($rootPass -ne '') { $mysqlArgs += "--password=$rootPass" }
$mysqlArgs += @("-e", "source $($tmpSql.Replace('\','/'))")
& $mysql @mysqlArgs
if ($LASTEXITCODE -ne 0) { throw "No se pudo crear la base de datos/usuario. Revisa credenciales de MySQL." }
Remove-Item $tmpSql -Force -ErrorAction SilentlyContinue

# Escribir config local
$configPath = Join-Path $root 'config\database.local.php'
$config = @"
<?php
return [
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => '$dbName',
    'username' => '$dbUser',
    'password' => '$dbPass',
    'charset' => 'utf8mb4',
];
"@
[IO.File]::WriteAllText($configPath, $config)
Write-Host "Configuración guardada en config/database.local.php" -ForegroundColor Green

Write-Host "Importando esquema y datos iniciales..." -ForegroundColor Cyan
Push-Location $root
& $php (Join-Path $root 'database\seed.php')
$seedExit = $LASTEXITCODE
Pop-Location
if ($seedExit -ne 0) { throw "El seed terminó con errores." }

Write-Host ""
Write-Host "Instalación completada." -ForegroundColor Green
Write-Host "Abre: http://localhost/open_code/cobach-ada/" -ForegroundColor Yellow
Write-Host "Docente: ada.galeana / gaba1963 (cámbiala tras el primer acceso)" -ForegroundColor Yellow
