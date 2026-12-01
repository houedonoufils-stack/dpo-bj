<?php

test("les mentions légales affichent « à compléter » tant que l'éditeur n'est pas renseigné", function () {
    config(['editeur.rccm' => null]);

    $this->get('/mentions-legales')
        ->assertOk()
        ->assertSee('Éditeur du site')
        ->assertSee('Hébergement')
        ->assertSee('à compléter');
});

test("les mentions légales affichent le RCCM une fois renseigné", function () {
    config(['editeur.rccm' => 'RB/COT/26 B 12345']);

    $this->get('/mentions-legales')
        ->assertOk()
        ->assertSee('RB/COT/26 B 12345');
});

test('la politique de confidentialité décrit les traitements et les droits', function () {
    $this->get('/confidentialite')
        ->assertOk()
        ->assertSee('Formulaire de contact')
        ->assertSee('Diagnostic gratuit')
        ->assertSee('Compte Sitael')
        ->assertSee('Formations')
        ->assertSee('dpo@dpo.bj')
        ->assertSee('art. 448');
});

test('la durée de conservation affichée correspond à celle du code', function () {
    $this->get('/confidentialite')
        ->assertOk()
        ->assertSee(App\Models\DemandeContact::CONSERVATION_ANNEES.' ans après la réception');
});

test("le pied de page présente l'éditeur, et les mentions légales son RCCM", function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Un service de HOUEDONOU &amp; FILS', false)
        ->assertSee('Tous droits réservés')
        ->assertSee('Conçu selon le Livre V du Code du numérique du Bénin');

    $this->get('/mentions-legales')
        ->assertOk()
        ->assertSee('RB/PNO/24 B 5316');
});

test('le pied de page suit l’organisation Produit, Ressources, Légal, Contact', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['<footer', 'Produit</b>', 'Ressources</b>', 'Légal</b>', 'Contact</b>'], false)
        ->assertSee('Politique de confidentialité')
        ->assertSee('confidentialite#cookies', false)
        ->assertSee('Nous contacter');
});

test('les mentions légales sont numérotées et nomment Hostinger', function () {
    $this->get('/mentions-legales')
        ->assertOk()
        ->assertSeeInOrder([
            '1. Éditeur du site',
            '2. Le service dpo.bj et Sitael',
            '3. Hébergement',
            '4. Propriété intellectuelle',
            '5. Responsabilité',
            '6. Conformité et protection des données',
            '7. Droit applicable et juridiction',
            '8. Contact',
        ])
        ->assertSee('Hostinger')
        ->assertSee('hébergés hors du Bénin')
        ->assertDontSee('hébergés au Bénin');
});

test('la politique de confidentialité est numérotée et décrit le transfert hors du Bénin', function () {
    $this->get('/confidentialite')
        ->assertOk()
        ->assertSeeInOrder([
            '1. Responsable du traitement',
            '2. Données collectées et durées de conservation',
            '3. Finalités',
            '4. Destinataires',
            '5. Transferts hors du Bénin',
            '6. Vos droits',
            '7. Sécurité',
            '8. Cookies',
            '9. Mineurs et modifications',
            '10. Contact et réclamations',
        ])
        ->assertSee('id="transferts"', false)
        ->assertSee('id="cookies"', false)
        ->assertDontSee('hébergés au Bénin');
});

test("l'accueil ne dit plus que l'hébergement est au Bénin", function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('est prévu au Bénin')
        ->assertSee('hébergés chez Hostinger, hors du Bénin');
});