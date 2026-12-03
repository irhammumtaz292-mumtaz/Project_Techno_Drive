<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case SCOPE = 'scope';
    case DRAFT = 'draft';
    case MENUNGGU_APPROVAL = 'menunggu_approval';
    case DEAL = 'deal';
    case CLOSED_LOST = 'closed_lost';
    case CONVERTED = 'converted';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::SCOPE => 'Analisis Scope',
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
            self::SCOPE => 'bg-warning text-dark',
            self::DRAFT => 'bg-info text-dark',
            self::MENUNGGU_APPROVAL => 'bg-primary text-white',
            self::DEAL => 'bg-success text-white',
            self::CLOSED_LOST => 'bg-danger text-white',
            self::CONVERTED => 'bg-dark text-white',
            self::EXPIRED => 'bg-secondary text-white',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::SCOPE => [self::DRAFT, self::MENUNGGU_APPROVAL, self::CLOSED_LOST, self::EXPIRED],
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
