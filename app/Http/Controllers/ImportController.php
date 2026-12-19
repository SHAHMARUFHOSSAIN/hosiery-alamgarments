<?php

namespace App\Http\Controllers;

use App\Imports\BillImport;
use App\Imports\CustomerImport;
use App\Models\ImportLog;
use App\Models\User;
use App\Services\CustomerMergeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = ImportLog::with('user');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('import_date', $request->date);
        }
        if ($request->filled('type')) {
            $query->where('import_type', $request->type);
        }

        $recentLogs = $query->orderBy('import_date', 'desc')->orderBy('created_at', 'desc')->take(10)->get();

        $base = ImportLog::query();
        if (! $user->isAdmin()) {
            $base->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $base->where('user_id', $request->user_id);
        }
        if ($request->filled('date')) {
            $base->whereDate('import_date', $request->date);
        }
        if ($request->filled('type')) {
            $base->where('import_type', $request->type);
        }

        $stats = [
            'total_imports' => (clone $base)->count(),
            'total_records' => (clone $base)->sum('total_rows'),
            'total_inserted' => (clone $base)->sum('inserted_rows'),
            'total_updated' => (clone $base)->sum('updated_rows'),
            'customer_imports' => (clone $base)->where('import_type', 'customers')->count(),
            'bill_imports' => (clone $base)->where('import_type', 'bills')->count(),
        ];

        $users = $user->isAdmin() ? User::orderBy('name')->get() : collect();

        return view('imports.index', compact('recentLogs', 'stats', 'users'));
    }

    public function history(Request $request)
    {
        $user = Auth::user();
        $query = ImportLog::with('user');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('import_date', $request->date);
        }
        if ($request->filled('type')) {
            $query->where('import_type', $request->type);
        }

        $logs = $query->orderBy('import_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        $base = ImportLog::query();
        if (! $user->isAdmin()) {
            $base->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $base->where('user_id', $request->user_id);
        }
        if ($request->filled('date')) {
            $base->whereDate('import_date', $request->date);
        }
        if ($request->filled('type')) {
            $base->where('import_type', $request->type);
        }

        $stats = [
            'total_imports' => (clone $base)->count(),
            'total_records' => (clone $base)->sum('total_rows'),
            'total_inserted' => (clone $base)->sum('inserted_rows'),
            'total_updated' => (clone $base)->sum('updated_rows'),
            'customer_imports' => (clone $base)->where('import_type', 'customers')->count(),
            'bill_imports' => (clone $base)->where('import_type', 'bills')->count(),
            'completed_count' => (clone $base)->where('status', 'completed')->count(),
        ];

        $users = $user->isAdmin() ? User::orderBy('name')->get() : collect();

        return view('imports.history', compact('logs', 'stats', 'users'));
    }

    public function preview(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:51200',
            'import_type' => 'required|in:customers,bills',
            'import_date' => 'nullable|date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        // Keep temporary import files on the local disk even if FILESYSTEM_DISK is s3.
        $disk = Storage::disk('local');
        $this->cleanupPreviewFiles(session()->get('import_preview'));

        $path = $request->file('file')->store('imports', 'local');

        if (!$path) {
            return response()->json(['error' => 'File upload failed.'], 500);
        }

        $parsedPath = null;

        try {
            $rows = $this->parseExcel($disk->path($path));
            $importType = $request->import_type;

            if (empty($rows)) {
                $disk->delete($path);
                return response()->json(['error' => 'Excel file is empty or has no data rows'], 422);
            }

            $importer = $importType === 'customers' ? new CustomerImport : new BillImport;
            $expected = $importer->expectedHeadings();

            $headings = array_keys($rows[0]);
            $headingsLower = array_map('strtolower', $headings);
            $expectedLower = array_map('strtolower', $expected);
            $missingHeadings = [];
            foreach ($expected as $i => $h) {
                if (!in_array($expectedLower[$i], $headingsLower)) {
                    $missingHeadings[] = $h;
                }
            }

            $validRows = [];
            $errorRows = [];
            $totalErrors = 0;

            foreach ($rows as $index => $row) {
                $rowErrors = $importer->validateRow($row, $index);
                if (!empty($rowErrors)) {
                    if ($totalErrors < 200) {
                        $errorRows[] = ['row' => $index + 2, 'data' => $row, 'errors' => $rowErrors];
                    }
                    $totalErrors++;
                } else {
                    $validRows[] = $row;
                }
            }

            $totalRows = count($rows);
            unset($rows);

            // Persist parsed rows on local disk instead of stuffing large payloads into the database session.
            $parsedPath = 'imports/parsed_' . uniqid('', true) . '.json';
            $encoded = json_encode($validRows, JSON_INVALID_UTF8_SUBSTITUTE);
            if ($encoded === false || !$disk->put($parsedPath, $encoded)) {
                throw new \RuntimeException('Failed to cache parsed rows for confirmation.');
            }
            unset($encoded);

            session()->put('import_preview', [
                'path' => $path,
                'parsed_path' => $parsedPath,
                'import_type' => $importType,
                'import_date' => $request->import_date ?? now()->toDateString(),
                'user_id' => Auth::user()->isAdmin() && $request->filled('user_id')
                    ? (int) $request->user_id
                    : (int) Auth::id(),
                'headings' => $headings,
                'total_rows' => $totalRows,
                'valid_count' => count($validRows),
                'error_count' => $totalErrors,
            ]);

            return response()->json([
                'headings' => $headings,
                'expected_headings' => $expected,
                'missing_headings' => array_values($missingHeadings),
                'valid_rows' => array_slice($validRows, 0, 50),
                'error_rows' => $errorRows,
                'total_rows' => $totalRows,
                'valid_count' => count($validRows),
                'error_count' => $totalErrors,
            ]);
        } catch (\Throwable $e) {
            $disk->delete($path);
            if ($parsedPath) {
                $disk->delete($parsedPath);
            }
            report($e);
            return response()->json(['error' => 'Failed to parse file: ' . $e->getMessage()], 422);
        }
    }

    public function confirm(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $preview = session()->get('import_preview');

        if (!$preview || empty($preview['valid_count'])) {
            return response()->json(['error' => 'No preview data found. Please upload again.'], 422);
        }

        $disk = Storage::disk('local');
        $path = $preview['path'] ?? null;
        $parsedPath = $preview['parsed_path'] ?? null;
        $validRows = $preview['valid_rows'] ?? null;

        if (!is_array($validRows) && $parsedPath && $disk->exists($parsedPath)) {
            $decoded = json_decode($disk->get($parsedPath), true);
            $validRows = is_array($decoded) ? $decoded : [];
        }

        if (empty($validRows)) {
            $this->cleanupPreviewFiles($preview);
            session()->forget('import_preview');
            return response()->json(['error' => 'Preview data expired or missing. Please upload again.'], 422);
        }

        $importType = $preview['import_type'];
        $importDate = $preview['import_date'] ?? now()->toDateString();
        $totalRows = $preview['total_rows'];
        $headings = $preview['headings'] ?? [];

        $importer = $importType === 'customers' ? new CustomerImport : new BillImport;
        $userId = (int) ($preview['user_id'] ?? Auth::id());
        if (Auth::user()->isAdmin() && User::whereKey($userId)->doesntExist()) {
            $userId = (int) Auth::id();
        }
        if (!Auth::user()->isAdmin()) {
            $userId = (int) Auth::id();
        }

        $sampleData = array_slice($validRows, 0, 50);

        $log = ImportLog::create([
            'file_name' => $path ? basename($path) : 'import.xlsx',
            'file_path' => $path ?? '',
            'import_type' => $importType,
            'import_date' => $importDate,
            'total_rows' => $totalRows,
            'inserted_rows' => 0,
            'updated_rows' => 0,
            'skipped_rows' => 0,
            'errors' => [],
            'imported_data' => [
                'headings' => $headings,
                'rows' => $sampleData,
                'total_valid' => count($validRows),
            ],
            'status' => 'processing',
            'user_id' => $userId,
        ]);

        DB::connection()->disableQueryLog();

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        try {
            foreach ($validRows as $row) {
                try {
                    $result = $importer->upsert($row, $userId, $importDate);
                    if ($result['action'] === 'inserted') {
                        $inserted++;
                    } elseif ($result['action'] === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                        if (!empty($result['reason'])) {
                            $errors[] = 'Row skipped: ' . ($result['reason'] ?? 'Unknown reason');
                        }
                    }
                } catch (\Throwable $e) {
                    $skipped++;
                    $errors[] = 'Row error: ' . $e->getMessage();
                }
            }

            $mergeResult = app(CustomerMergeService::class)->mergeAllDuplicates($userId);

            $log->update([
                'inserted_rows' => $inserted,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
                'errors' => count($errors) > 0 ? array_slice($errors, 0, 200) : null,
                'status' => 'completed',
            ]);

            return response()->json([
                'success' => true,
                'total' => $totalRows,
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
                'merged_duplicates' => $mergeResult['deleted'],
                'errors' => array_slice($errors, 0, 200),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $log->update([
                'inserted_rows' => $inserted,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
                'errors' => ['Import failed: ' . $e->getMessage()],
                'status' => 'failed',
            ]);

            return response()->json(['error' => 'Import failed: ' . $e->getMessage()], 500);
        } finally {
            $this->cleanupPreviewFiles($preview);
            session()->forget('import_preview');
        }
    }

    private function cleanupPreviewFiles(?array $preview): void
    {
        if (!$preview) {
            return;
        }

        $disk = Storage::disk('local');
        foreach (['path', 'parsed_path'] as $key) {
            if (!empty($preview[$key]) && $disk->exists($preview[$key])) {
                $disk->delete($preview[$key]);
            }
        }
    }

    public function destroy(ImportLog $importLog)
    {
        $importLog->delete();
        return redirect()->back()->with('success', 'Import log deleted successfully.');
    }

    public function downloadSample($type)
    {
        if (!in_array($type, ['customers', 'bills'])) {
            abort(404);
        }

        $importer = $type === 'customers' ? new CustomerImport : new BillImport;
        $headings = $importer->expectedHeadings();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headings as $colIndex => $heading) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($col . '1', $heading);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        if ($type === 'customers') {
            $sheet->setCellValue('A2', 'John Doe');
            $sheet->setCellValue('B2', '01712345678');
            $sheet->setCellValue('C2', 'Dhaka');
        } else {
            $sheet->setCellValue('A2', 'BILL-001');
            $sheet->setCellValue('B2', 'John Doe');
            $sheet->setCellValue('C2', '01712345678');
            $sheet->setCellValue('D2', 'Dhaka');
            $sheet->setCellValue('E2', 'Shop Name');
            $sheet->setCellValue('F2', 'Bill Man');
            $sheet->setCellValue('G2', 1000);
            $sheet->setCellValue('H2', 0);
            $sheet->setCellValue('I2', 'cash');
            $sheet->setCellValue('J2', 1000);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $filename = $type === 'customers' ? 'customer-import-sample.xlsx' : 'bill-import-sample.xlsx';
        $tempPath = storage_path('app/' . $filename);
        $writer->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function parseExcel(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, true);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet, $reader);

        if (empty($data) || count($data) < 2) {
            return [];
        }

        $headings = array_map(function ($h) {
            $clean = strtolower(trim(preg_replace('/[^a-zA-Z0-9_ ]/', '', (string) ($h ?? ''))));

            return str_replace(' ', '_', $clean);
        }, array_values($data[1]));

        $rows = [];
        for ($i = 2; $i <= count($data); $i++) {
            $row = [];
            $values = array_values($data[$i]);
            $isEmpty = true;

            foreach ($headings as $colIndex => $heading) {
                if ($heading === '') {
                    continue;
                }

                $value = $values[$colIndex] ?? null;

                $isDateField = str_contains($heading, 'date');
                if ($isDateField && is_numeric($value) && $value > 25569 && $value < 100000) {
                    try {
                        $value = Date::excelToDateTimeObject($value)->format('Y-m-d');
                    } catch (\Exception $e) {
                    }
                } elseif ($value instanceof \DateTimeInterface) {
                    try {
                        $value = $value->format('Y-m-d');
                    } catch (\Exception $e) {
                    }
                }

                $row[$heading] = $value !== null && $value !== '' ? $value : null;
                if ($value !== null && $value !== '') {
                    $isEmpty = false;
                }
            }

            if (!$isEmpty) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
