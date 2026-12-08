$ErrorActionPreference = "Stop"
$source = Join-Path $env:USERPROFILE "Documents\GitHub\COS10026-WikiPlant-Group"
$name = "WikiPlant_Group_QA_20261208_01"
$database = $name.ToLowerInvariant()
$qa = Join-Path "C:\xampp\htdocs" $name
$mysql = "C:\xampp\mysql\bin\mysql.exe"
$php = "C:\xampp\php\php.exe"
$utf8 = New-Object System.Text.UTF8Encoding($false)

if (!(Test-Path "$source\identify.php") -or !(Test-Path $mysql) -or !(Test-Path $php)) {
    throw "Group source or XAMPP executable not found."
}
if (Test-Path $qa) { throw "QA folder already exists. No existing folder was overwritten." }
if ((git -C $source branch --show-current) -ne "group-submission") { throw "Wrong source branch." }
if ([IO.File]::ReadAllText("$source\identify.php") -notmatch 'Plant Identification Demonstration') {
    throw "Source is not the expected static Group version."
}

# Check the default local XAMPP database connection, without changing any database.
$existing = @(& $mysql --user=root --batch --skip-column-names -e "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='$database';")
if ($LASTEXITCODE -ne 0) { throw "Local MySQL root connection failed. No database imported." }
if ($existing.Count -gt 0) { throw "QA database already exists. No existing database was overwritten." }

$config = [IO.File]::ReadAllText("$source\includes\db_config.inc")
if ($config -notmatch '\bwikiplant_db\b') { throw "Unexpected DB configuration." }
$config = [regex]::Replace($config, '\bwikiplant_db\b', $database)
# Both files may contain a database name (including fallback settings).
$connect = [IO.File]::ReadAllText("$source\includes\db_connect.inc")
$connect = [regex]::Replace($connect, '\bwikiplant_db\b', $database)
$other = @(git -C $source grep -l -F "wikiplant_db" -- "*.php" "*.inc" | Where-Object { $_ -notin @("includes/db_config.inc", "includes/db_connect.inc") })
if ($other.Count -gt 0) { throw ("Unexpected database-name references: " + ($other -join ", ")) }
if ($config -match '\bwikiplant_db\b' -or $connect -match '\bwikiplant_db\b') { throw "Original database name remains in QA settings." }
Write-Host "[PASS] Both database configuration files checked" -ForegroundColor Green

$sql = [IO.File]::ReadAllText("$source\wikiplant_db.sql")
$directives = [regex]::Matches($sql, '(?im)^\s*(?:CREATE\s+(?:DATABASE|SCHEMA)|DROP\s+(?:DATABASE|SCHEMA)|USE\s+)[^\r\n;]*')
if ($directives.Count -ne 2 -or $sql -notmatch '(?im)^\s*CREATE DATABASE IF NOT EXISTS `wikiplant_db`' -or $sql -notmatch '(?im)^\s*USE `wikiplant_db`;') {
    throw "Unexpected SQL database directives. No database imported."
}
$sql = [regex]::Replace($sql, '\bwikiplant_db\b', $database)

# Copy the current tracked source, including uncommitted Group changes.
$files = @(git -C $source -c core.quotepath=false ls-files)
if ($LASTEXITCODE -ne 0 -or $files.Count -eq 0) { throw "Cannot enumerate source files." }
New-Item -ItemType Directory -Path $qa | Out-Null
foreach ($file in $files) {
    $src = Join-Path $source $file
    $dst = Join-Path $qa $file
    if (!(Test-Path -LiteralPath $src -PathType Leaf)) { throw "Missing tracked file: $file" }
    New-Item -ItemType Directory -Path (Split-Path $dst) -Force | Out-Null
    Copy-Item -LiteralPath $src -Destination $dst
}
[IO.File]::WriteAllText("$qa\includes\db_config.inc", $config, $utf8)
[IO.File]::WriteAllText("$qa\includes\db_connect.inc", $connect, $utf8)
[IO.File]::WriteAllText("$qa\wikiplant_db.sql", $sql, $utf8)
foreach ($file in @("includes/db_config.inc", "includes/db_connect.inc")) {
    & $php -l (Join-Path $qa $file)
    if ($LASTEXITCODE -ne 0) { throw "QA configuration syntax failed: $file" }
}
foreach ($file in $files) {
    if ($file -match '\.(php|inc)$') {
        if ([IO.File]::ReadAllText((Join-Path $qa $file)) -match '(?i)\bwikiplant_db\b') {
            throw "Original database reference remains in QA copy: $file"
        }
    }
}
Write-Host "[PASS] QA-only database settings verified" -ForegroundColor Green

$seed = @'
INSERT INTO `user`
(username,password,email,phone,address)
VALUES
('WikiQATest','$2y$10$KTqYhsmgvhvBOlLASXlM7OXBHe6TYOtv4G2PT6qAphbZcxeTLtzry','wikiplant.qa@example.com','0123456789','QA Test Address');

INSERT INTO `register`
(first_name,last_name,username,email,phone_number,street_address,city_town,state,postcode)
VALUES
('Wiki','Tester','WikiQATest','wikiplant.qa@example.com','0123456789','QA Test Address','Kuching','Sarawak','93000');
'@
$import = Join-Path $env:TEMP ($name + "-" + [guid]::NewGuid().ToString("N") + ".sql")
[IO.File]::WriteAllText($import, $sql + "`r`nUSE " + $database + ";`r`n" + $seed + "`r`n", $utf8)
$p = Start-Process -FilePath $mysql -ArgumentList @("--user=root","--default-character-set=utf8mb4") -RedirectStandardInput $import -NoNewWindow -Wait -PassThru
if ($p.ExitCode -ne 0) { throw "QA SQL import failed. Do not run Selenium; send the error. Existing main database was not targeted." }
Remove-Item -LiteralPath $import
& $mysql --user=root --database=$database --batch -e "SELECT DATABASE() AS QA_database; SELECT COUNT(*) AS plant_count FROM plant; SELECT COUNT(*) AS QA_accounts FROM user WHERE username='WikiQATest';"
if ($LASTEXITCODE -ne 0) { throw "QA verification failed." }
Write-Host "[PASS] Fresh Group QA environment prepared" -ForegroundColor Green
Write-Host "URL: http://localhost/$name/index.php"
Write-Host "Database: $database"
Write-Host "Use a separate Firefox profile or clear localhost cookies before running the Group suite."
