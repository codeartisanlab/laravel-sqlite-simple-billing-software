<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Services\DataExportService;
use App\Services\DataImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function edit()
    {
        $settings = CompanySetting::current();

        return view('settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'gstin' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'branch_name' => 'nullable|string|max:255',
            'lut' => 'nullable|string|max:100',
            'lut_date' => 'nullable|string|max:20',
            'lut_fy' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'account_no' => 'nullable|string|max:50',
            'ifsc' => 'nullable|string|max:20',
            'swift' => 'nullable|string|max:20',
            'upi' => 'nullable|string|max:100',
            'beneficiary' => 'nullable|string|max:255',
            'invoice_prefix' => 'required|string|max:50',
            'financial_year' => 'required|string|max:20',
            'default_gst_rate' => 'required|numeric|min:0|max:100',
            'logo' => 'nullable|image|max:2048',
            'signature' => 'nullable|image|max:2048',
        ]);

        $settings = CompanySetting::current();

        if ($request->hasFile('logo')) {
            if ($settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('company', 'public');
        }

        if ($request->hasFile('signature')) {
            if ($settings->signature_path) {
                Storage::disk('public')->delete($settings->signature_path);
            }
            $validated['signature_path'] = $request->file('signature')->store('company', 'public');
        }

        unset($validated['logo'], $validated['signature']);

        $settings->update($validated);

        return redirect()->route('settings.edit')->with('status', 'Company settings saved successfully.');
    }

    public function export(DataExportService $exporter)
    {
        $payload = $exporter->export();
        $fileName = 'billing-backup-'.now()->format('Y-m-d').'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function import(Request $request, DataImportService $importer)
    {
        $request->validate([
            'backup_file' => 'required|file|mimes:json,txt|max:10240',
            'replace_settings' => 'nullable|boolean',
        ]);

        try {
            $content = file_get_contents($request->file('backup_file')->getRealPath());
            $summary = $importer->import($content, $request->boolean('replace_settings'));

            return redirect()->route('settings.edit')->with('status', $summary['message']);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('settings.edit')->with('status', $e->getMessage());
        }
    }
}
