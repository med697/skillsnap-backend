# Restart Log Monitoring Script
# This will clear the terminal and start fresh log monitoring

Write-Host "🔄 Restarting Log Monitor..." -ForegroundColor Green
Write-Host ""

# Clear the terminal
Clear-Host

Write-Host "📋 Current log file size:" -ForegroundColor Cyan
$logSize = (Get-Item "storage/logs/laravel.log").Length
Write-Host "Size: $($logSize) bytes" -ForegroundColor White

Write-Host ""
Write-Host "📋 Last 5 log entries:" -ForegroundColor Cyan
Get-Content "storage/logs/laravel.log" -Tail 5

Write-Host ""
Write-Host "🔄 Starting real-time log monitor..." -ForegroundColor Green
Write-Host "Press Ctrl+C to stop" -ForegroundColor Red
Write-Host ""

# Start monitoring from the current end of the file
Get-Content "storage/logs/laravel.log" -Wait -Tail 0 