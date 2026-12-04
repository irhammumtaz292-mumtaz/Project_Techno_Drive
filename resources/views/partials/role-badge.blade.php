@php
    $roleNorm = strtolower(trim((string) ($role ?? '')));
    $roleClass = match ($roleNorm) {
        'director', 'direktur' => 'td-role-director',
        'supervisor' => 'td-role-supervisor',
        default => 'td-role-staff',
    };
@endphp
<span class="td-badge {{ $roleClass }}">{{ strtoupper((string) ($role ?? '-')) }}</span>
