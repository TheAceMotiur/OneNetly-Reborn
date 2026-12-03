<?php

namespace Database\Factories;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeChunk>
 */
class KnowledgeChunkFactory extends Factory
{
    /**
     * The model the factory creates.
     *
     * @var class-string<KnowledgeChunk>
     */
    protected $model = KnowledgeChunk::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'knowledge_document_id' => KnowledgeDocument::factory(),
            'user_id' => fn (array $attributes): int => (int) KnowledgeDocument::query()
                ->findOrFail($attributes['knowledge_document_id'])
                ->user_id,
            'position' => 0,
            'content' => fake()->paragraph(3),
            'embedding' => null,
        ];
    }

    /**
     * Give the chunk a fixed vector for similarity checks.
     *
     * @param  list<float>  $vector
     */
    public function embedded(array $vector): static
    {
        return $this->state(fn (array $attributes): array => [
            'embedding' => $vector,
        ]);
    }
}
