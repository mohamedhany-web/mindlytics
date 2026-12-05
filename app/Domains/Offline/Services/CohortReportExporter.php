<?php

namespace App\Domains\Offline\Services;

use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourseGroup;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** تقرير Excel للجروب: ملخص الطلاب + جدول الحضور (طالب × سيشن). */
class CohortReportExporter
{
    public function __construct(private CohortService $cohort)
    {
    }

    public function build(OfflineCourseGroup $group): Spreadsheet
    {
        $book = new Spreadsheet();
        $metrics = $this->cohort->studentMetrics($group);

        // 1) الملخص
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('الملخص');
        $sheet->setRightToLeft(true);
        $head = ['الطالب', 'الإيميل', 'النوع', 'الفريق', 'سيشنات اتعملت', 'حاضر', 'متأخر', 'غايب', 'بعذر', 'نسبة الحضور', 'مهام ماتسلّمتش', 'مهام متأخرة', 'نقاط الالتزام', 'الإنذار المفتوح'];
        $sheet->fromArray($head, null, 'A1');
        $r = 2;
        foreach ($metrics as $m) {
            $sheet->fromArray([
                $m['student']->name, $m['student']->email, $m['channel'] === 'online' ? 'أونلاين' : 'حضوري',
                optional($m['team'])->name ?? '—', $m['held'], $m['present'], $m['late'], $m['absent'], $m['excused'],
                $m['attendance_rate'] === null ? '—' : $m['attendance_rate'].'%', $m['tasks_missed'], $m['tasks_late'], $m['score'],
                $m['warning'] ? $m['warning']->label() : '—',
            ], null, 'A'.$r++);
        }
        $this->styleHeader($sheet, count($head));

        // 2) جدول الحضور
        $att = $book->createSheet();
        $att->setTitle('الحضور');
        $att->setRightToLeft(true);
        $sessions = $this->cohort->sessions($group)->filter(fn ($s) => $this->cohort->isHeld($s))->values();
        $att->setCellValue('A1', 'الطالب');
        foreach ($sessions as $i => $s) {
            $att->setCellValue(Coordinate::stringFromColumnIndex($i + 2).'1', Carbon::parse($s->session_date)->format('Y-m-d'));
        }
        $marks = OfflineAttendance::whereIn('offline_group_session_id', $sessions->pluck('id'))->get()
            ->groupBy('student_id')->map(fn ($rows) => $rows->keyBy('offline_group_session_id'));
        $labels = ['present' => 'ح', 'late' => 'ت', 'absent' => 'غ', 'excused' => 'ع'];
        $r = 2;
        foreach ($metrics as $m) {
            $att->setCellValue('A'.$r, $m['student']->name);
            foreach ($sessions as $i => $s) {
                $st = optional($marks[$m['student']->id][$s->id] ?? null)->status;
                $att->setCellValue(Coordinate::stringFromColumnIndex($i + 2).$r, $st ? $labels[$st] : '—');
            }
            $r++;
        }
        $att->setCellValue('A'.($r + 1), 'ح = حاضر، ت = متأخر، غ = غايب، ع = بعذر، — = ماتسجّلش');
        $this->styleHeader($att, $sessions->count() + 1);

        $book->setActiveSheetIndex(0);

        return $book;
    }

    public function download(OfflineCourseGroup $group): StreamedResponse
    {
        $book = $this->build($group);
        $name = 'cohort-'.$group->id.'-'.now()->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function styleHeader($sheet, int $cols): void
    {
        $last = Coordinate::stringFromColumnIndex(max(1, $cols));
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E3F3F5');
        for ($i = 1; $i <= $cols; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->freezePane('B2');
    }
}
