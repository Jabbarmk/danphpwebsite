# ============================================================================
#  deploy.ps1 - upload the files listed in deploy_files.txt to the live server
#  over FTP (uses curl.exe, which ships with Windows 10/11 - nothing to install).
#
#  Usage (from the project folder, in PowerShell):
#      .\deploy.ps1                          # prompts for server/user/password
#      .\deploy.ps1 -DryRun                  # only shows what would be uploaded
#      .\deploy.ps1 -Server ftp.example.com -Username u119118418 ...
#
#  Credentials can also come from environment variables:
#      FTP_SERVER, FTP_USERNAME, FTP_PASSWORD  (same names as the old GitHub
#      Action secrets). The password can be omitted and typed at the prompt.
#
#  Remote base directory defaults to /public_html (Hostinger).
# ============================================================================
param(
    [string]$Server    = $env:FTP_SERVER,
    [string]$Username  = $env:FTP_USERNAME,
    [string]$Password  = $env:FTP_PASSWORD,
    [string]$RemoteDir = "/public_html",
    [string]$FileList  = (Join-Path $PSScriptRoot "deploy_files.txt"),
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"

# ---- read the file list ----------------------------------------------------
if (-not (Test-Path $FileList)) { Write-Host "File list not found: $FileList" -ForegroundColor Red; exit 1 }
$files = Get-Content $FileList | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" -and -not $_.StartsWith("#") }
if (-not $files) { Write-Host "Nothing to upload - the file list is empty." -ForegroundColor Yellow; exit 0 }

# Every local file must exist before we start
$missing = $files | Where-Object { -not (Test-Path (Join-Path $PSScriptRoot $_)) }
if ($missing) {
    Write-Host "These files are in the list but missing locally - aborting:" -ForegroundColor Red
    $missing | ForEach-Object { Write-Host "  $_" -ForegroundColor Red }
    exit 1
}

Write-Host ""
Write-Host ("{0} file(s) to upload to {1}{2}" -f $files.Count, $(if ($Server) { $Server } else { "<server>" }), $RemoteDir) -ForegroundColor Cyan

if ($DryRun) {
    $files | ForEach-Object { Write-Host "  [dry-run] $_" }
    Write-Host "`nDry run only - nothing was uploaded." -ForegroundColor Yellow
    exit 0
}

# ---- credentials -----------------------------------------------------------
if (-not $Server)   { $Server   = Read-Host "FTP server (e.g. ftp.yourdomain.com or the IP from hPanel)" }
if (-not $Username) { $Username = Read-Host "FTP username" }
if (-not $Password) {
    $sec = Read-Host "FTP password" -AsSecureString
    $Password = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec))
}
if (-not $Server -or -not $Username -or -not $Password) { Write-Host "Server, username and password are all required." -ForegroundColor Red; exit 1 }

$RemoteDir = "/" + $RemoteDir.Trim("/")

# ---- upload ----------------------------------------------------------------
$ok = 0; $failed = @()
foreach ($f in $files) {
    $local  = Join-Path $PSScriptRoot $f
    $remote = "ftp://$Server$RemoteDir/" + ($f -replace "\\", "/")
    Write-Host ("  {0}" -f $f) -NoNewline
    # --ftp-create-dirs makes new folders (e.g. wholesale/) on first upload;
    # --ssl upgrades to FTPS when the server supports it.
    & curl.exe --silent --show-error --ssl --ftp-create-dirs --user "${Username}:${Password}" -T $local $remote 2>$null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "  OK" -ForegroundColor Green
        $ok++
    } else {
        Write-Host "  FAILED (curl exit $LASTEXITCODE)" -ForegroundColor Red
        $failed += $f
    }
}

# ---- summary ---------------------------------------------------------------
Write-Host ""
Write-Host ("Uploaded {0}/{1} file(s)." -f $ok, $files.Count) -ForegroundColor $(if ($failed) { "Yellow" } else { "Green" })
if ($failed) {
    Write-Host "Failed:" -ForegroundColor Red
    $failed | ForEach-Object { Write-Host "  $_" -ForegroundColor Red }
    Write-Host "Re-run the script to retry - already-uploaded files are simply overwritten with the same content." -ForegroundColor Yellow
    exit 1
}

Write-Host ""
Write-Host "Post-deploy notes:" -ForegroundColor Cyan
Write-Host "  - No manual database changes are needed: new tables/columns create themselves"
Write-Host "    on first use, and Admin/Super Admin get the new 'Quotation Requests' permission"
Write-Host "    automatically (staff already logged in must log out and back in once)."
Write-Host "  - Then set the new images/templates in Dashboard > Settings (logo, page covers,"
Write-Host "    about photo, quotation T&C template)."
