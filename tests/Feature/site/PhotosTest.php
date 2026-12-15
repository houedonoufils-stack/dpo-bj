<?php

// Le boss veut des photos sur le site (15/12) : chaque page vérifie que ses photos existent bien.

test('les pages avec une photo en haut l\'affichent, et le fichier existe', function (string $adresse, string $photo) {
    $page = $this->get($adresse)->assertOk()->getContent();

    expect($page)->toContain('images/accueil/'.$photo);

    preg_match_all('#images/accueil/([a-z0-9-]+\.webp)#', $page, $trouvees);
    foreach (array_unique($trouvees[1]) as $fichier) {
        expect(file_exists(public_path('images/accueil/'.$fichier)))->toBeTrue("Photo manquante : {$fichier}");
    }
})->with([
    'Services' => ['/services', 'accompagnement.webp'],
    'Académie' => ['/academie', 'diapo-4.webp'],
    'Quiz' => ['/quiz', 'formation.webp'],
    'Secteurs' => ['/solutions/secteurs', 'diapo-1.webp'],
    'Contact' => ['/contact', 'diapo-3-700.webp'],
]);

test('chaque photo a un texte de remplacement (sauf celles du diaporama, décrit en entier)', function () {
    foreach (['/services', '/academie', '/quiz', '/solutions/secteurs', '/contact'] as $adresse) {
        $page = $this->get($adresse)->assertOk()->getContent();

        preg_match_all('#<img[^>]+images/accueil/[^>]+>#', $page, $images);
        foreach ($images[0] as $image) {
            expect($image)->toMatch('/alt="[^"]+"/');
        }
    }
});
