<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log the incoming request
        Log::info('Incoming Request', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'input' => $request->all(),
            'headers' => $request->headers->all()
        ]);

        try {
            $response = $next($request);
            
            // Get response content for error analysis
            $responseContent = $response->getContent();
            $responseData = json_decode($responseContent, true);
            
            // Log the response with detailed error information
            $logData = [
                'status' => $response->getStatusCode(),
                'method' => $request->method(),
                'url' => $request->fullUrl(),
            ];
            
            // Add detailed error information for non-success responses
            if ($response->getStatusCode() >= 400) {
                $logData['error_type'] = $this->getErrorType($response->getStatusCode());
                $logData['error_message'] = $this->getErrorMessage($responseData, $response->getStatusCode());
                
                if (isset($responseData['errors'])) {
                    $logData['validation_errors'] = $responseData['errors'];
                }
                
                if (isset($responseData['message'])) {
                    $logData['server_message'] = $responseData['message'];
                }
                
                Log::error('API Error Response', $logData);
            } else {
                Log::info('Outgoing Response', $logData);
            }
            
            return $response;
            
        } catch (\Exception $e) {
            // Log any exceptions that occur
            Log::error('API Exception', [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }
    
    private function getErrorType(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            422 => 'Validation Error',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            default => 'Unknown Error'
        };
    }
    
    private function getErrorMessage(?array $responseData, int $statusCode): string
    {
        if ($statusCode === 422 && isset($responseData['errors'])) {
            $errors = [];
            foreach ($responseData['errors'] as $field => $fieldErrors) {
                $errors[] = "$field: " . implode(', ', $fieldErrors);
            }
            return 'Validation failed: ' . implode('; ', $errors);
        }
        
        if (isset($responseData['message'])) {
            return $responseData['message'];
        }
        
        return $this->getErrorType($statusCode);
    }
} 