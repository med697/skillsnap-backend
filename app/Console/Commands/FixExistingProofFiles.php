<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\WorkAgreement;

class FixExistingProofFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:proof-files';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix existing proof of work files by copying them to public/storage';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing existing proof of work files...');

        // Get all work agreements with proof files
        // For PostgreSQL, we need to check if the JSON array is not empty
        $agreements = WorkAgreement::whereNotNull('proof_of_work_urls')
            ->whereRaw("proof_of_work_urls::text != '[]'")
            ->whereRaw("proof_of_work_urls::text != 'null'")
            ->get();

        $fixedCount = 0;
        $errorCount = 0;

        foreach ($agreements as $agreement) {
            $proofUrls = $agreement->proof_of_work_urls;
            
            if (!is_array($proofUrls) || empty($proofUrls)) {
                continue;
            }

            foreach ($proofUrls as $url) {
                if (!$url || !is_string($url)) {
                    continue;
                }

                // Extract the relative path from the URL
                // URLs like "/storage/proof_of_work/file.jpg" or "http://.../storage/proof_of_work/file.jpg"
                $relativePath = null;
                
                if (preg_match('/\/storage\/(.+)$/', $url, $matches)) {
                    $relativePath = $matches[1];
                } elseif (str_starts_with($url, '/storage/')) {
                    $relativePath = str_replace('/storage/', '', $url);
                }

                if (!$relativePath) {
                    $this->warn("Could not extract path from URL: $url");
                    continue;
                }

                // Check if file exists in storage
                $fullPath = Storage::disk('public')->path($relativePath);
                $symlinkPath = public_path('storage/' . $relativePath);

                if (!file_exists($fullPath)) {
                    $this->warn("File not found in storage: $fullPath");
                    continue;
                }

                // Copy file if it doesn't exist in public/storage
                if (!file_exists($symlinkPath)) {
                    $symlinkDir = dirname($symlinkPath);
                    if (!is_dir($symlinkDir)) {
                        mkdir($symlinkDir, 0755, true);
                    }
                    
                    if (copy($fullPath, $symlinkPath)) {
                        $fixedCount++;
                        $this->info("✓ Fixed: $relativePath");
                    } else {
                        $errorCount++;
                        $this->error("✗ Failed to copy: $relativePath");
                    }
                } else {
                    $this->line("Already exists: $relativePath");
                }
            }
        }

        $this->newLine();
        $this->info("Fixed $fixedCount files");
        if ($errorCount > 0) {
            $this->warn("Failed to fix $errorCount files");
        }

        return Command::SUCCESS;
    }
}
