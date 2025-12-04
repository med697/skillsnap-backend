# Test Authentication Script for Skillsnap API
# This script demonstrates how to test authentication with Postman

Write-Host "🔐 Skillsnap API Authentication Test Guide" -ForegroundColor Green
Write-Host "================================================" -ForegroundColor Yellow
Write-Host ""

Write-Host "📋 Step 1: Register a new user" -ForegroundColor Cyan
Write-Host "POST http://127.0.0.1:8000/api/auth/register" -ForegroundColor White
Write-Host "Headers: Content-Type: application/json" -ForegroundColor Gray
Write-Host "Body:" -ForegroundColor Gray
Write-Host '{
  "name": "Test Client",
  "email": "client@test.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "CLIENT",
  "city": "New York",
  "main_skill": "Web Development",
  "quality_score": 4.5,
  "quality_feedback": "Great developer"
}' -ForegroundColor Yellow
Write-Host ""

Write-Host "📋 Step 2: Login with admin" -ForegroundColor Cyan
Write-Host "POST http://127.0.0.1:8000/api/auth/login" -ForegroundColor White
Write-Host "Headers: Content-Type: application/json" -ForegroundColor Gray
Write-Host "Body:" -ForegroundColor Gray
Write-Host '{
  "email": "admin@skillsnap.com",
  "password": "admin123456"
}' -ForegroundColor Yellow
Write-Host ""

Write-Host "📋 Step 3: Use token for authenticated requests" -ForegroundColor Cyan
Write-Host "GET http://127.0.0.1:8000/api/auth/profile" -ForegroundColor White
Write-Host "Headers:" -ForegroundColor Gray
Write-Host "  Authorization: Bearer YOUR_TOKEN_HERE" -ForegroundColor Yellow
Write-Host "  Content-Type: application/json" -ForegroundColor Gray
Write-Host ""

Write-Host "📋 Step 4: Test role-based access" -ForegroundColor Cyan
Write-Host "Admin can access: GET /api/users" -ForegroundColor Green
Write-Host "Client can access: GET /api/projects" -ForegroundColor Green
Write-Host "Client cannot access: GET /api/users (403 error)" -ForegroundColor Red
Write-Host ""

Write-Host "🔍 To see tokens in logs, run: .\color-watch-logs.ps1" -ForegroundColor Magenta
Write-Host ""

Write-Host "💡 Tips:" -ForegroundColor Cyan
Write-Host "- Copy the token from the response" -ForegroundColor White
Write-Host "- Use 'Bearer ' + token in Authorization header" -ForegroundColor White
Write-Host "- Different roles have different permissions" -ForegroundColor White
Write-Host "- Check the logs for detailed request/response info" -ForegroundColor White 