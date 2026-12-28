<?php

namespace App\Domain\QuestionBank;

enum ReviewStatus: string
{
    case AwaitingContent = 'awaiting_content';
    case ContentApproved = 'content_approved';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingContent => 'Menunggu telaah',
            self::ContentApproved => 'Lolos isi',
            self::NeedsRevision => 'Perlu revisi',
        };
    }
}
