<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Toutes les clés étrangères, ajoutées après la création des tables (gère les références croisées).
// Les tables qui pointent vers patients utilisent la clé composée (cabinet_id, patient_id) :
// la base refuse de lier une donnée d'un cabinet au patient d'un autre cabinet.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cabinets', function (Blueprint $table) {
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });
        Schema::table('cabinet_settings', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->cascadeOnDelete();
        });
        Schema::table('cabinet_user', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('invitations', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('practitioners', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('specialty_id')->references('id')->on('specialties')->nullOnDelete();
        });
        Schema::table('practitioner_profiles', function (Blueprint $table) {
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->cascadeOnDelete();
        });
        Schema::table('practitioner_insurer', function (Blueprint $table) {
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->cascadeOnDelete();
            $table->foreign('insurer_id')->references('id')->on('insurers')->cascadeOnDelete();
        });
        Schema::table('services', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('practitioner_service', function (Blueprint $table) {
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
        });
        Schema::table('cities', function (Blueprint $table) {
            $table->foreign('region_id')->references('id')->on('regions')->restrictOnDelete();
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });
        Schema::table('patient_insurances', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('insurer_id')->references('id')->on('insurers')->restrictOnDelete();
        });
        Schema::table('consents', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
        });
        Schema::table('appointment_types', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->nullOnDelete();
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->restrictOnDelete();
        });
        Schema::table('schedule_exceptions', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->nullOnDelete();
        });
        Schema::table('online_booking_settings', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->cascadeOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->cascadeOnDelete();
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('appointment_type_id')->references('id')->on('appointment_types')->nullOnDelete();
            $table->foreign('rescheduled_from_id')->references('id')->on('appointments')->nullOnDelete();
            $table->foreign('booked_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('consultations', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->restrictOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
        });
        Schema::table('medical_histories', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('current_treatments', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('drug_id')->references('id')->on('drugs')->nullOnDelete();
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
            $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->restrictOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
        });
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->foreign('prescription_id')->references('id')->on('prescriptions')->cascadeOnDelete();
            $table->foreign('drug_id')->references('id')->on('drugs')->nullOnDelete();
        });
        Schema::table('prescription_templates', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->nullOnDelete();
        });
        Schema::table('document_templates', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->nullOnDelete();
        });
        Schema::table('generated_documents', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->restrictOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
            $table->foreign('document_template_id')->references('id')->on('document_templates')->nullOnDelete();
        });
        Schema::table('acts', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('practitioner_id')->references('id')->on('practitioners')->nullOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
            $table->foreign('insurer_id')->references('id')->on('insurers')->nullOnDelete();
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            $table->foreign('act_id')->references('id')->on('acts')->nullOnDelete();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
            $table->foreign('received_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('daily_closing_id')->references('id')->on('daily_closings')->nullOnDelete();
        });
        Schema::table('daily_closings', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('closed_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('amo_claims', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('patient_insurance_id')->references('id')->on('patient_insurances')->nullOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->nullOnDelete();
            $table->foreign('consultation_id')->references('id')->on('consultations')->nullOnDelete();
        });
        Schema::table('licenses', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('plan_id')->references('id')->on('plans')->restrictOnDelete();
            $table->foreign('billing_invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
        });
        Schema::table('service_contracts', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('plan_id')->references('id')->on('plans')->restrictOnDelete();
        });
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('billing_invoice_items', function (Blueprint $table) {
            $table->foreign('billing_invoice_id')->references('id')->on('billing_invoices')->cascadeOnDelete();
            $table->foreign('plan_id')->references('id')->on('plans')->nullOnDelete();
        });
        Schema::table('message_templates', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->nullOnDelete();
        });
        Schema::table('reminder_rules', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('message_logs', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign(['cabinet_id', 'patient_id'])->references(['cabinet_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('message_log_id')->references('id')->on('message_logs')->nullOnDelete();
            $table->foreign('billing_invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('sites', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('site_template_id')->references('id')->on('site_templates')->restrictOnDelete();
            $table->foreign('logo_media_id')->references('id')->on('media')->nullOnDelete();
            $table->foreign('favicon_media_id')->references('id')->on('media')->nullOnDelete();
            $table->foreign('current_version_id')->references('id')->on('site_versions')->nullOnDelete();
        });
        Schema::table('site_domains', function (Blueprint $table) {
            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
        });
        Schema::table('site_pages', function (Blueprint $table) {
            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
        });
        Schema::table('site_blocks', function (Blueprint $table) {
            $table->foreign('site_page_id')->references('id')->on('site_pages')->cascadeOnDelete();
        });
        Schema::table('site_versions', function (Blueprint $table) {
            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
            $table->foreign('published_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('media', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('post_categories', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('posts', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('author_id')->references('id')->on('practitioners')->nullOnDelete();
            $table->foreign('post_category_id')->references('id')->on('post_categories')->nullOnDelete();
            $table->foreign('cover_media_id')->references('id')->on('media')->nullOnDelete();
        });
        Schema::table('faqs', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->restrictOnDelete();
            $table->foreign('site_id')->references('id')->on('sites')->restrictOnDelete();
            $table->foreign('read_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('site_analytics_daily', function (Blueprint $table) {
            $table->foreign('site_id')->references('id')->on('sites')->restrictOnDelete();
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['patient_id']);
        });
        Schema::table('site_analytics_daily', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['site_id']);
            $table->dropForeign(['read_by']);
        });
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('posts', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['author_id']);
            $table->dropForeign(['post_category_id']);
            $table->dropForeign(['cover_media_id']);
        });
        Schema::table('post_categories', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('media', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['uploaded_by']);
        });
        Schema::table('site_versions', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropForeign(['published_by']);
        });
        Schema::table('site_blocks', function (Blueprint $table) {
            $table->dropForeign(['site_page_id']);
        });
        Schema::table('site_pages', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
        });
        Schema::table('site_domains', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
        });
        Schema::table('sites', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['site_template_id']);
            $table->dropForeign(['logo_media_id']);
            $table->dropForeign(['favicon_media_id']);
            $table->dropForeign(['current_version_id']);
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['message_log_id']);
            $table->dropForeign(['billing_invoice_id']);
            $table->dropForeign(['created_by']);
        });
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['appointment_id']);
        });
        Schema::table('reminder_rules', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('message_templates', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('billing_invoice_items', function (Blueprint $table) {
            $table->dropForeign(['billing_invoice_id']);
            $table->dropForeign(['plan_id']);
        });
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('service_contracts', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['plan_id']);
        });
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['plan_id']);
            $table->dropForeign(['billing_invoice_id']);
        });
        Schema::table('amo_claims', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['patient_insurance_id']);
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['consultation_id']);
        });
        Schema::table('daily_closings', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['closed_by']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['received_by']);
            $table->dropForeign(['daily_closing_id']);
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['act_id']);
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['appointment_id']);
            $table->dropForeign(['consultation_id']);
            $table->dropForeign(['insurer_id']);
        });
        Schema::table('acts', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('generated_documents', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['consultation_id']);
            $table->dropForeign(['document_template_id']);
        });
        Schema::table('document_templates', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('prescription_templates', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);
            $table->dropForeign(['drug_id']);
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['consultation_id']);
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['consultation_id']);
            $table->dropForeign(['uploaded_by']);
        });
        Schema::table('current_treatments', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['drug_id']);
        });
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['consultation_id']);
            $table->dropForeign(['recorded_by']);
        });
        Schema::table('medical_histories', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['recorded_by']);
        });
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['appointment_id']);
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['appointment_type_id']);
            $table->dropForeign(['rescheduled_from_id']);
            $table->dropForeign(['booked_by']);
        });
        Schema::table('online_booking_settings', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('schedule_exceptions', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('appointment_types', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('consents', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
        });
        Schema::table('patient_insurances', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['cabinet_id', 'patient_id']);
            $table->dropForeign(['insurer_id']);
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['city_id']);
        });
        Schema::table('practitioner_service', function (Blueprint $table) {
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['service_id']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('practitioner_insurer', function (Blueprint $table) {
            $table->dropForeign(['practitioner_id']);
            $table->dropForeign(['insurer_id']);
        });
        Schema::table('practitioner_profiles', function (Blueprint $table) {
            $table->dropForeign(['practitioner_id']);
        });
        Schema::table('practitioners', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['specialty_id']);
        });
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['invited_by']);
        });
        Schema::table('cabinet_user', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
            $table->dropForeign(['user_id']);
        });
        Schema::table('cabinet_settings', function (Blueprint $table) {
            $table->dropForeign(['cabinet_id']);
        });
        Schema::table('cabinets', function (Blueprint $table) {
            $table->dropForeign(['city_id']);
        });
        Schema::table('cities', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
        });
    }
};
