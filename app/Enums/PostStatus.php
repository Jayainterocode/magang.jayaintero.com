<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case NeedsRevision = 'needs_revision';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InReview => 'Menunggu review',
            self::NeedsRevision => 'Perlu revisi',
            self::Published => 'Terbit',
        };
    }
}
