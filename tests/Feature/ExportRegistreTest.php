<?php

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Support\ExportRegistre;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader;

/** Une clinique avec les 4 rôles de conformité. */
function expOrganisation(string $nom = 'Clinique Export'): array
{
    $organisation = Team::factory()->create(['name' => $nom]);
    $m = [];

    foreach (['responsable', 'dpo', 'referent', 'lecteur'] as $role) {
        $m[$role] = User::factory()->create(['name' => ucfirst($role).' Test']);
        $acces = $role === 'responsable' ? TeamRole::Owner : TeamRole::Member;
        $organisation->members()->attach($m[$role], ['role' => $acces->value, 'role_conformite' => $role]);
    }

    return [$organisation, $m];
}

/** Une fiche, validée ou non. */
function expFiche(Team $organisation, string $nom, ?User $signataire = null, array $champs = []): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $organisation->id,
        'nom' => $nom,
        'etape' => ($signataire ? EtapeFiche::Validee : EtapeFiche::Brouillon)->value,
        'version' => 1,
        'finalite' => 'Gestion de la paie',
        'base_legale' => BaseLegale::cases()[0]->value,
        'donnees_sensibles' => false,
        'duree_conservation' => '5 ans',
        'valide_par' => $signataire?->id,
        'valide_le' => $signataire ? now() : null,
        ...$champs,
    ]);
}

/** Lit toutes les lignes d'un fichier Excel reçu en réponse. */
function expLireExcel(string $contenu): array
{
    $chemin = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($chemin, $contenu);

    $reader = new Reader;
    $reader->open($chemin);
    $lignes = [];

    foreach ($reader->getSheetIterator() as $feuille) {
        foreach ($feuille->getRowIterator() as $ligne) {
            $lignes[] = $ligne->toArray();
        }
        break;
    }

    $reader->close();
    unlink($chemin);

    return $lignes;
}

test('le responsable télécharge le registre en PDF', function () {
    [$organisation, $m] = expOrganisation();
    expFiche($organisation, 'Paie du personnel', $m['responsable']);

    $reponse = $this->actingAs($m['responsable'])
        ->get(route('registre.export.pdf', ['current_team' => $organisation->slug]));

    $reponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($reponse->headers->get('Content-Disposition'))->toContain("registre-{$organisation->slug}-")->toContain('.pdf');
    expect($reponse->headers->get('Cache-Control'))->toContain('no-store');
    expect(substr($reponse->getContent(), 0, 4))->toBe('%PDF');
});

test("le DPO télécharge l'Excel : en-têtes, une ligne par fiche, valeurs lisibles", function () {
    [$organisation, $m] = expOrganisation();
    expFiche($organisation, 'Vidéosurveillance', $m['responsable'], ['donnees_sensibles' => true]);
    expFiche($organisation, 'Paie du personnel');

    $reponse = $this->actingAs($m['dpo'])
        ->get(route('registre.export.excel', ['current_team' => $organisation->slug]));

    $reponse->assertOk();
    $contenu = $reponse->streamedContent();
    expect(substr($contenu, 0, 2))->toBe('PK');

    $lignes = expLireExcel($contenu);
    expect($lignes)->toHaveCount(3);
    expect($lignes[0])->toBe(array_values(ExportRegistre::COLONNES));

    $parNom = collect(array_slice($lignes, 1))->keyBy(0);
    $colonne = fn (string $champ) => array_search($champ, array_keys(ExportRegistre::COLONNES), true);

    expect($parNom['Vidéosurveillance'][$colonne('donnees_sensibles')])->toBe('Oui');
    expect($parNom['Vidéosurveillance'][$colonne('validee')])->toContain('Responsable Test');
    expect($parNom['Paie du personnel'][$colonne('validee')])->toBe('Non validée');
    expect($parNom['Paie du personnel'][$colonne('service')])->toBe('—');
});

test('une valeur qui ressemble à une formule reste du texte dans l\'Excel', function () {
    [$organisation, $m] = expOrganisation();
    expFiche($organisation, '=1+1');

    $lignes = expLireExcel($this->actingAs($m['dpo'])
        ->get(route('registre.export.excel', ['current_team' => $organisation->slug]))
        ->streamedContent());

    expect($lignes[1][0])->toBe('=1+1');
});

test("le référent et le lecteur ne peuvent pas exporter", function () {
    [$organisation, $m] = expOrganisation();

    foreach (['referent', 'lecteur'] as $role) {
        $this->actingAs($m[$role])->get(route('registre.export.pdf', ['current_team' => $organisation->slug]))->assertForbidden();
        $this->actingAs($m[$role])->get(route('registre.export.excel', ['current_team' => $organisation->slug]))->assertForbidden();
    }
});

test("l'espace personnel n'a pas d'export, et une personne extérieure non plus", function () {
    $user = User::factory()->create();
    [$organisation] = expOrganisation();

    $this->actingAs($user)
        ->get(route('registre.export.pdf', ['current_team' => $user->personalTeam()->slug]))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('registre.export.pdf', ['current_team' => $organisation->slug]))
        ->assertForbidden();
});

test("l'export ne contient que les fiches de l'organisation", function () {
    [$organisation, $m] = expOrganisation();
    [$autre] = expOrganisation('Autre clinique');
    expFiche($organisation, 'Paie du personnel');
    expFiche($autre, 'Fiche de l\'autre clinique');

    $noms = ExportRegistre::lignes($organisation)->pluck('nom')->all();

    expect($noms)->toBe(['Paie du personnel']);
});

test('le texte des fiches est échappé dans le PDF', function () {
    [$organisation, $m] = expOrganisation();
    expFiche($organisation, '<script>alert(1)</script>');
    $lignes = ExportRegistre::lignes($organisation);

    $html = view('exports.registre', [
        'entete' => ExportRegistre::entete($organisation, $lignes),
        'colonnes' => ExportRegistre::COLONNES,
        'lignes' => $lignes,
    ])->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;')
        ->and($html)->toContain("Il ne remplace pas un récépissé ni une autorisation de l'APDP");
});

test("les boutons d'export n'apparaissent que pour le responsable et le DPO", function () {
    [$organisation, $m] = expOrganisation();
    $url = route('registre.index', ['current_team' => $organisation->slug]);

    $this->actingAs($m['dpo'])->get($url)
        ->assertInertia(fn (Assert $page) => $page->where('peutExporter', true));

    $this->actingAs($m['lecteur'])->get($url)
        ->assertInertia(fn (Assert $page) => $page->where('peutExporter', false));
});