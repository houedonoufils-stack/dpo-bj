<?php

test('en production, une adresse en http est renvoyée vers https', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('http://dpo.bj/tarifs?offre=basic')
        ->assertStatus(301)
        ->assertRedirect('https://dpo.bj/tarifs?offre=basic');
});

test('en local, le site reste accessible en http', function () {
    $this->get('/tarifs')->assertOk();
});