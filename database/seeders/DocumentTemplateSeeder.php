<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DocumentTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();
        $adminId = $superadmin ? $superadmin->id : 1;

        // Pastikan folder storage templates ada
        Storage::disk('public')->makeDirectory('templates');

        $templates = [
            [
                'name' => 'Template Proposal Proyek TEFA',
                'description' => 'Format standar pengajuan proposal proyek software untuk TEFA dan mata kuliah Manajemen Proyek.',
                'type' => 'proposal',
                'filename' => 'template_proposal_tefa.docx',
                'content' => "DOKUMEN TEMPLATE PROPOSAL PROYEK TEFA\n\n1. Judul Proyek\n2. Latar Belakang & Masalah\n3. Solusi yang Ditawarkan & Arsitektur Sistem\n4. Rencana Anggaran Biaya (RAB)\n5. Jadwal & Estimasi Durasi\n6. Susunan Tim Pengembang\n\n(Silakan isi dokumen ini dan simpan dalam format PDF atau DOCX sebelum diunggah ke sistem)",
            ],
            [
                'name' => 'Template Project Charter',
                'description' => 'Dokumen piagam proyek berisi tujuan, ruang lingkup, stakeholder, risiko, dan persetujuan awal PO.',
                'type' => 'charter',
                'filename' => 'template_project_charter.docx',
                'content' => "DOKUMEN TEMPLATE PROJECT CHARTER\n\n1. Ringkasan Eksekutif & Tujuan Proyek\n2. Ruang Lingkup Proyek (Scope of Work)\n3. Daftar Stakeholder & Peran\n4. Batasan & Asumsi\n5. Identifikasi Risiko Awal & Mitigasi\n6. Tonggak Capaian (Milestones Utama)\n7. Otorisasi Project Owner & Project Manager",
            ],
            [
                'name' => 'Template Kontrak Kerja Tim Pengembang',
                'description' => 'Surat perjanjian kerja dan komitmen anggota tim pengembang proyek.',
                'type' => 'kontrak',
                'filename' => 'template_kontrak_tim.docx',
                'content' => "SURAT PERJANJIAN & KONTRAK KERJA ANGGOTA TIM PROYEK\n\nPihak Pertama (Project Manager) dan Pihak Kedua (Anggota Tim) menyepakati:\n1. Hak dan Kewajiban Pengerjaan Task\n2. Standar Kualitas & Deadline\n3. Kerahasiaan Source Code & Data Proyek\n4. Konsekuensi Keterlambatan",
            ],
            [
                'name' => 'Template Berita Acara Serah Terima (BAST)',
                'description' => 'Formulir resmi serah terima deliverables dan penyelesaian proyek kepada Product Owner (Dosen).',
                'type' => 'bast',
                'filename' => 'template_bast_penyelesaian.docx',
                'content' => "BERITA ACARA SERAH TERIMA (BAST) PEKERJAAN PROYEK\n\nPada hari ini, telah dilakukan serah terima hasil pekerjaan proyek:\n- Nama Proyek:\n- Pihak Pengembang (PM):\n- Pihak Pemilik Proyek (PO / Dosen):\n- Daftar Deliverables yang Diserahkan:\n  [ ] Source Code Repository\n  [ ] Dokumentasi Teknis & User Manual\n  [ ] Berita Acara Uji Fungsi (UAT)\n- Pernyataan Penyelesaian & Status Arsip",
            ],
        ];

        foreach ($templates as $tpl) {
            $path = 'templates/' . $tpl['filename'];
            Storage::disk('public')->put($path, $tpl['content']);

            DocumentTemplate::updateOrCreate(
                ['name' => $tpl['name']],
                [
                    'description' => $tpl['description'],
                    'type' => $tpl['type'],
                    'file_path' => $path,
                    'original_name' => $tpl['filename'],
                    'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'file_size' => strlen($tpl['content']),
                    'uploaded_by' => $adminId,
                    'is_active' => true,
                ]
            );
        }
    }
}

