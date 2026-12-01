<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Supervisor', 'Director', 'Finance', 'Logistics');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Supervisor');
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Supervisor');
    }

    public function submit(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Supervisor');
    }

    public function convert(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Supervisor');
    }

    public function closeLost(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Supervisor');
    }

    public function verifyAlat(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Logistics') && $user->id !== $quotation->created_by;
    }

    public function verifyBiaya(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Finance') && $user->id !== $quotation->created_by;
    }

    public function verifyPembayaran(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Finance') && $user->id !== $quotation->created_by;
    }

    public function approve(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Director') && $user->id !== $quotation->created_by;
    }

    public function reject(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('Director') && $user->id !== $quotation->created_by;
    }

    public function downloadFile(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation);
    }

    public function downloadPdf(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation);
    }
}
