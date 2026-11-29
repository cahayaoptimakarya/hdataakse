<?php

namespace Tests\Feature;

use App\Imports\JurnalUmumImport;
use App\Models\AkunBiaya;
use App\Models\Division;
use App\Models\JurnalUmum;
use App\Models\SubAkunBiaya;
use App\Models\SubDivision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Periode file wajib dipilih saat import, dan sel tanggal Excel dibaca menurut setelan
 * komputer pembuat file (Indonesia hari/bulan, Amerika bulan/hari).
 */
class JurnalImportPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $division = Division::create(['name' => 'Divisi A']);
        SubDivision::create(['division_id' => $division->id, 'name' => 'Toko A']);
        $akun = AkunBiaya::create(['name' => 'Operasional']);
        SubAkunBiaya::create(['akun_biaya_id' => $akun->id, 'name' => 'Listrik']);
    }

    /**
     * Baris berupa [tanggal, kredit]. Tanggal DateTime menjadi sel tanggal Excel
     * (berformat mm-dd-yy seperti file dari Excel Amerika); string menjadi teks.
     */
    private function upload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['tanggal', 'keterangan', 'toko', 'kategori', 'debet', 'kredit'], null, 'A1');
        foreach ($rows as $i => [$tanggal, $kredit]) {
            $r = $i + 2;
            if ($tanggal instanceof \DateTimeInterface) {
                $sheet->setCellValue('A'.$r, ExcelDate::PHPToExcel($tanggal));
                $sheet->getStyle('A'.$r)->getNumberFormat()->setFormatCode('mm-dd-yy');
            } else {
                $sheet->setCellValueExplicit('A'.$r, $tanggal, DataType::TYPE_STRING);
            }
            $sheet->fromArray(['Baris '.$r, 'Toko A', 'Listrik', 0, $kredit], null, 'B'.$r);
        }
        $path = tempnam(sys_get_temp_dir(), 'jurnal').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'kas.xlsx', null, null, true);
    }

    private function kirim(UploadedFile $file, array $params)
    {
        return $this->actingAs($this->user)->postJson(route('admin.keuangan.jurnal-umum.store'), ['file' => $file] + $params);
    }

    /** Seperti file kas November: 01/11 dan 05/11 diketik di Excel Amerika jadi 11 Jan dan 11 Mei. */
    private function fileNovemberAmerika(): UploadedFile
    {
        return $this->upload([
            [new \DateTime('2026-01-11'), 100_000],
            [new \DateTime('2026-05-11'), 200_000],
            [new \DateTime('2026-11-11'), 300_000],
            ['20/11/2026', 400_000],
        ]);
    }

    public function test_periode_wajib_dipilih(): void
    {
        $this->kirim($this->fileNovemberAmerika(), [])->assertStatus(422)->assertJsonValidationErrors('periode_awal');
        $this->kirim($this->fileNovemberAmerika(), ['periode_awal' => '2026-11', 'periode_akhir' => '2026-10'])
            ->assertStatus(422)->assertJsonValidationErrors('periode_akhir');
    }

    public function test_tanggal_di_luar_periode_ditolak_dan_disarankan_setelan_amerika(): void
    {
        $res = $this->kirim($this->fileNovemberAmerika(), ['periode_awal' => '2026-11', 'preview' => 1])->assertOk();

        $res->assertJson(['all_failed' => true, 'out_of_period' => 2, 'saran_format_tanggal' => 'mdy']);
        $this->assertContains('Baris 2: tanggal 11/01/2026 di luar periode November 2026', $res->json('errors'));
        $this->assertSame(0, JurnalUmum::count());
    }

    public function test_setelan_amerika_membalik_sel_tanggal_dan_semua_masuk_periode(): void
    {
        $this->kirim($this->fileNovemberAmerika(), ['periode_awal' => '2026-11', 'preview' => 1, 'format_tanggal' => 'mdy'])
            ->assertOk()
            ->assertJson(['preview' => true, 'created' => 4, 'per_bulan' => [['bulan' => '2026-11', 'jumlah' => 4, 'kredit' => 1_000_000]]]);

        $this->kirim($this->fileNovemberAmerika(), ['periode_awal' => '2026-11', 'format_tanggal' => 'mdy'])->assertOk()->assertJson(['created' => 4]);
        $this->assertSame(
            ['2026-11-01', '2026-11-05', '2026-11-11', '2026-11-20'],
            JurnalUmum::orderBy('tanggal')->get()->map(fn ($j) => substr((string) $j->tanggal, 0, 10))->all()
        );
    }

    public function test_salah_ketik_tahun_ditolak_tanpa_saran(): void
    {
        $res = $this->kirim($this->upload([['03/11/2026', 100_000], ['04/11/2062', 50_000]]), ['periode_awal' => '2026-11'])->assertOk();

        $res->assertJson(['all_failed' => true, 'out_of_period' => 1, 'saran_format_tanggal' => null]);
        $this->assertContains('Baris 3: tanggal 04/11/2062 di luar periode November 2026', $res->json('errors'));
        $this->assertSame(0, JurnalUmum::count());
    }

    public function test_periode_beberapa_bulan(): void
    {
        $this->kirim($this->upload([['30/10/2026', 100_000], ['02/11/2026', 50_000]]), ['periode_awal' => '2026-10', 'periode_akhir' => '2026-11', 'preview' => 1])
            ->assertOk()
            ->assertJson(['created' => 2, 'periode' => 'Oktober 2026 – November 2026', 'per_bulan' => [
                ['bulan' => '2026-10', 'jumlah' => 1], ['bulan' => '2026-11', 'jumlah' => 1],
            ]]);
    }

    public function test_parse_date_setelan_amerika(): void
    {
        // Teks selalu hari/bulan.
        $this->assertSame('2026-11-01', JurnalUmumImport::parseDate('01/11/2026', 'mdy'));
        // Sel tanggal 11 Jan dari Excel Amerika = 1 November.
        $this->assertSame('2026-11-01', JurnalUmumImport::parseDate(ExcelDate::PHPToExcel(new \DateTime('2026-01-11')), 'mdy'));
        $this->assertSame('2026-01-11', JurnalUmumImport::parseDate(ExcelDate::PHPToExcel(new \DateTime('2026-01-11')), 'dmy'));
        // Hari di atas 12 tidak mungkin tertukar.
        $this->assertSame('2026-11-20', JurnalUmumImport::parseDate(ExcelDate::PHPToExcel(new \DateTime('2026-11-20')), 'mdy'));
    }

    public function test_template_kolom_tanggal_berupa_teks(): void
    {
        $res = $this->actingAs($this->user)->get(route('admin.keuangan.jurnal-umum.template'))->assertOk();
        $sheet = IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet();

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4}$#', $sheet->getCell('A2')->getValue());
        $this->assertSame('@', $sheet->getStyle('A50')->getNumberFormat()->getFormatCode());
    }
}
