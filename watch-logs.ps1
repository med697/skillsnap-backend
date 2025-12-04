# Laravel Log Monitor Script
# Usage: .\watch-logs.ps1

Write-Host "🔍 Laravel Log Monitor" -ForegroundColor Green
Write-Host "Monitoring: storage/logs/laravel.log" -ForegroundColor Yellow
Write-Host "Press Ctrl+C to stop monitoring" -ForegroundColor Red
Write-Host ""

# Check if log file exists
if (-not (Test-Path "storage/logs/laravel.log")) {
    Write-Host "❌ Error: storage/logs/laravel.log not found!" -ForegroundColor Red
    Write-Host "Make sure you are in the Laravel project root directory." -ForegroundColor Yellow
    exit 1
}

# Show last 10 lines and then follow
Write-Host "📋 Last 10 log entries:" -ForegroundColor Cyan
Get-Content "storage/logs/laravel.log" -Tail 10

Write-Host ""
Write-Host "🔄 Following new log entries..." -ForegroundColor Green
Write-Host ""

# Follow the log file in real-time
Get-Content "storage/logs/laravel.log" -Wait -Tail 0 