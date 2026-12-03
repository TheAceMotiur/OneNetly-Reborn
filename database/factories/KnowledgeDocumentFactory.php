<?php

namespace Database\Factories;

use App\Models\KnowledgeDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeDocument>
 */
class KnowledgeDocumentFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<KnowledgeDocument>
     */
    protected $model = KnowledgeDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'source_type' => KnowledgeDocument::TYPE_TEXT,
            'source_ref' => null,
            'status' => KnowledgeDocument::STATUS_READY,
            'chunk_count' => 1,
            'embedded_count' => 0,
            'indexed_at' => now(),
        ];
    }

    /**
     * Mark the source as failed to index.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => KnowledgeDocument::STATUS_FAILED,
            'error' => 'We could not read any text from that source.',
            'chunk_count' => 0,
            'indexed_at' => null,
        ]);
    }
}
