<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Portfolio;
use App\Models\PortfolioSection;
use App\Models\PortfolioItem;
use App\Models\Media;
use App\Enums\PortfolioSectionType;
use App\Enums\MediaType;
use Illuminate\Database\Seeder;

class PortfolioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all workers
        $workers = User::where('role', 'TRAVAILLEUR')->get();

        if ($workers->isEmpty()) {
            $this->command->warn('No workers found. Please run SampleUsersSeeder first.');
            return;
        }

        $this->command->info("Creating portfolios for {$workers->count()} workers...");

        foreach ($workers as $worker) {
            $this->createPortfolioForWorker($worker);
        }

        $this->command->info('All portfolios created successfully!');
    }

    private function createPortfolioForWorker(User $worker): void
    {
        $this->command->info("Creating portfolio for {$worker->name} ({$worker->email})...");

        // Create or get portfolio
        $portfolio = Portfolio::firstOrCreate(
            ['user_id' => $worker->id],
            ['public_url' => $worker->username ?? strtolower(str_replace(' ', '', $worker->name))]
        );

        // Create sections based on worker's main skill
        $sectionsData = $this->getSectionsForWorker($worker);

        foreach ($sectionsData as $sectionData) {
            $section = PortfolioSection::firstOrCreate(
                [
                    'portfolio_id' => $portfolio->id,
                    'type' => $sectionData['type'],
                ],
                [
                    'title' => $sectionData['title'],
                    'order' => $sectionData['order'],
                ]
            );

            // Create items for this section
            if (isset($sectionData['items'])) {
                foreach ($sectionData['items'] as $index => $itemData) {
                    $item = PortfolioItem::firstOrCreate(
                        [
                            'section_id' => $section->id,
                            'title' => $itemData['title'],
                        ],
                        [
                            'description' => $itemData['description'] ?? '',
                            'order' => $index + 1,
                            'skill' => $itemData['skill'] ?? null,
                            'has_proof' => $itemData['has_proof'] ?? false,
                            'skill_validated' => $itemData['skill_validated'] ?? false,
                            'skill_validated_at' => $itemData['skill_validated_at'] ?? null,
                            'validated_by' => $itemData['validated_by'] ?? null,
                            'validation_notes' => $itemData['validation_notes'] ?? null,
                        ]
                    );

                    // Create media for items with proof
                    if (isset($itemData['media']) && is_array($itemData['media'])) {
                        foreach ($itemData['media'] as $mediaData) {
                            Media::firstOrCreate(
                                [
                                    'item_id' => $item->id,
                                    'url' => $mediaData['url'],
                                ],
                                [
                                    'type' => $mediaData['type'],
                                ]
                            );
                        }
                        // Update has_proof if media exists
                        $item->update(['has_proof' => true]);
                    }
                }
            }
        }

        $this->command->info("  ✓ Portfolio created for {$worker->name}");
    }

    private function getSectionsForWorker(User $worker): array
    {
        $mainSkill = strtolower($worker->main_skill ?? 'general');

        // Define skill-specific portfolios
        $portfolios = [
            'plumbing' => $this->getPlumbingPortfolio(),
            'electrical' => $this->getElectricalPortfolio(),
            'carpentry' => $this->getCarpentryPortfolio(),
            'painting' => $this->getPaintingPortfolio(),
            'general' => $this->getGeneralPortfolio(),
        ];

        // Match worker skill or use general
        $skillKey = 'general';
        foreach (array_keys($portfolios) as $key) {
            if (str_contains($mainSkill, $key)) {
                $skillKey = $key;
                break;
            }
        }

        return $portfolios[$skillKey] ?? $portfolios['general'];
    }

    private function getPlumbingPortfolio(): array
    {
        return [
            [
                'type' => PortfolioSectionType::SKILLS,
                'title' => 'Plumbing Skills',
                'order' => 1,
                'items' => [
                    [
                        'title' => 'Residential Plumbing',
                        'description' => 'Expert in residential plumbing systems including sinks, toilets, showers, and water heaters.',
                        'skill' => 'Residential Plumbing',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(30),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Excellent work quality, skill validated',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?w=800&h=600&fit=crop'],
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1607472586893-edb57bdc0e39?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Commercial Plumbing',
                        'description' => 'Specialized in commercial plumbing installations and maintenance for businesses.',
                        'skill' => 'Commercial Plumbing',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(25),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Professional grade work',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Pipe Repair & Installation',
                        'description' => 'Expert in pipe repair, replacement, and new installation projects.',
                        'skill' => 'Pipe Repair',
                        'has_proof' => true,
                        'skill_validated' => false,
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1621905252472-66af62c81645?w=800&h=600&fit=crop'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::WORK_SAMPLES,
                'title' => 'Recent Projects',
                'order' => 2,
                'items' => [
                    [
                        'title' => 'Kitchen Remodel - Complete Plumbing Overhaul',
                        'description' => 'Complete plumbing system replacement for a 1950s home kitchen renovation.',
                        'skill' => 'Kitchen Plumbing',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Bathroom Renovation - Modern Fixtures Installation',
                        'description' => 'Installed modern fixtures including rain shower, dual vanity, and smart toilet.',
                        'skill' => 'Bathroom Plumbing',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::CERTIFICATIONS,
                'title' => 'Licenses & Certifications',
                'order' => 3,
                'items' => [
                    [
                        'title' => 'Master Plumber License',
                        'description' => 'Licensed Master Plumber with 10+ years of experience. License #MP-12345',
                        'skill' => 'Licensed Professional',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(90),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'License verified',
                        'media' => [
                            ['type' => MediaType::PDF, 'url' => 'https://example.com/certificates/master-plumber-license.pdf'],
                        ],
                    ],
                    [
                        'title' => 'Backflow Prevention Certification',
                        'description' => 'Certified in backflow prevention and cross-connection control.',
                        'skill' => 'Backflow Prevention',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(60),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::PDF, 'url' => 'https://example.com/certificates/backflow-cert.pdf'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::EXPERIENCE,
                'title' => 'Professional Experience',
                'order' => 4,
                'items' => [
                    [
                        'title' => 'Senior Plumber - ABC Plumbing Co.',
                        'description' => 'Led team of 5 plumbers, managed commercial projects worth $500K+ annually.',
                        'skill' => 'Project Management',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Residential Plumbing Specialist',
                        'description' => 'Specialized in high-end residential plumbing for luxury homes.',
                        'skill' => 'Residential Plumbing',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
        ];
    }

    private function getElectricalPortfolio(): array
    {
        return [
            [
                'type' => PortfolioSectionType::SKILLS,
                'title' => 'Electrical Skills',
                'order' => 1,
                'items' => [
                    [
                        'title' => 'Residential Electrical Work',
                        'description' => 'Expert in residential electrical systems including wiring, panel upgrades, and troubleshooting.',
                        'skill' => 'Residential Electrical',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(20),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Professional installation work',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?w=800&h=600&fit=crop'],
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Commercial Electrical Systems',
                        'description' => 'Specialized in commercial electrical installations and maintenance.',
                        'skill' => 'Commercial Electrical',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(15),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1607472586893-edb57bdc0e39?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Smart Home Integration',
                        'description' => 'Expert in smart home automation and electrical system integration.',
                        'skill' => 'Smart Home',
                        'has_proof' => true,
                        'skill_validated' => false,
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1621905252472-66af62c81645?w=800&h=600&fit=crop'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::WORK_SAMPLES,
                'title' => 'Recent Projects',
                'order' => 2,
                'items' => [
                    [
                        'title' => 'Office Building - Complete Rewiring',
                        'description' => 'Complete electrical rewiring for 5-story office building with modern energy-efficient systems.',
                        'skill' => 'Commercial Electrical',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Smart Home Installation',
                        'description' => 'Installed complete smart home system with automated lighting, security, and HVAC control.',
                        'skill' => 'Smart Home',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::CERTIFICATIONS,
                'title' => 'Licenses & Certifications',
                'order' => 3,
                'items' => [
                    [
                        'title' => 'Master Electrician License',
                        'description' => 'Licensed Master Electrician with 15+ years of experience. License #ME-67890',
                        'skill' => 'Licensed Professional',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(100),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::PDF, 'url' => 'https://example.com/certificates/master-electrician-license.pdf'],
                        ],
                    ],
                    [
                        'title' => 'NEC Code Certification',
                        'description' => 'Certified in National Electrical Code (NEC) compliance.',
                        'skill' => 'Code Compliance',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(70),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::PDF, 'url' => 'https://example.com/certificates/nec-cert.pdf'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::EXPERIENCE,
                'title' => 'Professional Experience',
                'order' => 4,
                'items' => [
                    [
                        'title' => 'Lead Electrician - XYZ Electrical Services',
                        'description' => 'Managed electrical projects for commercial and residential clients.',
                        'skill' => 'Project Management',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Electrical Contractor',
                        'description' => 'Independent contractor specializing in high-end residential electrical work.',
                        'skill' => 'Residential Electrical',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
        ];
    }

    private function getCarpentryPortfolio(): array
    {
        return [
            [
                'type' => PortfolioSectionType::SKILLS,
                'title' => 'Carpentry Skills',
                'order' => 1,
                'items' => [
                    [
                        'title' => 'Custom Furniture Making',
                        'description' => 'Expert in creating custom furniture pieces including tables, chairs, and cabinets.',
                        'skill' => 'Furniture Making',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(40),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Beautiful craftsmanship',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1506439773649-6e0eb8cfb237?w=800&h=600&fit=crop'],
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1581539250439-c96689b516dd?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Cabinet Installation',
                        'description' => 'Specialized in custom cabinet design and installation for kitchens and bathrooms.',
                        'skill' => 'Cabinet Making',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(35),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Woodworking & Finishing',
                        'description' => 'Expert in woodworking techniques and professional finishing.',
                        'skill' => 'Woodworking',
                        'has_proof' => true,
                        'skill_validated' => false,
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800&h=600&fit=crop'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::WORK_SAMPLES,
                'title' => 'Recent Projects',
                'order' => 2,
                'items' => [
                    [
                        'title' => 'Custom Kitchen Cabinets',
                        'description' => 'Designed and built custom kitchen cabinets for luxury home renovation.',
                        'skill' => 'Cabinet Making',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Handcrafted Dining Table',
                        'description' => 'Created beautiful handcrafted dining table from reclaimed wood.',
                        'skill' => 'Furniture Making',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::CERTIFICATIONS,
                'title' => 'Licenses & Certifications',
                'order' => 3,
                'items' => [
                    [
                        'title' => 'Woodworking Certification',
                        'description' => 'Certified in advanced woodworking techniques and safety.',
                        'skill' => 'Woodworking',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(80),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::PDF, 'url' => 'https://example.com/certificates/woodworking-cert.pdf'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::EXPERIENCE,
                'title' => 'Professional Experience',
                'order' => 4,
                'items' => [
                    [
                        'title' => 'Master Carpenter - Custom Woodworks',
                        'description' => 'Led custom furniture and cabinetry projects for high-end clients.',
                        'skill' => 'Furniture Making',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
        ];
    }

    private function getPaintingPortfolio(): array
    {
        return [
            [
                'type' => PortfolioSectionType::SKILLS,
                'title' => 'Painting Skills',
                'order' => 1,
                'items' => [
                    [
                        'title' => 'Interior Painting',
                        'description' => 'Expert in interior painting including walls, ceilings, and trim work.',
                        'skill' => 'Interior Painting',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(28),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Clean, professional work',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800&h=600&fit=crop'],
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1506439773649-6e0eb8cfb237?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Exterior Painting',
                        'description' => 'Specialized in exterior painting with weather-resistant finishes.',
                        'skill' => 'Exterior Painting',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(22),
                        'validated_by' => 'Admin User',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1581539250439-c96689b516dd?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Decorative Painting',
                        'description' => 'Expert in decorative painting techniques including faux finishes and murals.',
                        'skill' => 'Decorative Painting',
                        'has_proof' => true,
                        'skill_validated' => false,
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::WORK_SAMPLES,
                'title' => 'Recent Projects',
                'order' => 2,
                'items' => [
                    [
                        'title' => 'Complete Home Interior Paint',
                        'description' => 'Painted entire home interior including 5 bedrooms, 3 bathrooms, and living areas.',
                        'skill' => 'Interior Painting',
                        'has_proof' => false,
                        'media' => [],
                    ],
                    [
                        'title' => 'Commercial Building Exterior',
                        'description' => 'Exterior painting project for 3-story commercial building.',
                        'skill' => 'Exterior Painting',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::EXPERIENCE,
                'title' => 'Professional Experience',
                'order' => 3,
                'items' => [
                    [
                        'title' => 'Professional Painter - Colorful Coats',
                        'description' => 'Completed hundreds of residential and commercial painting projects.',
                        'skill' => 'Painting',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
        ];
    }

    private function getGeneralPortfolio(): array
    {
        return [
            [
                'type' => PortfolioSectionType::SKILLS,
                'title' => 'My Skills',
                'order' => 1,
                'items' => [
                    [
                        'title' => 'General Handyman Services',
                        'description' => 'Versatile handyman with experience in various home repair and maintenance tasks.',
                        'skill' => 'Handyman',
                        'has_proof' => true,
                        'skill_validated' => true,
                        'skill_validated_at' => now()->subDays(50),
                        'validated_by' => 'Admin User',
                        'validation_notes' => 'Reliable worker',
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1506439773649-6e0eb8cfb237?w=800&h=600&fit=crop'],
                        ],
                    ],
                    [
                        'title' => 'Home Repair & Maintenance',
                        'description' => 'Expert in general home repair and maintenance tasks.',
                        'skill' => 'Home Repair',
                        'has_proof' => true,
                        'skill_validated' => false,
                        'media' => [
                            ['type' => MediaType::IMAGE, 'url' => 'https://images.unsplash.com/photo-1581539250439-c96689b516dd?w=800&h=600&fit=crop'],
                        ],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::WORK_SAMPLES,
                'title' => 'Recent Projects',
                'order' => 2,
                'items' => [
                    [
                        'title' => 'Home Maintenance Project',
                        'description' => 'Completed various home maintenance tasks for client.',
                        'skill' => 'Handyman',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
            [
                'type' => PortfolioSectionType::EXPERIENCE,
                'title' => 'Professional Experience',
                'order' => 3,
                'items' => [
                    [
                        'title' => 'General Contractor',
                        'description' => 'Experienced in various construction and repair projects.',
                        'skill' => 'General Contracting',
                        'has_proof' => false,
                        'media' => [],
                    ],
                ],
            ],
        ];
    }
}





