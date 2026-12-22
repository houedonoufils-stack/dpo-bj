<?php

test("le favicon est le logo de dpo.bj, sur le site, dans Sitael et dans le back-office", function () {
    foreach (['favicon.ico', 'favicon.png', 'apple-touch-icon.png'] as $fichier) {
        expect(file_exists(public_path($fichier)))->toBeTrue();
    }

    $this->get('/')
        ->assertOk()
        ->assertSee('href="/favicon.ico"', false)
        ->assertSee('href="/favicon.png"', false)
        ->assertDontSee('favicon.svg', false);

    $this->get('/login')
        ->assertOk()
        ->assertSee('/favicon.png', false)
        ->assertDontSee('favicon.svg', false);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('favicon.png', false);
});
