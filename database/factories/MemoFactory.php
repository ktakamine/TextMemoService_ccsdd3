<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Memo>
 */
class MemoFactory extends Factory
{
  /**
   * モデルのデフォルト状態を定義する
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    return [
      'user_id' => User::factory(),
      'title'   => fake()->sentence(4),
      'body'    => fake()->paragraphs(2, true),
    ];
  }
}
