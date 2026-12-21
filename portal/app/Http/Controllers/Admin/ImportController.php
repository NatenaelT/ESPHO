<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Services\MemberImporter;
use Illuminate\Http\Request;
use RuntimeException;

class ImportController extends Controller
{
    public function index()
    {
        return view('admin.imports.index', ['batches' => ImportBatch::with('uploader')->latest()->paginate(15), 'columns' => MemberImporter::COLUMNS]);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, MemberImporter::COLUMNS);
            fputcsv($out, ['ESPHO-2024-00001', 'jane.doe@example.org', 'Jane', 'Doe', '+251900000000', 'Addis Ababa', 'Addis Ababa', 'Example Hospital', 'Physician', 'Pediatric hematology-oncology', 'full', 'active', '2026-01-01', '2026-12-31']);
            fclose($out);
        }, 'member-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function upload(Request $request, MemberImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        try {
            $batch = $importer->preview($request->file('file'), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('admin.imports.show', $batch);
    }

    public function show(ImportBatch $batch)
    {
        return view('admin.imports.show', ['batch' => $batch]);
    }

    public function commit(Request $request, ImportBatch $batch, MemberImporter $importer)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Confirm that the rows were validated by staff.']);
        try {
            $n = $importer->commit($batch, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['confirm' => $e->getMessage()]);
        }

        return redirect()->route('admin.imports.show', $batch)->with('success', "Imported {$n} member record(s).");
    }

    public function discard(ImportBatch $batch)
    {
        abort_unless($batch->status === 'previewed', 422);
        $batch->update(['status' => 'discarded']);

        return redirect()->route('admin.imports.index')->with('success', 'Import discarded.');
    }
}
