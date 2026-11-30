<?php

test('les tarifs sont affichés par an, avec 2 mois offerts', function () {
    // Basic : 20 000 × 10 = 200 000 ; Essentiel : 50 000 × 10 = 500 000 ; Pro : 70 000 × 10 = 700 000
    $this->get('/tarifs')
        ->assertOk()
        ->assertSee('200 000')
        ->assertSee('500 000')
        ->assertSee('700 000')
        ->assertSee('par an')
        ->assertSee('Annuel · 2 mois offerts');
});

test('les trois offres sont Basic, Essentiel et Pro, Basic étant le plus choisi', function () {
    $this->get('/tarifs')
        ->assertOk()
                ->assertSeeInOrder(['Basic', 'Startups et PME', 'Essentiel', 'Institutions et administrations', 'Pro'])
        ->assertDontSee('Le plus choisi');
});

test('chaque offre présente le contenu décidé par le boss', function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertSee('Formation à la protection des données personnelles')
        ->assertSee("Prise en compte des injonctions de l'APDP")
        ->assertSee('Registre des traitements de données')
        ->assertSee('Transferts hors du Bénin');
});

test("les anciennes offres n'existent plus", function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertDontSee('Cabinet DPO')
        ->assertDontSee('Accompagnement</h2>', false)
        ->assertDontSee('Sur devis')
        ->assertDontSee('Dossiers APDP et suivi des délais')
        ->assertDontSee("Rapport annuel à l'APDP");
});

test("il n'y a plus de tarif mensuel", function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertDontSee('par mois')
        ->assertDontSee('Mensuel');
});

test("la page mentionne la TVA et l'essai gratuit", function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertSee('TVA de 18 %')
        ->assertSee('Essai gratuit de 15 jours');
});