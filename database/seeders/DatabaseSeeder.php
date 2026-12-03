<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Primary Organization: Kopi Kita Franchise
        $org = Organization::firstOrCreate(
            ['slug' => 'kopi-kita'],
            [
                'name' => 'Kopi Kita Franchise',
                'status' => 'active',
            ]
        );

        // 2. Branches
        $branchSemarang = Branch::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'SMG'],
            [
                'name' => 'Cabang Semarang',
                'address' => 'Jl. Pandanaran No. 42, Semarang',
                'phone' => '024-8451122',
                'is_active' => true,
            ]
        );

        $branchSolo = Branch::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'SLO'],
            [
                'name' => 'Cabang Solo',
                'address' => 'Jl. Slamet Riyadi No. 110, Solo',
                'phone' => '0271-712345',
                'is_active' => true,
            ]
        );

        $branchBandung = Branch::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'BDG'],
            [
                'name' => 'Cabang Bandung',
                'address' => 'Jl. Riau No. 88, Bandung',
                'phone' => '022-4209876',
                'is_active' => true,
            ]
        );

        $branchJakarta = Branch::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'JKT'],
            [
                'name' => 'Cabang Jakarta',
                'address' => 'Jl. Senopati No. 15, Jakarta Selatan',
                'phone' => '021-5296001',
                'is_active' => true,
            ]
        );

        // 3. Users for Kopi Kita
        $password = Hash::make('password');

        $owner = User::firstOrCreate(
            ['email' => 'owner@kopikita.id'],
            [
                'organization_id' => $org->id,
                'branch_id' => null,
                'name' => 'Andi Rahman',
                'password' => $password,
                'role' => 'owner',
                'phone' => '0811-1234-5678',
                'is_active' => true,
            ]
        );

        $mgrSemarang = User::firstOrCreate(
            ['email' => 'manager.semarang@kopikita.id'],
            [
                'organization_id' => $org->id,
                'branch_id' => $branchSemarang->id,
                'name' => 'Siti Rahayu',
                'password' => $password,
                'role' => 'branch_manager',
                'phone' => '0812-2233-4455',
                'is_active' => true,
            ]
        );

        $mgrSolo = User::firstOrCreate(
            ['email' => 'manager.solo@kopikita.id'],
            [
                'organization_id' => $org->id,
                'branch_id' => $branchSolo->id,
                'name' => 'Budi Santoso',
                'password' => $password,
                'role' => 'branch_manager',
                'phone' => '0812-3344-5566',
                'is_active' => true,
            ]
        );

        $agentSemarang = User::firstOrCreate(
            ['email' => 'agent.semarang@kopikita.id'],
            [
                'organization_id' => $org->id,
                'branch_id' => $branchSemarang->id,
                'name' => 'Dimas Pratama',
                'password' => $password,
                'role' => 'agent',
                'phone' => '0813-4455-6677',
                'is_active' => true,
            ]
        );

        $agentSolo = User::firstOrCreate(
            ['email' => 'agent.solo@kopikita.id'],
            [
                'organization_id' => $org->id,
                'branch_id' => $branchSolo->id,
                'name' => 'Salsa Fitri',
                'password' => $password,
                'role' => 'agent',
                'phone' => '0813-5566-7788',
                'is_active' => true,
            ]
        );

        // 4. Secondary Organization for Tenant Isolation
        $org2 = Organization::firstOrCreate(
            ['slug' => 'roti-enak'],
            [
                'name' => 'Roti Enak Nusantara',
                'status' => 'active',
            ]
        );

        $branchSurabaya = Branch::firstOrCreate(
            ['organization_id' => $org2->id, 'code' => 'SBY'],
            [
                'name' => 'Cabang Surabaya',
                'address' => 'Jl. Tunjungan No. 12, Surabaya',
                'phone' => '031-5312345',
                'is_active' => true,
            ]
        );

        $ownerOrg2 = User::firstOrCreate(
            ['email' => 'owner@rotienak.id'],
            [
                'organization_id' => $org2->id,
                'branch_id' => null,
                'name' => 'Dewi Lestari',
                'password' => $password,
                'role' => 'owner',
                'phone' => '0811-9988-7766',
                'is_active' => true,
            ]
        );

        // 5. Channels for Kopi Kita
        $chWa = Channel::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'WhatsApp CS (Simulasi)'],
            [
                'type' => 'whatsapp',
                'connection_mode' => 'simulation',
                'is_active' => true,
            ]
        );

        $chIg = Channel::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Instagram Direct (Simulasi)'],
            [
                'type' => 'instagram',
                'connection_mode' => 'simulation',
                'is_active' => true,
            ]
        );

        $chWeb = Channel::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Web Chat Outlet'],
            [
                'type' => 'website',
                'connection_mode' => 'simulation',
                'is_active' => true,
            ]
        );

        $chDemo = Channel::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Demo Form Intake'],
            [
                'type' => 'demo',
                'connection_mode' => 'simulation',
                'is_active' => true,
            ]
        );

        // Channel for Org2
        $chOrg2 = Channel::firstOrCreate(
            ['organization_id' => $org2->id, 'name' => 'WhatsApp Roti Enak (Simulasi)'],
            [
                'type' => 'whatsapp',
                'connection_mode' => 'simulation',
                'is_active' => true,
            ]
        );

        // 6. Contacts for Kopi Kita
        $c1 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '081234567890'],
            ['name' => 'Rani Putri', 'email' => 'rani.putri@example.com', 'notes' => 'Pelanggan setia Kopi Susu Aren']
        );

        $c2 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '081398765432'],
            ['name' => 'Bagas Saputra', 'email' => 'bagas.saputra@example.com', 'notes' => 'Sering tanya promo mingguan']
        );

        $c3 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '085711223344'],
            ['name' => 'Dina Nuraini', 'email' => 'dina.nuraini@example.com', 'notes' => 'Menanyakan invoice katering']
        );

        $c4 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '087855443322'],
            ['name' => 'Fajar Setiawan', 'email' => 'fajar.setiawan@example.com', 'notes' => 'Reservasi meeting room']
        );

        $c5 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '082166778899'],
            ['name' => 'Maya Indah', 'email' => 'maya.indah@example.com', 'notes' => 'Komplain pesanan tertunda']
        );

        $c6 = Contact::firstOrCreate(
            ['organization_id' => $org->id, 'phone' => '081900112233'],
            ['name' => 'Hendra Wijaya', 'email' => 'hendra.wijaya@example.com', 'notes' => 'Tanya peluang kemitraan franchise']
        );

        // Contact for Org2
        $cOrg2 = Contact::firstOrCreate(
            ['organization_id' => $org2->id, 'phone' => '081299998888'],
            ['name' => 'Budi Roti', 'email' => 'budi.roti@example.com', 'notes' => 'Pelanggan Roti Enak']
        );

        // 7. Conversations & Messages for Kopi Kita

        // Conv 1: Rani Putri - Urgent, Open, Semarang, Assigned to Dimas
        $conv1 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c1->id, 'subject' => 'Pesanan belum sampai di Pandanaran'],
            [
                'branch_id' => $branchSemarang->id,
                'channel_id' => $chWa->id,
                'assigned_to' => $agentSemarang->id,
                'status' => 'open',
                'priority' => 'urgent',
                'last_message_at' => now()->subMinutes(18),
                'first_response_at' => now()->subMinutes(12),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv1->id, 'body' => 'Halo min, pesanan atas nama Rani lewat kurir belum sampai sudah 45 menit padahal dekat.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(18),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv1->id, 'body' => 'Halo Kak Rani, mohon maaf atas ketidaknyamanannya. Kami segera hubungi driver dan tim barista cabang Pandanaran.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'agent',
                'sender_user_id' => $agentSemarang->id,
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(12),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv1->id, 'body' => 'Catatan: Driver terjebak hujan lebat di Simpang Lima. Sedang diinstruksikan berteduh sejenak.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'internal_note',
                'sender_user_id' => $agentSemarang->id,
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(10),
            ]
        );

        // Conv 2: Bagas Saputra - Normal, Open, Solo, Unassigned
        $conv2 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c2->id, 'subject' => 'Info promo bundling minggu ini'],
            [
                'branch_id' => $branchSolo->id,
                'channel_id' => $chIg->id,
                'assigned_to' => null,
                'status' => 'open',
                'priority' => 'normal',
                'last_message_at' => now()->subMinutes(24),
                'first_response_at' => null,
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv2->id, 'body' => 'Siang kak, mau tanya apakah promo Beli 2 Gratis 1 berlaku untuk Cabang Solo Slamet Riyadi?'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(24),
            ]
        );

        // Conv 3: Dina Nuraini - High, Pending, Jakarta, Assigned to Dimas
        $conv3 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c3->id, 'subject' => 'Revisi invoice katering kantor Senopati'],
            [
                'branch_id' => $branchJakarta->id,
                'channel_id' => $chWeb->id,
                'assigned_to' => $owner->id,
                'status' => 'pending',
                'priority' => 'high',
                'last_message_at' => now()->subMinutes(42),
                'first_response_at' => now()->subMinutes(30),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv3->id, 'body' => 'Selamat siang, mohon bantuan untuk nomor NPWP di invoice pesanan kemarin diganti menjadi PT Nusantara Abadi.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(42),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv3->id, 'body' => 'Baik Bu Dina, permintaan revisi sedang diproses oleh finance pusat. Estimasi faktur pajak keluar sore ini.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'agent',
                'sender_user_id' => $owner->id,
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(30),
            ]
        );

        // Conv 4: Fajar Setiawan - High, Open, Bandung, Unassigned
        $conv4 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c4->id, 'subject' => 'Reservasi meeting room untuk 12 orang'],
            [
                'branch_id' => $branchBandung->id,
                'channel_id' => $chWa->id,
                'assigned_to' => null,
                'status' => 'open',
                'priority' => 'high',
                'last_message_at' => now()->subHours(2),
                'first_response_at' => null,
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv4->id, 'body' => 'Halo, apakah Cabang Bandung Riau menyediakan area meeting privat untuk besok jam 14.00?'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subHours(2),
            ]
        );

        // Conv 5: Maya Indah - Urgent, Resolved, Semarang, Assigned to Dimas
        $conv5 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c5->id, 'subject' => 'Komplain kemasan bocor saat pengantaran'],
            [
                'branch_id' => $branchSemarang->id,
                'channel_id' => $chWa->id,
                'assigned_to' => $agentSemarang->id,
                'status' => 'resolved',
                'priority' => 'urgent',
                'last_message_at' => now()->subHours(3),
                'first_response_at' => now()->subHours(3)->addMinutes(5),
                'resolved_at' => now()->subHours(1),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv5->id, 'body' => 'Min, tutup cup es kopi bocor dan tumpah di plastik bag.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subHours(3),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv5->id, 'body' => 'Mohon maaf Bu Maya, kami segera kirimkan minuman pengganti gratis beserta voucher diskon 50% untuk kunjungan berikutnya.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'agent',
                'sender_user_id' => $agentSemarang->id,
                'message_type' => 'text',
                'sent_at' => now()->subHours(3)->addMinutes(5),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv5->id, 'body' => 'Terima kasih atas respons cepatnya! Minuman pengganti sudah sampai dengan aman.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subHours(1)->subMinutes(5),
            ]
        );

        // Conv 6: Hendra Wijaya - Low, Resolved, Semarang, Assigned to Mgr Semarang
        $conv6 = Conversation::updateOrCreate(
            ['organization_id' => $org->id, 'contact_id' => $c6->id, 'subject' => 'Pertanyaan paket kemitraan franchise'],
            [
                'branch_id' => $branchSemarang->id,
                'channel_id' => $chDemo->id,
                'assigned_to' => $mgrSemarang->id,
                'status' => 'resolved',
                'priority' => 'low',
                'last_message_at' => now()->subDays(1),
                'first_response_at' => now()->subDays(1)->addMinutes(25),
                'resolved_at' => now()->subDays(1)->addHours(2),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv6->id, 'body' => 'Bisa minta proposal kemitraan outlet Kopi Kita? Lokasi yang kami siapkan ada di Kota Kudus.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subDays(1),
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv6->id, 'body' => 'Halo Pak Hendra, proposal dan simulasi ROI sudah kami kirimkan ke email Bapak. Tim ekspansi kami akan menghubungi lebih lanjut.'],
            [
                'organization_id' => $org->id,
                'sender_type' => 'agent',
                'sender_user_id' => $mgrSemarang->id,
                'message_type' => 'text',
                'sent_at' => now()->subDays(1)->addMinutes(25),
            ]
        );

        // Conversation for Org 2 (to verify isolation)
        $convOrg2 = Conversation::updateOrCreate(
            ['organization_id' => $org2->id, 'contact_id' => $cOrg2->id, 'subject' => 'Pemesanan roti tawar gandum 50 pack'],
            [
                'branch_id' => $branchSurabaya->id,
                'channel_id' => $chOrg2->id,
                'assigned_to' => $ownerOrg2->id,
                'status' => 'open',
                'priority' => 'normal',
                'last_message_at' => now()->subMinutes(10),
                'first_response_at' => null,
            ]
        );
        Message::firstOrCreate(
            ['conversation_id' => $convOrg2->id, 'body' => 'Halo Roti Enak Surabaya, ready roti gandum untuk katering besok pagi?'],
            [
                'organization_id' => $org2->id,
                'sender_type' => 'customer',
                'message_type' => 'text',
                'sent_at' => now()->subMinutes(10),
            ]
        );

        // Initial Audit Logs
        AuditLog::record(
            $org->id,
            $owner->id,
            'Branch',
            $branchSemarang->id,
            'branch_created',
            ['name' => 'Cabang Semarang', 'code' => 'SMG']
        );
        AuditLog::record(
            $org->id,
            $mgrSemarang->id,
            'Conversation',
            $conv1->id,
            'assigned_agent',
            ['assigned_to' => $agentSemarang->id, 'agent_name' => 'Dimas Pratama']
        );
        AuditLog::record(
            $org->id,
            $agentSemarang->id,
            'Conversation',
            $conv5->id,
            'status_updated',
            ['status' => 'resolved']
        );
    }
}
