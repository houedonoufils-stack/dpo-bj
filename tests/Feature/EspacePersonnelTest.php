<?php

use App\Models\User;

test("un compte sans espace en reçoit un au lieu de provoquer une erreur", function () {
    $user = User::factory()->create();

    // Un visiteur déjà connecté qui ouvre une page réservée aux invités est renvoyé vers son tableau de bord
    $this->actingAs($user)
        ->get('/login')
        ->assertRedirect();

    expect($user->fresh()->currentTeam)->not->toBeNull();
});

test('la déconnexion de Sitael ramène sur le site public par un vrai rechargement', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout', [], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('home'));

    $this->assertGuest();
});