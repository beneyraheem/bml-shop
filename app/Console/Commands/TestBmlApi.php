<?php

namespace App\Console\Commands;

use App\Services\BmlConnectService;
use Illuminate\Console\Command;

class TestBmlApi extends Command
{
    protected $signature = 'bml:test';

    protected $description = 'Test BML Connect API integration';

    public function handle(): void
    {
        $this->info('Testing BML Connect API...');
        $this->newLine();

        $bmlService = app(BmlConnectService::class);

        $this->info('Configuration:');
        $this->line('Base URL: '.config('services.bml.base_url'));
        $this->line('Client ID: '.config('services.bml.client_id'));
        $this->line('API Key: '.substr(config('services.bml.api_key'), 0, 20).'...');
        $this->newLine();

        try {
            $this->info('Creating test transaction...');

            $transaction = $bmlService->createTransaction(
                amount: 1000, // 10.00 MVR
                currency: 'MVR',
                localId: 'test-'.time(),
                customerReference: 'Test Transaction',
                provider: null // Let BML API determine the provider
            );

            $this->newLine();
            $this->info('✓ Transaction created successfully!');
            $this->newLine();

            $this->table(
                ['Field', 'Value'],
                [
                    ['ID', $transaction['id'] ?? 'N/A'],
                    ['State', $transaction['state'] ?? 'N/A'],
                    ['Amount', $transaction['amount'] ?? 'N/A'],
                    ['Currency', $transaction['currency'] ?? 'N/A'],
                    ['QR Code', isset($transaction['qrCode']['url']) ? 'Yes' : 'No'],
                ]
            );

            if (isset($transaction['qrCode']['url'])) {
                $this->newLine();
                $this->info('QR Code URL: '.$transaction['qrCode']['url']);
            }
        } catch (\Exception $e) {
            $this->error('✗ Failed to create transaction');
            $this->error($e->getMessage());
            $this->newLine();
            $this->line('Full error:');
            $this->line($e->getTraceAsString());
        }
    }
}
