<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\OnlineTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use ZipArchive;

class OnlineTestExcelImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        config(['app.url' => 'http://localhost']);
    }

    public function test_questions_page_offers_excel_import_without_changing_the_test_form(): void
    {
        [$admin, $test] = $this->testPret();

        $this->actingAs($admin)
            ->get(route('crm.online-tests.questions.index', $test))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee('Le nom et la durée restent ceux du test.');

        $this->actingAs($admin)
            ->get(route('crm.online-tests.create'))
            ->assertOk()
            ->assertSee('name="nom"', false)
            ->assertSee('name="duree_minutes"', false)
            ->assertDontSee('Import Excel');
    }

    public function test_template_imports_questions_and_keeps_the_test_name_and_duration(): void
    {
        [$admin, $test] = $this->testPret('Anglais', 45);

        $this->actingAs($admin)
            ->post(route('crm.online-tests.questions.import', $test), [
                'fichier' => $this->fichier(base_path('tests/fixtures/online-tests/test_logique_escm.xlsx')),
            ])
            ->assertRedirect(route('crm.online-tests.questions.index', $test))
            ->assertSessionHas('success', '45 questions importées.');

        $test->refresh();
        $this->assertSame('Anglais', $test->nom);
        $this->assertSame(45, $test->duree_minutes);
        $this->assertSame(45, $test->questions()->count());

        $premiere = $test->questions()->orderBy('position')->firstOrFail();
        $this->assertSame('qcm', $premiere->type);
        $this->assertSame(['40', '50', '60', '80'], $premiere->options);
        $this->assertNull($premiere->bonne_reponse);
        $this->assertSame('1.00', $premiere->points);

        $pourcentage = $test->questions()->where('enonce', 'like', '%fréquence du contrat CDII%')->firstOrFail();
        $this->assertContains('0.28', $pourcentage->options);

        $cinqOptions = $test->questions()->where('enonce', 'like', 'Soit la suite de nombres%')->firstOrFail();
        $this->assertCount(5, $cinqOptions->options);
        $this->assertSame('entre 8 et 12', $cinqOptions->options[4]);
    }

    public function test_inline_string_workbook_imports_the_anglais_questions(): void
    {
        [$admin, $test] = $this->testPret('Anglais', 45);

        $this->actingAs($admin)
            ->post(route('crm.online-tests.questions.import', $test), [
                'fichier' => $this->fichier(base_path('tests/fixtures/online-tests/test_anglais_escm.xlsx')),
            ])
            ->assertRedirect(route('crm.online-tests.questions.index', $test))
            ->assertSessionHas('success', '50 questions importées.');

        $test->refresh();
        $this->assertSame(50, $test->questions()->count());

        $premiere = $test->questions()->orderBy('position')->firstOrFail();
        $this->assertSame('We enjoy ………… to the cinema.', $premiere->enonce);
        $this->assertSame(['To go', 'Going', 'To going', 'Went'], $premiere->options);
    }

    public function test_a_row_without_two_options_imports_nothing(): void
    {
        [$admin, $test] = $this->testPret();
        $path = $this->classeur([
            ['Question', 'Option A', 'Option B'],
            ['Première question', 'Oui', 'Non'],
            ['Question incomplète', 'Seule', ''],
        ]);

        $this->actingAs($admin)
            ->from(route('crm.online-tests.questions.index', $test))
            ->post(route('crm.online-tests.questions.import', $test), [
                'fichier' => $this->fichier($path),
            ])
            ->assertRedirect(route('crm.online-tests.questions.index', $test))
            ->assertSessionHasErrors('fichier');

        $this->assertSame(0, $test->questions()->count());
    }

    /**
     * @return array{0: User, 1: OnlineTest}
     */
    private function testPret(string $nom = 'Logique', int $duree = 30): array
    {
        $departement = Departement::query()->where('slug', 'pedagogique')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'departement_id' => $departement->id,
            'password' => 'password',
        ]);
        $test = OnlineTest::create([
            'departement_id' => $departement->id,
            'nom' => $nom,
            'duree_minutes' => $duree,
            'actif' => true,
        ]);

        return [$admin, $test];
    }

    private function fichier(string $path): UploadedFile
    {
        return new UploadedFile(
            $path,
            basename($path),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function classeur(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'questions').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="questions" sheetId="1" r:id="rId1"/></sheets>
</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>');

        $strings = [];
        $sheetRows = '';
        foreach ($rows as $rowIndex => $row) {
            $cells = '';
            foreach (array_values($row) as $column => $value) {
                $letter = chr(65 + $column);
                $index = array_search($value, $strings, true);
                if ($index === false) {
                    $index = count($strings);
                    $strings[] = $value;
                }
                $cells .= '<c r="'.$letter.($rowIndex + 1).'" t="s"><v>'.$index.'</v></c>';
            }
            $sheetRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }

        $shared = '';
        foreach ($strings as $value) {
            $shared .= '<si><t>'.htmlspecialchars($value, ENT_XML1).'</t></si>';
        }
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">'.$shared.'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }
}
