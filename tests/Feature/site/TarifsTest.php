<?php

test('les tarifs sont affichés par an, avec 2 mois offerts', function () {
    // prix_mensuel × 10 : 50 000, 100 000, 200 000 et 400 000 FCFA HT par an
    $this->get('/tarifs')
        ->assertOk()
        ->assertSee('50 000')
        ->assertSee('100 000')
        ->assertSee('200 000')
        ->assertSee('400 000')
        ->assertSee('par an')
        ->assertSee('Annuel · 2 mois offerts');
});

test('les quatre offres sont Basic, Essentiel, Avancé et Pro, dans cet ordre', function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertSeeInOrder(['Basic', 'Essentiel', 'Avancé', 'Pro'])
        ->assertDontSee('Le plus choisi');
});

test('chaque offre présente le contenu décidé par le boss', function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertSeeInOrder(['1 formulaire APDP', '1 utilisateur', '3 formulaires APDP', '5 formulaires APDP', 'Tous types de formulaires APDP', '10 utilisateurs'])
        ->assertSee('Cartographie de vos traitements de données')
        ->assertSee('DPO externe')
        ->assertSee("Rapport annuel à l'APDP")
        ->assertSee('Gestion des incidents de violation de données')
        ->assertSee("Audit et analyse d'impact");
});

test("les anciennes offres n'existent plus", function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertDontSee('Cabinet DPO')
        ->assertDontSee('Sur devis')
        ->assertDontSee('Transferts hors du Bénin')
        ->assertDontSee('500 000')
        ->assertDontSee('700 000');
});

test("il n'y a plus de tarif mensuel", function () {
    $this->get('/tarifs')
        ->assertOk()
        ->assertDontSee('par mois')
        ->assertDontSee('Mensuel');
});

test("la page mentionne la TVA et la vérification, sans essai gratuit", function () {
    // L'essai gratuit est supprimé (décision du boss, 22/12)
    $this->get('/tarifs')
        ->assertOk()
        ->assertSee('TVA de 18 %')
        ->assertSee('vérifiée par notre équipe')
        ->assertDontSee('Essai gratuit');
});

test("l'accueil annonce le prix de départ de 50 000 FCFA", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('50 000');
});