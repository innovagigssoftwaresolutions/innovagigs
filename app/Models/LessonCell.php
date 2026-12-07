<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonCell extends Model
{
    use HasFactory;

    public const TYPE_HEADING = 'heading';
    public const TYPE_TEXT = 'text';
    public const TYPE_VIDEO = 'video';
    public const TYPE_AUDIO = 'audio';
    public const TYPE_IMAGE = 'image';
    public const TYPE_CODE = 'code';
    public const TYPE_FILE = 'file';
    public const TYPE_LINK = 'link';
    public const TYPE_QUIZ = 'quiz';
    public const TYPE_CALLOUT = 'callout';
    public const TYPE_SEPARATOR = 'separator';

    public const TYPES = [
        self::TYPE_HEADING,
        self::TYPE_TEXT,
        self::TYPE_VIDEO,
        self::TYPE_AUDIO,
        self::TYPE_IMAGE,
        self::TYPE_CODE,
        self::TYPE_FILE,
        self::TYPE_LINK,
        self::TYPE_QUIZ,
        self::TYPE_CALLOUT,
        self::TYPE_SEPARATOR,
    ];

    protected $fillable = [
        'lesson_id',
        'type',
        'content',
        'sort_order',
    ];

    protected $casts = [
        'content' => 'array',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isType(string $type): bool
    {
        return $this->type === $type;
    }
}
