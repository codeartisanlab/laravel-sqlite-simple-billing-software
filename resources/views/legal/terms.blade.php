@extends('layouts.guest')

@section('content')
<div class="w-full max-w-2xl">
    <div class="glass-panel-strong p-8 sm:p-10">
        <h1 class="text-2xl font-semibold text-slate-900">Terms &amp; Conditions</h1>
        <p class="mt-2 text-sm text-slate-500">Last updated: June 25, 2026</p>

        <div class="prose prose-slate mt-8 max-w-none text-sm leading-relaxed text-slate-700">
            <p>
                This billing software is provided by <strong>Code Artisan Lab</strong> and made available through
                <strong>iloveludhiana.com</strong> for demonstration and general invoicing purposes. By accessing or
                using this application, you agree to the following terms.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">1. As-is software</h2>
            <p>
                The software is provided on an &ldquo;as is&rdquo; and &ldquo;as available&rdquo; basis, without
                warranties of any kind, whether express or implied, including but not limited to merchantability,
                fitness for a particular purpose, or non-infringement.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">2. No responsibility for your data</h2>
            <p>
                <strong>Code Artisan Lab</strong> and <strong>iloveludhiana.com</strong> accept no responsibility or
                liability for any data you enter, store, export, or transmit through this application. This includes,
                without limitation:
            </p>
            <ul class="mt-3 list-disc space-y-1 pl-5">
                <li>Invoice, client, and party information</li>
                <li>GST, tax, LUT, and compliance-related details</li>
                <li>Bank account, UPI, and payment instructions</li>
                <li>Company branding, logos, and signatures</li>
                <li>Financial calculations, reports, and exported documents</li>
            </ul>
            <p class="mt-3">
                You are solely responsible for the accuracy, legality, and completeness of all data you maintain in
                this system and for any consequences arising from its use.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">3. Your obligations</h2>
            <p>
                You agree to verify all billing, tax, and regulatory requirements applicable to your business. You are
                responsible for maintaining your own backups and records. Do not rely on this demo or hosted instance
                as your sole system of record unless you have implemented appropriate safeguards.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">4. Limitation of liability</h2>
            <p>
                To the fullest extent permitted by law, Code Artisan Lab and iloveludhiana.com shall not be liable for
                any direct, indirect, incidental, special, consequential, or punitive damages, or any loss of profits,
                revenue, data, or goodwill, arising from or related to your use of this software.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">5. Changes</h2>
            <p>
                These terms may be updated from time to time. Continued use of the application after changes are posted
                constitutes acceptance of the revised terms.
            </p>

            <h2 class="mt-8 text-base font-semibold text-slate-900">6. Contact</h2>
            <p>
                For questions about these terms, contact Code Artisan Lab via
                <a href="https://codeartisanlab.com" target="_blank" rel="noopener noreferrer" class="font-medium text-teal-600 hover:text-teal-700">codeartisanlab.com</a>.
            </p>
        </div>

        <div class="mt-8 border-t border-slate-200 pt-6">
            <a href="{{ route('login') }}" class="text-sm font-medium text-teal-600 hover:text-teal-700">&larr; Back to sign in</a>
        </div>
    </div>
</div>
@endsection
