<?php

test("l'accueil s'affiche avec l'avertissement APDP et les appels à l'action", function () {
    // Le bandeau bleu du haut (cahier §4.5), remis par le boss le 28/12, plus la mention du pied de page
    $this->get('/')
        ->assertOk()
        ->assertSee('<div class="notice">', false)
        // Texte écrit tel quel dans la vue (sans {{ }}) : l'apostrophe n'est pas échappée, d'où « false »
        ->assertSee("dpo.bj est un service privé, sans lien avec l'Autorité de protection des données personnelles (APDP).", false)
        ->assertSee("sans lien avec l'Autorité de protection des données personnelles")
        ->assertSee("Service privé, sans lien avec l'APDP", false)
        ->assertSee('Faire le diagnostic gratuit')
        ->assertSee('Demander une démo');
});

test("l'accueil présente dpo.bj : qui est concerné et les trois réponses", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Qui est concerné ?')
        ->assertSee('Organismes publics')
        ->assertSeeInOrder(["L'outil Sitael", "L'accompagnement", 'La formation'])
        ->assertSee('href="'.route('site.outil').'"', false)
        ->assertSee('href="'.route('site.services').'"', false)
        ->assertSee('href="'.route('site.academie').'"', false);
});

test("l'accueil explique la vidéosurveillance avec le décret de 2017", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Vous avez des caméras de surveillance ?')
        ->assertSee('décret n° 2017-077');
});

test("l'accueil rappelle les tarifs en annuel uniquement", function () {
        
       // Basic, l'offre la moins chère : 5 000 × 10 = 50 000 FCFA HT par an
    $this->get('/')
        ->assertOk()
        ->assertSee('Annuel · 2 mois offerts')
        ->assertSee('50 000 FCFA HT par an')
        ->assertDontSee('par mois');
});

test("le détail de Sitael n'est plus sur l'accueil", function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Sitael en action')
        ->assertDontSee('en huit étapes')
        ->assertDontSee('cabinets');
});

test("le haut de l'accueil fait défiler 5 photos, la première chargée en priorité", function () {
    $page = $this->get('/')->assertOk()->getContent();

    expect(substr_count($page, 'images/accueil/diapo-'))->toBeGreaterThanOrEqual(5)
        ->and($page)->toContain('class="diapo"')
        ->and($page)->toContain('fetchpriority="high"')
        ->and(substr_count($page, 'loading="lazy"'))->toBeGreaterThanOrEqual(4);
});

test("toutes les photos de l'accueil existent dans public/images/accueil", function () {
    $page = $this->get('/')->assertOk()->getContent();

    preg_match_all('#images/accueil/([a-z0-9-]+\.webp)#', $page, $trouvees);

    expect(array_unique($trouvees[1]))->not->toBeEmpty();

    foreach (array_unique($trouvees[1]) as $fichier) {
        expect(file_exists(public_path('images/accueil/'.$fichier)))->toBeTrue("Photo manquante : {$fichier}");
    }
});

test("les trois réponses et la vidéosurveillance ont chacune leur photo", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('images/accueil/sitael.webp', false)
        ->assertSee('images/accueil/accompagnement.webp', false)
        ->assertSee('images/accueil/formation.webp', false)
        ->assertSee('images/accueil/camera.webp', false);
});

test("le pied de page donne l'adresse du bureau et le contact", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(e(config('editeur.bureau')), false)
        ->assertSee('Lot 47 Akonaboè')
        ->assertSee('Téléphone et WhatsApp')
        ->assertSee('Nous contacter');
});

test('les carreaux du haut des pages tournent, sans bouger la page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee("calque.className = 'carreaux'", false)
        ->assertSee('prefers-reduced-motion', false)
        ->assertSee("classList.add('anime')", false)
        ->assertSee("photo.loading = 'eager'", false)
        ->assertSee('photo.decode()', false)
        ->assertSee('3500', false);

    expect(file_get_contents(public_path('css/site.css')))
        ->toContain('@keyframes carreau-tourne')
        ->toContain('.anime .diapo img { animation')
        ->not->toContain('grille-defile');
});

test('les blocs apparaissent au défilement et les photos bougent doucement, sauf si le visiteur refuse les animations', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('IntersectionObserver', false)
        ->assertSee("classList.add('revele')", false);

    $css = file_get_contents(public_path('css/site.css'));

    expect($css)
        ->toContain('.revele.vu')
        ->toContain('@keyframes photo-retourne')
        ->toContain('.anime .grid > .photo-ombre')
        ->not->toContain('.anime .carte-image img { animation')
        ->toContain('.anime .deco-or')
        ->toContain('.revele { opacity: 1; transform: none; transition: none; }');
});
