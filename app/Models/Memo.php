<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * メモモデル
 * ユーザーが作成するテキストメモを表す
 */
class Memo extends Model
{
  use HasFactory;
  use SoftDeletes;

  /**
   * 一括代入可能な属性
   */
  protected $fillable = [
    'user_id',
    'title',
    'body',
  ];

  /**
   * このメモを所有するユーザー
   */
  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }
}
