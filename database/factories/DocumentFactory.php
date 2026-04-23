<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $filename = fake()->slug().'.pdf';

        return [
            'tenant_id' => Tenant::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'original_filename' => $filename,
            'disk' => 'local',
            'path' => 'documents/'.$filename,
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 5_000_000),
            'extracted_text' => null,
            'status' => DocumentStatus::Pending,
            'failure_reason' => null,
            'processed_at' => null,
        ];
    }

    public function processed(): static
    {
        return $this->state(fn () => [
            'status' => DocumentStatus::Completed,
            'extracted_text' => fake()->paragraphs(3, true),
            'processed_at' => now(),
        ]);
    }

    public function failed(string $reason = 'Extraction failed'): static
    {
        return $this->state(fn () => [
            'status' => DocumentStatus::Failed,
            'failure_reason' => $reason,
        ]);
    }
}
