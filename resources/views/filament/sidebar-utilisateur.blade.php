@php
    $utilisateur = \Illuminate\Support\Facades\Auth::user();

    // Initiales : première lettre des deux premiers mots du nom (ex. « Awa Formatrice » → « AF »)
    $initiales = $utilisateur
        ? collect(preg_split('/\s+/', trim($utilisateur->name)))
            ->filter()
            ->take(2)
            ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('')
        : '';

    $roles = ['admin' => 'administrateur', 'formateur' => 'formateur'];
    $role = $utilisateur ? ($roles[$utilisateur->role_plateforme] ?? '') : '';
@endphp

@if ($utilisateur)
    <div class="dpo-sidebar-user">
        <span class="dpo-sidebar-avatar" aria-hidden="true">{{ $initiales }}</span>
        <div class="dpo-sidebar-infos" x-show="$store.sidebar.isOpen">
            <p class="dpo-sidebar-nom">{{ $utilisateur->name }}</p>
            <p class="dpo-sidebar-role">{{ $role }}</p>
        </div>
    </div>
@endif