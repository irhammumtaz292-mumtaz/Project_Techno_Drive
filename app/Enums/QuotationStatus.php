<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case DRAFT = 'draft';
    case MENUNGGU_APPROVAL = 'menunggu_approval';
    case DEAL = 'deal';
    case CLOSED_LOST = 'closed_lost';
    case CONVERTED = 'converted';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft Siap Submit',
            self::MENUNGGU_APPROVAL => 'Menunggu Approval Director',
            self::DEAL => 'Deal (Siap Konversi)',
            self::CLOSED_LOST => 'Closed Lost',
            self::CONVERTED => 'Converted (Jadi Proyek)',
            self::EXPIRED => 'Expired',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'td-badge td-badge-draft',
            self::MENUNGGU_APPROVAL => 'td-badge td-badge-approval',
            self::DEAL => 'td-badge td-badge-deal',
            self::CLOSED_LOST => 'td-badge td-badge-closed-lost',
            self::CONVERTED => 'td-badge td-badge-converted',
            self::EXPIRED => 'td-badge td-badge-expired',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::MENUNGGU_APPROVAL, self::CLOSED_LOST, self::EXPIRED],
            self::MENUNGGU_APPROVAL => [self::DEAL, self::DRAFT, self::EXPIRED],
            self::DEAL => [self::DRAFT, self::CONVERTED, self::CLOSED_LOST],
            self::CLOSED_LOST, self::CONVERTED, self::EXPIRED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
