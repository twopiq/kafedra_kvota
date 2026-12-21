<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\QuotaService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelController extends Controller
{
    private function headers(): array
    {
        return [__('app.col_name'), __('app.col_position'), __('app.col_employment'), __('app.col_rate'), __('app.col_degree'), __('app.col_phone'), __('app.col_email')];
    }

    private function employeeRow(Employee $e): array
    {
        return [$e->full_name, __('app.pos.'.$e->position), __('app.emp.'.$e->employment), $e->rate, $e->degree, $e->phone, $e->email];
    }

    private function style($sheet, int $cols, int $row = 1): void
    {
        $range = 'A'.$row.':'.chr(64 + $cols).$row;
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        for ($i = 1; $i <= $cols; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }

    private function download(Spreadsheet $book, string $name)
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function exportDepartment(Department $department)
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(mb_substr($department->number.'-kafedra', 0, 30));
        $sheet->fromArray($this->headers(), null, 'A1');
        $r = 2;
        foreach ($department->employees()->orderBy('full_name')->get() as $e) {
            $sheet->fromArray($this->employeeRow($e), null, 'A'.$r++);
        }
        $this->style($sheet, 7);

        return $this->download($book, 'kafedra-'.$department->number.'.xlsx');
    }

    public function exportAll()
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(__('app.all_staff'));
        $sheet->fromArray(array_merge([__('app.department')], $this->headers()), null, 'A1');
        $r = 2;
        foreach (Employee::with('department')->orderBy('department_id')->orderBy('full_name')->get() as $e) {
            $sheet->fromArray(array_merge([$e->department->number.'. '.$e->department->name], $this->employeeRow($e)), null, 'A'.$r++);
        }
        $this->style($sheet, 8);

        return $this->download($book, 'xodimlar.xlsx');
    }

    public function exportStats(QuotaService $quota)
    {
        $rows = $quota->rows();
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(__('app.stats'));
        $head = ['№', __('app.department')];
        foreach (array_keys(QuotaService::MAP) as $p) {
            $head[] = __('app.pos.'.$p).' ('.__('app.quota').')';
            $head[] = __('app.pos.'.$p).' ('.__('app.occupied').')';
        }
        array_push($head, __('app.quota'), __('app.occupied'), __('app.difference'), __('app.status'));
        $sheet->fromArray($head, null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $line = [$row['department']->number, $row['department']->name];
            foreach ($row['positions'] as $p) {
                $line[] = $p['quota'];
                $line[] = $p['occupied'];
            }
            array_push($line, $row['quota'], $row['occupied'], $row['diff'], __('app.st.'.$row['status']));
            $sheet->fromArray($line, null, 'A'.$r++);
        }
        $t = $quota->totals($rows);
        $line = ['', __('app.total')];
        foreach ($t['positions'] as $p) {
            $line[] = $p['quota'];
            $line[] = $p['occupied'];
        }
        array_push($line, $t['quota'], $t['occupied'], $t['diff'], '');
        $sheet->fromArray($line, null, 'A'.$r);
        $sheet->getStyle('A'.$r.':L'.$r)->getFont()->setBold(true);
        $this->style($sheet, 12);

        return $this->download($book, 'statistika.xlsx');
    }

    public function template(Department $department)
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray($this->headers(), null, 'A1');
        $sheet->fromArray(['Aliyev Vali Karimovich', __('app.pos.dotsent'), __('app.emp.asosiy'), 1, 'PhD', '+998901234567', 'vali@example.uz'], null, 'A2');
        $this->style($sheet, 7);

        return $this->download($book, 'shablon.xlsx');
    }

    public function import(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120']);

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => __('app.import_bad_file')]);
        }

        $posMap = $this->reverseMap('pos', Employee::POSITIONS);
        $empMap = $this->reverseMap('emp', Employee::EMPLOYMENTS);
        $added = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $name = trim((string) ($row[0] ?? ''));
            if ($name === '') {
                continue;
            }
            $pos = $posMap[$this->norm((string) ($row[1] ?? ''))] ?? null;
            $emp = $empMap[$this->norm((string) ($row[2] ?? ''))] ?? 'asosiy';
            $rate = (float) str_replace(',', '.', (string) ($row[3] ?? 1));
            if (! $pos || $rate <= 0 || $rate > 2) {
                $skipped++;

                continue;
            }
            $email = trim((string) ($row[6] ?? ''));
            $department->employees()->create([
                'full_name' => mb_substr($name, 0, 150),
                'position' => $pos,
                'employment' => $emp,
                'rate' => $rate,
                'degree' => ($row[4] ?? null) ?: null,
                'phone' => ($row[5] ?? null) ?: null,
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            ]);
            $added++;
        }

        return back()->with('ok', __('app.import_done', ['added' => $added, 'skipped' => $skipped]));
    }

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace(['’', '‘', '`', "'"], "'", $s))));
    }

    /** Barcha tillardagi nomlar + kalitning o'zi => kalit */
    private function reverseMap(string $group, array $keys): array
    {
        $map = [];
        foreach ($keys as $k) {
            $map[$this->norm($k)] = $k;
            foreach (['uz', 'ru', 'en'] as $loc) {
                $map[$this->norm(__('app.'.$group.'.'.$k, [], $loc))] = $k;
            }
        }

        return $map;
    }
}
