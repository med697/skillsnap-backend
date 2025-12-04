# ==============================================
#  ULTIMATE Colorful Laravel Log Viewer (ASCII)
#  ------------------------------------------
#  Usage: .\color-watch-logs.ps1
#  (Run in your Laravel project root)
# ==============================================

$logFile = "storage/logs/laravel.log"

if (-not (Test-Path $logFile)) {
    Write-Host "[ERROR] $logFile not found!" -ForegroundColor Red
    Write-Host "Make sure you are in the Laravel project root directory." -ForegroundColor Yellow
    exit 1
}

Write-Host ""; Write-Host "[INFO] ULTIMATE Colorful Laravel Log Monitor (ASCII)" -ForegroundColor Green
Write-Host "Monitoring: $logFile" -ForegroundColor Yellow
Write-Host "Press Ctrl+C to stop monitoring" -ForegroundColor Red
Write-Host ""

function Show-LogLine {
    param([string]$line)
    if ($line -match "^\[(.*?)\] (\w+)\.(\w+): (.*)$") {
        $date = $matches[1]
        $env = $matches[2]
        $level = $matches[3].ToUpper()
        $msg = $matches[4]

        # Level color and ASCII icon
        switch ($level) {
            "INFO"     { $levelColor = "Green"; $levelBox = "[INFO]" }
            "ERROR"    { $levelColor = "Red"; $levelBox = "[ERROR]" }
            "WARNING"  { $levelColor = "Yellow"; $levelBox = "[WARN ]" }
            "DEBUG"    { $levelColor = "Magenta"; $levelBox = "[DEBUG]" }
            "CRITICAL" { $levelColor = "DarkRed"; $levelBox = "[CRIT ]" }
            default     { $levelColor = "White"; $levelBox = "[LOG  ]" }
        }

        # Print separator
        Write-Host ("-"*80) -ForegroundColor DarkGray
        
        # Print date and level
        Write-Host "[$date]" -ForegroundColor Cyan -NoNewline
        Write-Host " $env." -ForegroundColor DarkGray -NoNewline
        Write-Host "$levelBox" -ForegroundColor $levelColor -NoNewline
        Write-Host ": " -NoNewline
        
        # Parse and colorize the message with detailed error information
        if ($msg -match '"status":(\d+)') {
            $statusCode = $matches[1]
            $statusColor = if ($statusCode -match "^2") { "Green" } elseif ($statusCode -match "^4") { "Yellow" } elseif ($statusCode -match "^5") { "Red" } else { "White" }
            $beforeStatus = $msg.Substring(0, $msg.IndexOf('"status":'))
            $afterStatus = $msg.Substring($msg.IndexOf('"status":') + 9 + $statusCode.Length)
            Write-Host $beforeStatus -ForegroundColor White -NoNewline
            Write-Host '"status":' -ForegroundColor White -NoNewline
            Write-Host $statusCode -ForegroundColor $statusColor -NoNewline
            Write-Host $afterStatus -ForegroundColor White

            # Show detailed error information if available
            $errType = $null; $errMsg = $null; $valErrs = $null; $srvMsg = $null
            if ($msg -match '"error_type":"([^"]*)"') { $errType = $matches[1] }
            if ($msg -match '"error_message":"([^"]*)"') { $errMsg = $matches[1] }
            if ($msg -match '"validation_errors":\s*(\{[^}]*\})') { $valErrs = $matches[1] }
            if ($msg -match '"server_message":"([^"]*)"') { $srvMsg = $matches[1] }
            if ($errType) { Write-Host "[ERROR TYPE] $errType" -ForegroundColor Red }
            if ($errMsg) { Write-Host "[ERROR MSG] $errMsg" -ForegroundColor Red }
            if ($valErrs) {
                Write-Host "[VALIDATION] Validation Errors Detected!" -ForegroundColor Yellow
                Write-Host "   Details: $valErrs" -ForegroundColor Yellow
            }
            if ($srvMsg) { Write-Host "[SERVER] $srvMsg" -ForegroundColor Cyan }
            if ($statusCode -match "^2") { Write-Host "[SUCCESS] Request completed successfully!" -ForegroundColor Green }
        } else {
            Write-Host $msg -ForegroundColor White
        }
        # Check for exception information
        $exception = $null; $file = $null; $lineNum = $null
        if ($msg -match '"exception":"([^"]*)"') { $exception = $matches[1] }
        if ($msg -match '"file":"([^"]*)"') { $file = $matches[1] }
        if ($msg -match '"line":(\d+)') { $lineNum = $matches[1] }
        if ($exception) { Write-Host "[EXCEPTION] $exception" -ForegroundColor Red }
        if ($file) { Write-Host "[FILE] $file" -ForegroundColor DarkYellow }
        if ($lineNum) { Write-Host "[LINE] $lineNum" -ForegroundColor DarkYellow }
    } elseif ($line -match "^#\d+") {
        Write-Host $line -ForegroundColor DarkGray
    } elseif ($line.Trim() -eq "") {
        Write-Host ""
    } else {
        Write-Host $line -ForegroundColor Gray
    }
}

Get-Content $logFile -Tail 10 -Wait | ForEach-Object { Show-LogLine $_ } 