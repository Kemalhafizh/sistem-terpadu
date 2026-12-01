<?php

use App\Models\AcademicYear;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMaintenanceTicket;
use App\Models\CharacterDimension;
use App\Models\Classroom;
use App\Models\P5Project;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Room;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\EnrollmentService;
use App\Services\Academic\P5ProjectService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
});

test('p5_report navigation key has id en ar parity and renders in sidebar for students only', function () {
    foreach (['id', 'en', 'ar'] as $locale) {
        $nav = require lang_path("{$locale}/navigation.php");
        expect($nav)->toHaveKey('p5_report')
            ->and(trim((string) $nav['p5_report']))->not->toBeEmpty();
    }

    $studentUser = User::factory()->create(['role' => 'siswa', 'must_change_password' => false])->fresh();
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'status' => 'active']);

    $studentHtml = $this->actingAs($studentUser->fresh())->get('/dashboard')->assertOk()->getContent();
    $studentSidebar = Str::between($studentHtml, 'id="sidebar-nav"', '</nav>');
    expect(substr_count($studentSidebar, 'href="'.route('p5.reports.show', $student).'"'))->toBe(1)
        ->and(substr_count($studentSidebar, 'href="'.route('p5.projects.index').'"'))->toBe(0);

    $tu = User::factory()->create(['role' => 'staf_tu', 'must_change_password' => false])->fresh();
    $tuHtml = $this->actingAs($tu)->get('/dashboard')->assertOk()->getContent();
    $tuSidebar = Str::between($tuHtml, 'id="sidebar-nav"', '</nav>');
    expect($tuSidebar)->not->toContain('/p5/reports/')
        ->and(substr_count($tuSidebar, 'href="'.route('p5.projects.index').'"'))->toBe(0);

    $guru = User::factory()->create(['role' => 'guru', 'must_change_password' => false])->fresh();
    $guruHtml = $this->actingAs($guru)->get('/dashboard')->assertOk()->getContent();
    $guruSidebar = Str::between($guruHtml, 'id="sidebar-nav"', '</nav>');
    expect($guruSidebar)->not->toContain('/p5/reports/')
        ->and(substr_count($guruSidebar, 'href="'.route('p5.projects.index').'"'))->toBe(1);
});

test('parent portal dashboard, parent report card, and teacher report cards index link to Rapor Projek P5', function () {
    $academicYear = AcademicYear::factory()->create([
        'year' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $homeroom = User::factory()->create(['role' => 'wali_kelas', 'must_change_password' => false])->fresh();
    $parent = User::factory()->create(['role' => 'orang_tua', 'must_change_password' => false])->fresh();
    $classroom = Classroom::factory()->create([
        'name' => 'X-1',
        'grade_level' => 'X',
        'academic_year' => $academicYear->year,
        'teacher_id' => $homeroom->id,
    ]);
    $studentUser = User::factory()->create(['role' => 'siswa', 'name' => 'Siti Aisyah', 'must_change_password' => false]);
    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'parent_id' => $parent->id,
        'classroom_id' => $classroom->id,
        'status' => 'active',
    ]);

    $p5Url = route('p5.reports.show', $student);

    $this->actingAs($parent)
        ->get(route('parent-portal.dashboard'))
        ->assertOk()
        ->assertSee($p5Url, false)
        ->assertSee('Rapor Projek P5');

    $this->actingAs($parent)
        ->get(route('parent-portal.report-card', $student))
        ->assertOk()
        ->assertSee($p5Url, false)
        ->assertSee('Rapor Projek P5');

    $this->actingAs($homeroom)
        ->get(route('report-cards.index', ['classroom_id' => $classroom->id]))
        ->assertOk()
        ->assertSee($p5Url, false)
        ->assertSee('Rapor P5');
});

test('p5 index renders multi-dimension Alpine builder and translates cleanly into en and ar', function () {
    SchoolYear::create(['name' => '2026/2027', 'status' => SchoolYear::STATUS_ACTIVE]);
    app(P5ProjectService::class)->ensureOfficialDimensions();

    $waka = User::factory()->create([
        'role' => 'waka_kurikulum',
        'preferred_locale' => 'id',
        'must_change_password' => false,
    ])->fresh();

    $htmlId = $this->actingAs($waka)->get(route('p5.projects.index'))->assertOk()->getContent();
    expect($htmlId)
        ->toContain('addDimension()')
        ->toContain('Tambah Dimensi')
        ->toContain('Projek Penguatan Profil Pelajar Pancasila (P5)');

    $waka->update(['preferred_locale' => 'en']);
    $this->actingAs($waka->fresh())
        ->withSession(['locale' => 'en'])
        ->get(route('p5.projects.index'))
        ->assertOk()
        ->assertSee('Pancasila Student Profile Strengthening Project (P5)')
        ->assertSee('Add Dimension')
        ->assertSee('Create New P5 Project');

    $waka->update(['preferred_locale' => 'ar']);
    $this->actingAs($waka->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('p5.projects.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('مشروع تعزيز ملف طالب بانتشاسيلا (P5)')
        ->assertSee('إضافة بُعد');
});

test('p5 show renders PUT project configuration form for managers and hides it from plain facilitators, while p5 report displays legend and honest unassessed badge', function () {
    $schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-19',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $koordinatorP5 = User::factory()->create(['role' => 'guru', 'account_type' => 'guru', 'must_change_password' => false]);
    $p5Pos = Position::where('code', 'koordinator_p5')->firstOrFail();
    PositionAssignment::create([
        'position_id' => $p5Pos->id,
        'user_id' => $koordinatorP5->id,
        'starts_on' => now()->subDay()->toDateString(),
    ]);
    $koordinatorP5 = $koordinatorP5->fresh();

    $facilitator = User::factory()->create(['role' => 'guru', 'account_type' => 'guru', 'must_change_password' => false])->fresh();
    $classroom = Classroom::factory()->create([
        'name' => 'X-2',
        'grade_level' => 'X',
        'academic_year' => '2026/2027',
        'school_year_id' => $schoolYear->id,
    ]);
    $studentUser = User::factory()->create([
        'role' => 'siswa',
        'name' => 'Bagas Pratama',
        'preferred_locale' => 'id',
        'must_change_password' => false,
    ])->fresh();
    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'classroom_id' => $classroom->id,
        'status' => 'active',
    ]);
    app(EnrollmentService::class)->enroll($student, $classroom, $schoolYear, '2026-07-13');
    app(P5ProjectService::class)->ensureOfficialDimensions();
    $dimension = CharacterDimension::where('category', 'p5')->firstOrFail();

    $this->actingAs($koordinatorP5)
        ->post(route('p5.projects.store'), [
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'X',
            'theme' => 'gaya_hidup_berkelanjutan',
            'title' => 'Sekolah Minim Sampah Plastik',
            'dimensions' => [
                [
                    'character_dimension_id' => $dimension->id,
                    'element' => 'Kolaborasi',
                    'target_achievement' => 'Bekerja sama mengurangi sampah sekali pakai.',
                ],
            ],
            'facilitators' => [
                ['user_id' => $facilitator->id, 'classroom_id' => $classroom->id],
            ],
        ])
        ->assertRedirect();

    $project = P5Project::where('title', 'Sekolah Minim Sampah Plastik')->firstOrFail();

    $managerHtml = $this->actingAs($koordinatorP5)
        ->get(route('p5.projects.show', ['project' => $project, 'classroom_id' => $classroom->id]))
        ->assertOk()
        ->getContent();
    expect($managerHtml)
        ->toContain('name="_method" value="PUT"')
        ->toContain('Kelola Status &amp; Fasilitator Projek')
        ->toContain('Simpan Konfigurasi Projek');

    $facilitatorHtml = $this->actingAs($facilitator)
        ->get(route('p5.projects.show', ['project' => $project, 'classroom_id' => $classroom->id]))
        ->assertOk()
        ->getContent();
    expect($facilitatorHtml)
        ->not->toContain('name="_method" value="PUT"')
        ->not->toContain('Kelola Status &amp; Fasilitator Projek')
        ->toContain('Simpan Penilaian Rombel');

    $this->actingAs($studentUser)
        ->get(route('p5.reports.show', $student))
        ->assertOk()
        ->assertSee('Keterangan Predikat Capaian')
        ->assertSee('Mulai Berkembang')
        ->assertSee('Sangat Berkembang')
        ->assertSee('Belum dinilai');

    $studentUser->update(['preferred_locale' => 'en']);
    $this->actingAs($studentUser->fresh())
        ->withSession(['locale' => 'en'])
        ->get(route('p5.reports.show', $student))
        ->assertOk()
        ->assertSee('Achievement Predicate Legend')
        ->assertSee('Not yet assessed');

    $studentUser->update(['preferred_locale' => 'ar']);
    $this->actingAs($studentUser->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('p5.reports.show', $student))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('دليل تقديرات الإنجاز')
        ->assertSee('لم يُقيّم بعد');
});

test('unslopped sarpras QR scan, ticket detail, and maintenance index render safely across roles and locales', function () {
    $sarpras = User::factory()->create([
        'role' => 'waka_sarpras',
        'preferred_locale' => 'id',
        'must_change_password' => false,
    ])->fresh();
    $reporter = User::factory()->create([
        'role' => 'siswa',
        'name' => 'Rizky Ramadhan',
        'preferred_locale' => 'id',
        'must_change_password' => false,
    ])->fresh();
    Student::factory()->create(['user_id' => $reporter->id, 'status' => 'active']);

    $room = Room::create(['name' => 'Lab Komputer 1', 'location' => 'Gedung A Lantai 2']);
    $category = AssetCategory::create(['name' => 'Elektronik', 'code' => 'ELK']);
    $asset = Asset::create([
        'asset_code' => 'INV-ELK-010',
        'name' => 'Proyektor Epson EB-X500',
        'category_id' => $category->id,
        'room_id' => $room->id,
        'condition' => 'good',
        'status' => 'available',
        'created_by' => $sarpras->id,
    ]);

    $ticket = AssetMaintenanceTicket::create([
        'asset_id' => $asset->id,
        'reported_by' => $reporter->id,
        'issue_description' => 'Lampu proyektor meredup dan kipas berisik saat dinyalakan.',
        'priority' => 'high',
        'status' => AssetMaintenanceTicket::STATUS_PENDING,
    ]);

    $scanHtml = $this->actingAs($reporter)
        ->get(route('assets.scan', $asset))
        ->assertOk()
        ->getContent();
    expect($scanHtml)
        ->toContain('Maks. 5 MB')
        ->not->toContain('Maks. 2MB');

    // Non-Sarpras reporter viewing own ticket must not crash JS due to missing resolution form inputs
    $reporterTicketHtml = $this->actingAs($reporter)
        ->get(route('assets.maintenances.tickets.show', $ticket))
        ->assertOk()
        ->getContent();
    expect($reporterTicketHtml)
        ->toContain('if (!statusSelect || !notesTextarea)')
        ->not->toContain('IoT Asset Maintenance');

    // Waka Sarpras views maintenance index cleanly and translates into en and ar
    $indexHtmlId = $this->actingAs($sarpras)
        ->get(route('assets.maintenances.index'))
        ->assertOk()
        ->getContent();
    expect($indexHtmlId)
        ->toContain('Perawatan &amp; Servis Berkala Aset')
        ->toContain('Proyektor Epson EB-X500');

    foreach ([
        resource_path('views/assets/maintenance/scan.blade.php'),
        resource_path('views/assets/maintenance/ticket-detail.blade.php'),
        resource_path('views/assets/maintenances/index.blade.php'),
        resource_path('views/p5/index.blade.php'),
        resource_path('views/p5/show.blade.php'),
        resource_path('views/p5/report.blade.php'),
    ] as $viewPath) {
        $source = file_get_contents($viewPath);
        expect($source)
            ->not->toContain('backdrop-blur-md')
            ->not->toContain('rounded-3xl')
            ->not->toContain('rounded-[2rem]')
            ->not->toContain('IoT Asset Maintenance');
    }

    $sarpras->update(['preferred_locale' => 'en']);
    $this->actingAs($sarpras->fresh())
        ->withSession(['locale' => 'en'])
        ->get(route('assets.maintenances.index'))
        ->assertOk()
        ->assertSee('Asset Maintenance &amp; Periodic Servicing', false)
        ->assertSee('Asset Damage Reports (QR Scan)');

    $sarpras->update(['preferred_locale' => 'ar']);
    $this->actingAs($sarpras->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('assets.maintenances.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('صيانة الأصول والخدمة الدورية');
});
