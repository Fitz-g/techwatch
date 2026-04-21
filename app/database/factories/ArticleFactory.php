<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title'          => $this->faker->sentence(8),
            'url'            => $this->faker->unique()->url(),
            'source'         => $this->faker->randomElement(['hacker_news', 'dev_to', 'lobsters']),
            'date_published' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'summary'        => $this->faker->paragraph(3),
            'category'       => $this->faker->randomElement(['php', 'javascript', 'devops', 'ai', null]),
            'status'         => 'pending',
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published']);
    }

    public function ignored(): static
    {
        return $this->state(['status' => 'ignored']);
    }
}
