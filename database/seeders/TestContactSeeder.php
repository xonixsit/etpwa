<?php

namespace Database\Seeders;

use App\Models\WaContact;
use App\Models\WaMessage;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TestContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create test contacts
        $contacts = [
            ['phone' => '15550000001', 'profile_name' => 'Jane Tester', 'wa_id' => '15550000001@s.whatsapp.net'],
            ['phone' => '18479043315', 'profile_name' => 'John Doe', 'wa_id' => '18479043315@s.whatsapp.net'],
            ['phone' => '13125550194', 'profile_name' => 'Alice Smith', 'wa_id' => '13125550194@s.whatsapp.net'],
            ['phone' => '14155550142', 'profile_name' => 'Bob Wilson', 'wa_id' => '14155550142@s.whatsapp.net'],
            ['phone' => '16465550188', 'profile_name' => 'Carol Brown', 'wa_id' => '16465550188@s.whatsapp.net'],
        ];

        foreach ($contacts as $contactData) {
            $contact = WaContact::firstOrCreate(
                ['phone' => $contactData['phone']],
                $contactData
            );
            
            // Create some test messages
            WaMessage::firstOrCreate(
                ['meta_id' => 'wamid.' . $contact->phone . '001'],
                [
                    'wa_contact_id' => $contact->id,
                    'direction' => WaMessage::IN,
                    'type' => 'text',
                    'body' => 'Hello, is this E Tax Planner?',
                    'status' => WaMessage::INCOMING,
                    'sent_at' => now()->subHours(1),
                    'raw' => ['source' => 'test_data'],
                ]
            );
            
            WaMessage::firstOrCreate(
                ['meta_id' => 'wamid.' . $contact->phone . '002'],
                [
                    'wa_contact_id' => $contact->id,
                    'direction' => WaMessage::OUT,
                    'type' => 'template',
                    'template_name' => 'etp_welcome_c',
                    'template_lang' => 'en',
                    'status' => WaMessage::SENT,
                    'sent_at' => now()->subHour(),
                    'raw' => ['source' => 'test_data'],
                ]
            );
        }

        $this->command->info('Created ' . count($contacts) . ' test contacts with messages');
    }
}
