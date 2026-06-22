<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use App\Services\DebitNoteService;
use App\Services\GstCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedCompanySettings();
            $clients = $this->seedClients();
            $this->seedInvoices($clients);
            $this->seedAdjustmentNotes();
        });
    }

    private function seedCompanySettings(): void
    {
        CompanySetting::current()->update([
            'company_name' => 'Code Artisan Lab',
            'gstin' => '03AABCU9603R1ZM',
            'address' => 'Ludhiana, Punjab, India - 141001',
            'branch_name' => 'Gill Road Branch',
            'lut' => 'LUT/2025-26/CAL-001',
            'lut_date' => '29/07/2025',
            'lut_fy' => '2025-26',
            'bank_name' => 'KOTAK MAHINDRA BANK',
            'bank_branch' => 'GILL ROAD - LUDHIANA',
            'account_no' => '9250108023',
            'ifsc' => 'KKBK0003902',
            'swift' => 'KKBKINBB',
            'upi' => 'codeartisanlab@kotak',
            'beneficiary' => 'Code Artisan Lab (Suraj Kumar)',
            'invoice_prefix' => 'CAL/25-26/',
            'credit_note_prefix' => 'CN-2026-',
            'debit_note_prefix' => 'DN-2026-',
            'financial_year' => '2025-26',
            'default_gst_rate' => 18,
        ]);
    }

    /**
     * @return array<string, Client>
     */
    private function seedClients(): array
    {
        $definitions = [
            'aldallal' => [
                'name' => 'ALDALLAL ALJADEED FOR IT HOLDING',
                'contact_number' => '+966 50 123 4567',
                'address' => 'King Fahd Road, Riyadh, Saudi Arabia',
                'state' => 'Foreign',
                'gstin' => null,
            ],
            'techwave' => [
                'name' => 'TechWave Solutions LLC',
                'contact_number' => '+971 55 987 6543',
                'address' => 'Dubai Internet City, UAE',
                'state' => 'Foreign',
                'gstin' => null,
            ],
            'punjab_retail' => [
                'name' => 'Punjab Retail Mart Pvt Ltd',
                'contact_number' => '9876543210',
                'address' => 'Ferozepur Road, Ludhiana, Punjab',
                'state' => 'Punjab',
                'gstin' => '03AABCP1234F1Z5',
            ],
            'ludhiana_traders' => [
                'name' => 'Ludhiana Traders Association',
                'contact_number' => '9814012345',
                'address' => 'Civil Lines, Ludhiana, Punjab',
                'state' => 'Punjab',
                'gstin' => '03AAACL5678G1Z9',
            ],
            'delhi_digital' => [
                'name' => 'Delhi Digital Services',
                'contact_number' => '9988776655',
                'address' => 'Connaught Place, New Delhi',
                'state' => 'Other',
                'gstin' => '07AAACD9012H1Z3',
            ],
            'mumbai_infotech' => [
                'name' => 'Mumbai Infotech Pvt Ltd',
                'contact_number' => '9123456780',
                'address' => 'Andheri East, Mumbai, Maharashtra',
                'state' => 'Other',
                'gstin' => '27AAACM3456K1Z8',
            ],
            'bangalore_startup' => [
                'name' => 'Bangalore Startup Hub',
                'contact_number' => '9345678901',
                'address' => 'Koramangala, Bengaluru, Karnataka',
                'state' => 'Other',
                'gstin' => '29AAACB7890L1Z2',
            ],
            'gulf_consulting' => [
                'name' => 'Gulf Consulting Partners',
                'contact_number' => '+973 3344 5566',
                'address' => 'Manama, Bahrain',
                'state' => 'Foreign',
                'gstin' => null,
            ],
            'chandigarh_textiles' => [
                'name' => 'Chandigarh Textiles Co',
                'contact_number' => '9888012345',
                'address' => 'Sector 17, Chandigarh',
                'state' => 'Other',
                'gstin' => '04AAACT8901M1Z4',
            ],
            'amritsar_foods' => [
                'name' => 'Amritsar Foods & Packaging',
                'contact_number' => '9876501234',
                'address' => 'Lawrence Road, Amritsar, Punjab',
                'state' => 'Punjab',
                'gstin' => '03AAACF4567N1Z1',
            ],
            'chennai_health' => [
                'name' => 'Chennai HealthTech Pvt Ltd',
                'contact_number' => '9444012345',
                'address' => 'T Nagar, Chennai, Tamil Nadu',
                'state' => 'Other',
                'gstin' => '33AAACH2345P1Z6',
            ],
            'kolkata_exports' => [
                'name' => 'Kolkata Export House',
                'contact_number' => '9830012345',
                'address' => 'Park Street, Kolkata, West Bengal',
                'state' => 'Other',
                'gstin' => '19AAACE6789Q1Z3',
            ],
        ];

        $clients = [];

        foreach ($definitions as $key => $data) {
            $clients[$key] = Client::updateOrCreate(
                ['name' => $data['name']],
                $data
            );
        }

        return $clients;
    }

    /**
     * @param  array<string, Client>  $clients
     */
    private function seedInvoices(array $clients): void
    {
        $invoices = [
            // FY 2024-25 (previous year for FY report)
            [
                'invoice_no' => 'CAL/24-25/018',
                'invoice_date' => '2024-08-15',
                'client' => 'aldallal',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 83.25,
                'purpose_code' => 'Annual software maintenance',
                'items' => [
                    ['description' => 'Software maintenance & support', 'amount' => 4200.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/24-25/019',
                'invoice_date' => '2025-01-20',
                'client' => 'punjab_retail',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'POS billing module',
                'items' => [
                    ['description' => 'POS billing module development', 'amount' => 85000.00],
                    ['description' => 'Staff training (2 days)', 'amount' => 15000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/24-25/020',
                'invoice_date' => '2025-03-10',
                'client' => 'delhi_digital',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'IGST interstate project',
                'items' => [
                    ['description' => 'CRM integration services', 'amount' => 125000.00],
                ],
            ],

            // FY 2025-26 — Foreign export invoices
            [
                'invoice_no' => 'CAL/25-26/001',
                'invoice_date' => '2025-04-08',
                'client' => 'aldallal',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 83.4567,
                'purpose_code' => 'Software development services',
                'items' => [
                    ['description' => 'Backend API development', 'amount' => 2500.00],
                    ['description' => 'Frontend dashboard implementation', 'amount' => 1800.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/002',
                'invoice_date' => '2025-05-12',
                'client' => 'techwave',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 83.12,
                'purpose_code' => 'Mobile app development',
                'items' => [
                    ['description' => 'iOS app development', 'amount' => 5000.00],
                    ['description' => 'Android app development', 'amount' => 4500.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/003',
                'invoice_date' => '2025-06-18',
                'client' => 'gulf_consulting',
                'invoice_type' => 'proforma_invoice',
                'apply_gst' => false,
                'exchange_rate' => 83.89,
                'purpose_code' => 'Consulting retainer Q2',
                'items' => [
                    ['description' => 'IT consulting retainer - Q2', 'amount' => 3200.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/004',
                'invoice_date' => '2025-07-22',
                'client' => 'aldallal',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 84.05,
                'purpose_code' => 'Bug fixes and enhancements',
                'items' => [
                    ['description' => 'Bug fixes sprint', 'amount' => 1200.00],
                    ['description' => 'Feature enhancements', 'amount' => 2800.00],
                ],
            ],

            // Punjab local — CGST + SGST
            [
                'invoice_no' => 'CAL/25-26/005',
                'invoice_date' => '2025-08-05',
                'client' => 'punjab_retail',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Inventory management system',
                'items' => [
                    ['description' => 'Inventory module development', 'amount' => 75000.00],
                    ['description' => 'Barcode integration', 'amount' => 25000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/006',
                'invoice_date' => '2025-09-14',
                'client' => 'ludhiana_traders',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Billing software customization',
                'items' => [
                    ['description' => 'Custom invoice templates', 'amount' => 18000.00],
                    ['description' => 'GST report module', 'amount' => 22000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/007',
                'invoice_date' => '2025-10-03',
                'client' => 'punjab_retail',
                'invoice_type' => 'proforma_invoice',
                'apply_gst' => false,
                'exchange_rate' => 1,
                'purpose_code' => 'Proforma for upcoming phase',
                'items' => [
                    ['description' => 'Phase 2 - E-commerce integration', 'amount' => 95000.00],
                ],
            ],

            // Other state — IGST
            [
                'invoice_no' => 'CAL/25-26/008',
                'invoice_date' => '2025-10-28',
                'client' => 'delhi_digital',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Web application rebuild',
                'items' => [
                    ['description' => 'Laravel application rebuild', 'amount' => 150000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/009',
                'invoice_date' => '2025-11-15',
                'client' => 'mumbai_infotech',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'API integration project',
                'items' => [
                    ['description' => 'Payment gateway integration', 'amount' => 45000.00],
                    ['description' => 'Third-party API connectors', 'amount' => 35000.00],
                    ['description' => 'Documentation & handover', 'amount' => 10000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/010',
                'invoice_date' => '2025-11-30',
                'client' => 'bangalore_startup',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'MVP development',
                'items' => [
                    ['description' => 'MVP product development', 'amount' => 200000.00],
                ],
            ],

            // More foreign + local mix (recent months)
            [
                'invoice_no' => 'CAL/25-26/011',
                'invoice_date' => '2025-12-10',
                'client' => 'techwave',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 84.50,
                'purpose_code' => 'Year-end support package',
                'items' => [
                    ['description' => 'Annual support package', 'amount' => 6000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/012',
                'invoice_date' => '2026-01-08',
                'client' => 'ludhiana_traders',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Monthly support Jan 2026',
                'items' => [
                    ['description' => 'Monthly support & maintenance', 'amount' => 12000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/013',
                'invoice_date' => '2026-02-14',
                'client' => 'aldallal',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.10,
                'purpose_code' => 'New feature development',
                'items' => [
                    ['description' => 'Reporting module', 'amount' => 3800.00],
                    ['description' => 'User management module', 'amount' => 2200.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/014',
                'invoice_date' => '2026-03-05',
                'client' => 'delhi_digital',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Security audit & fixes',
                'items' => [
                    ['description' => 'Security audit', 'amount' => 35000.00],
                    ['description' => 'Vulnerability fixes', 'amount' => 25000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/015',
                'invoice_date' => '2026-04-01',
                'client' => 'mumbai_infotech',
                'invoice_type' => 'proforma_invoice',
                'apply_gst' => false,
                'exchange_rate' => 1,
                'purpose_code' => 'Proforma - no GST quote',
                'items' => [
                    ['description' => 'Cloud migration assessment', 'amount' => 28000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/016',
                'invoice_date' => '2026-04-15',
                'client' => 'gulf_consulting',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.75,
                'purpose_code' => 'Q1 2026 development',
                'items' => [
                    ['description' => 'Portal development', 'amount' => 7500.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/017',
                'invoice_date' => '2026-05-01',
                'client' => 'bangalore_startup',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Phase 2 IGST billing',
                'items' => [
                    ['description' => 'Phase 2 feature development', 'amount' => 175000.00],
                    ['description' => 'DevOps setup', 'amount' => 45000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/018',
                'invoice_date' => '2026-06-10',
                'client' => 'punjab_retail',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'June billing cycle',
                'items' => [
                    ['description' => 'Support & enhancements - June', 'amount' => 32000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/019',
                'invoice_date' => '2026-06-15',
                'client' => 'delhi_digital',
                'status' => 'draft',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Draft - pending approval',
                'items' => [
                    ['description' => 'UI redesign phase 1', 'amount' => 45000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/020',
                'invoice_date' => '2026-06-18',
                'client' => 'techwave',
                'status' => 'draft',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.20,
                'purpose_code' => 'Draft export quote',
                'items' => [
                    ['description' => 'API maintenance Q3', 'amount' => 2800.00],
                ],
            ],

            // ── Extra demo data for client presentations ──

            // Punjab Retail — repeat client, rich party ledger
            [
                'invoice_no' => 'CAL/25-26/021',
                'invoice_date' => '2025-11-05',
                'client' => 'punjab_retail',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Warehouse module',
                'items' => [
                    ['description' => 'Warehouse management module', 'amount' => 55000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/022',
                'invoice_date' => '2026-03-20',
                'client' => 'punjab_retail',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Q1 support retainer',
                'items' => [
                    ['description' => 'Q1 2026 support retainer', 'amount' => 24000.00],
                ],
            ],

            // ALDALLAL — flagship export client (5 invoices total)
            [
                'invoice_no' => 'CAL/25-26/023',
                'invoice_date' => '2026-05-20',
                'client' => 'aldallal',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.40,
                'purpose_code' => 'May sprint delivery',
                'items' => [
                    ['description' => 'Sprint 12 — API & dashboard', 'amount' => 4500.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/024',
                'invoice_date' => '2026-06-01',
                'client' => 'aldallal',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.55,
                'purpose_code' => 'June maintenance',
                'items' => [
                    ['description' => 'Monthly maintenance June 2026', 'amount' => 1500.00],
                ],
            ],

            // Mumbai — paid + sent mix
            [
                'invoice_no' => 'CAL/25-26/025',
                'invoice_date' => '2026-02-01',
                'client' => 'mumbai_infotech',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Feb support IGST',
                'items' => [
                    ['description' => 'February support & bug fixes', 'amount' => 28000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/026',
                'invoice_date' => '2026-06-05',
                'client' => 'mumbai_infotech',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'June sprint IGST',
                'items' => [
                    ['description' => 'Sprint 3 — payment module', 'amount' => 62000.00],
                ],
            ],

            // New clients — Punjab CGST/SGST
            [
                'invoice_no' => 'CAL/25-26/027',
                'invoice_date' => '2026-04-10',
                'client' => 'amritsar_foods',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Billing software rollout',
                'items' => [
                    ['description' => 'Billing software setup', 'amount' => 42000.00],
                    ['description' => 'Staff training', 'amount' => 8000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/028',
                'invoice_date' => '2026-05-15',
                'client' => 'amritsar_foods',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Go-live support',
                'items' => [
                    ['description' => 'Go-live support package', 'amount' => 15000.00],
                ],
            ],

            // New clients — Other state IGST
            [
                'invoice_no' => 'CAL/25-26/029',
                'invoice_date' => '2026-03-01',
                'client' => 'chandigarh_textiles',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'ERP integration',
                'items' => [
                    ['description' => 'ERP integration project', 'amount' => 95000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/030',
                'invoice_date' => '2026-06-08',
                'client' => 'chandigarh_textiles',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Report customisation',
                'items' => [
                    ['description' => 'Custom GST reports', 'amount' => 22000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/031',
                'invoice_date' => '2026-05-22',
                'client' => 'chennai_health',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Patient portal MVP',
                'items' => [
                    ['description' => 'Patient portal MVP', 'amount' => 180000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/032',
                'invoice_date' => '2026-04-20',
                'client' => 'kolkata_exports',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Export documentation module',
                'items' => [
                    ['description' => 'Export docs & invoicing module', 'amount' => 67000.00],
                ],
            ],

            // Foreign export — Kolkata style via foreign client
            [
                'invoice_no' => 'CAL/25-26/033',
                'invoice_date' => '2026-06-12',
                'client' => 'gulf_consulting',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.90,
                'purpose_code' => 'Portal phase 2',
                'items' => [
                    ['description' => 'Client portal phase 2', 'amount' => 9200.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/034',
                'invoice_date' => '2026-06-14',
                'client' => 'techwave',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 85.85,
                'purpose_code' => 'H1 2026 support',
                'items' => [
                    ['description' => 'H1 2026 support contract', 'amount' => 8000.00],
                ],
            ],

            // Lifecycle demos
            [
                'invoice_no' => 'CAL/25-26/035',
                'invoice_date' => '2026-06-19',
                'client' => 'ludhiana_traders',
                'status' => 'draft',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Draft — pending client sign-off',
                'items' => [
                    ['description' => 'Annual maintenance contract', 'amount' => 36000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/036',
                'invoice_date' => '2026-06-20',
                'client' => 'bangalore_startup',
                'status' => 'draft',
                'invoice_type' => 'proforma_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Proforma quote — phase 3',
                'items' => [
                    ['description' => 'Phase 3 mobile app', 'amount' => 250000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/037',
                'invoice_date' => '2026-01-15',
                'client' => 'delhi_digital',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Cancelled project phase (voided via credit note)',
                'items' => [
                    ['description' => 'Cancelled project phase', 'amount' => 18000.00],
                ],
            ],

            // Current month cluster (June 2026) for dashboard & sales report
            [
                'invoice_no' => 'CAL/25-26/038',
                'invoice_date' => '2026-06-22',
                'client' => 'punjab_retail',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Barcode scanner integration',
                'items' => [
                    ['description' => 'Barcode scanner integration', 'amount' => 18500.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/039',
                'invoice_date' => '2026-06-22',
                'client' => 'chennai_health',
                'status' => 'paid',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => true,
                'exchange_rate' => 1,
                'purpose_code' => 'Milestone 1 payment',
                'items' => [
                    ['description' => 'Milestone 1 — auth module', 'amount' => 75000.00],
                ],
            ],
            [
                'invoice_no' => 'CAL/25-26/040',
                'invoice_date' => '2026-06-22',
                'client' => 'aldallal',
                'status' => 'sent',
                'invoice_type' => 'tax_invoice',
                'apply_gst' => false,
                'exchange_rate' => 86.00,
                'purpose_code' => 'Hotfix deployment',
                'items' => [
                    ['description' => 'Production hotfix deployment', 'amount' => 900.00],
                ],
            ],
        ];

        foreach ($invoices as $definition) {
            $this->createInvoice($clients[$definition['client']], $definition);
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function createInvoice(Client $client, array $definition): Invoice
    {
        $isLocal = $client->state !== 'Foreign';
        $applyGst = $isLocal && ($definition['apply_gst'] ?? false);
        $taxableAmount = collect($definition['items'])->sum('amount');
        $tax = GstCalculator::calculate($taxableAmount, $client->state, $applyGst);

        $invoice = Invoice::updateOrCreate(
            ['invoice_no' => $definition['invoice_no']],
            [
                'client_id' => $client->id,
                'invoice_date' => $definition['invoice_date'],
                'invoice_type' => $definition['invoice_type'],
                'status' => $definition['status'] ?? InvoiceStatus::Sent,
                'client_name' => $client->name,
                'client_address' => $client->address,
                'client_contact_number' => $client->contact_number,
                'client_gstin' => $client->gstin,
                'client_state' => $client->state,
                'usd_amount' => $taxableAmount,
                'taxable_amount' => $tax['taxable_amount'],
                'cgst_amount' => $tax['cgst'],
                'sgst_amount' => $tax['sgst'],
                'igst_amount' => $tax['igst'],
                'grand_total' => $tax['grand_total'],
                'exchange_rate' => $isLocal ? 1 : ($definition['exchange_rate'] ?? 83),
                'is_local' => $isLocal,
                'apply_gst' => $applyGst,
                'tax_type' => $tax['tax_type'],
                'purpose_code' => $definition['purpose_code'],
            ]
        );

        $invoice->items()->delete();
        foreach ($definition['items'] as $index => $item) {
            $invoice->items()->create([
                'description' => $item['description'],
                'amount' => $item['amount'],
                'sort_order' => $index,
            ]);
        }

        return $invoice;
    }

    private function seedAdjustmentNotes(): void
    {
        $creditService = app(CreditNoteService::class);
        $debitService = app(DebitNoteService::class);

        $scenarios = [
            [
                'invoice_no' => 'CAL/25-26/008',
                'type' => 'credit',
                'items' => [['description' => 'Scope reduction credit', 'amount' => 25000.00]],
                'reason' => 'Partial credit for descoped features',
            ],
            [
                'invoice_no' => 'CAL/25-26/007',
                'type' => 'credit',
                'items' => [['description' => 'Proforma cancelled - full reversal', 'amount' => 95000.00]],
                'reason' => 'Client cancelled proforma project',
            ],
            [
                'invoice_no' => 'CAL/25-26/012',
                'type' => 'debit',
                'items' => [['description' => 'Emergency support hours', 'amount' => 5000.00]],
                'reason' => 'Additional support beyond retainer',
            ],
            [
                'invoice_no' => 'CAL/25-26/009',
                'type' => 'credit',
                'items' => [['description' => 'API connector descoped', 'amount' => 15000.00]],
                'reason' => 'Partial refund — descoped API work',
            ],
            [
                'invoice_no' => 'CAL/25-26/021',
                'type' => 'credit',
                'items' => [['description' => 'Warehouse module discount', 'amount' => 5000.00]],
                'reason' => 'Loyalty discount applied',
            ],
            [
                'invoice_no' => 'CAL/25-26/018',
                'type' => 'debit',
                'items' => [['description' => 'Extra enhancement hours', 'amount' => 4500.00]],
                'reason' => 'Out-of-scope enhancements in June',
            ],
            [
                'invoice_no' => 'CAL/25-26/037',
                'type' => 'credit',
                'items' => [['description' => 'Full project cancellation', 'amount' => 18000.00]],
                'reason' => 'Client cancelled — full reversal via credit note',
            ],
            [
                'invoice_no' => 'CAL/25-26/031',
                'type' => 'debit',
                'items' => [['description' => 'Additional UI screens', 'amount' => 12000.00]],
                'reason' => 'Change request — extra screens billed via debit note',
            ],
        ];

        foreach ($scenarios as $scenario) {
            $invoice = Invoice::where('invoice_no', $scenario['invoice_no'])->first();

            if (! $invoice || ! in_array($invoice->status->value, ['sent', 'paid'], true)) {
                continue;
            }

            if ($scenario['type'] === 'credit') {
                $exists = CreditNote::where('invoice_id', $invoice->id)
                    ->where('reason', $scenario['reason'])
                    ->exists();

                if (! $exists) {
                    $creditService->issue($invoice, $scenario['items'], $scenario['reason']);
                }
            } else {
                $exists = DebitNote::where('invoice_id', $invoice->id)
                    ->where('reason', $scenario['reason'])
                    ->exists();

                if (! $exists) {
                    $debitService->issue($invoice, $scenario['items'], $scenario['reason']);
                }
            }
        }
    }
}
