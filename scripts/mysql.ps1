# Quản lý MySQL 8.4 dùng riêng cho dự án (data dir nằm trong repo: .mysql/data)
# Cách dùng:
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts/mysql.ps1 start
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts/mysql.ps1 stop
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts/mysql.ps1 status

param(
    [Parameter(Position = 0)]
    [ValidateSet('start', 'stop', 'status')]
    [string]$Action = 'status'
)

$ErrorActionPreference = 'Stop'

$Root      = Split-Path -Parent $PSScriptRoot
$MysqlBin  = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin'
$Mysqld    = Join-Path $MysqlBin 'mysqld.exe'
$Mysql     = Join-Path $MysqlBin 'mysql.exe'
$DataDir   = Join-Path $Root '.mysql\data'
$InitSql   = Join-Path $Root 'scripts\init-db.sql'
$Port      = 3306

function Initialize-HackmateDatabases {
    if (Test-Path $InitSql) {
        Get-Content -Raw $InitSql | & $Mysql -u root -h 127.0.0.1 -P $Port
        if ($LASTEXITCODE -ne 0) {
            throw "Khong the nap scripts\init-db.sql vao MySQL"
        }
    }
}

function Test-DbPort {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $client.Connect('127.0.0.1', $Port)
        $client.Close()
        return $true
    } catch {
        return $false
    }
}

switch ($Action) {
    'status' {
        if (Test-DbPort) { Write-Host "MySQL dang chay tren 127.0.0.1:$Port" -ForegroundColor Green }
        else { Write-Host "MySQL dang tat (port $Port)" -ForegroundColor Yellow }
    }
    'start' {
        if (Test-DbPort) {
            Initialize-HackmateDatabases
            Write-Host "MySQL da chay san tren 127.0.0.1:$Port (da dong bo hackmate & hackmate_testing)" -ForegroundColor Green
            return
        }
        if (-not (Test-Path $DataDir)) { throw "Khong tim thay data dir: $DataDir" }

        Start-Process -FilePath $Mysqld -WindowStyle Hidden -ArgumentList @(
            '--no-defaults',
            "--datadir=$DataDir",
            "--port=$Port",
            '--bind-address=127.0.0.1',
            '--mysqlx=OFF'
        )

        $deadline = (Get-Date).AddSeconds(30)
        while (-not (Test-DbPort)) {
            if ((Get-Date) -gt $deadline) { throw "MySQL khong khoi dong kip trong 30s" }
            Start-Sleep -Milliseconds 500
        }
        Initialize-HackmateDatabases
        Write-Host "Da khoi dong MySQL tren 127.0.0.1:$Port (da dong bo hackmate & hackmate_testing)" -ForegroundColor Green
    }
    'stop' {
        if (-not (Test-DbPort)) {
            Write-Host "MySQL dang tat" -ForegroundColor Yellow
            return
        }
        & $Mysql -u root -h 127.0.0.1 -P $Port -e "SHUTDOWN;"
        Write-Host "Da tat MySQL" -ForegroundColor Green
    }
}
