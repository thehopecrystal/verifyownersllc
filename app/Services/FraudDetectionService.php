<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Document;
use App\Models\FraudAlert;
use App\Models\OwnershipTransferRequest;

class FraudDetectionService
{
    /**
     * Analyze an asset for fraud indicators after creation.
     */
    public function analyzeAsset(Asset $asset): void
    {
        $this->checkDuplicateDocuments($asset);
        $this->checkSuspiciousActivity($asset);
    }

    /**
     * Analyze a transfer request for rapid transfer fraud.
     */
    public function analyzeTransfer(OwnershipTransferRequest $transfer): void
    {
        $this->checkRapidTransfers($transfer);
    }

    // ─── Private checks ────────────────────────────────────────────────────────

    /**
     * Check if any document attached to this asset has a hash that matches
     * a document on a DIFFERENT asset.
     */
    private function checkDuplicateDocuments(Asset $asset): void
    {
        $documents = Document::where('documentable_type', Asset::class)
            ->where('documentable_id', $asset->id)
            ->whereNotNull('hash')
            ->get();

        foreach ($documents as $document) {
            $duplicate = Document::where('documentable_type', Asset::class)
                ->where('documentable_id', '!=', $asset->id)
                ->where('hash', $document->hash)
                ->first();

            if ($duplicate) {
                FraudAlert::create([
                    'user_id'     => $asset->user_id,
                    'asset_id'    => $asset->id,
                    'alert_type'  => 'duplicate_document',
                    'severity'    => 'high',
                    'description' => "Document \"{$document->name}\" has an identical file hash to a document on asset #{$duplicate->documentable_id}.",
                    'evidence'    => [
                        'document_id'           => $document->id,
                        'document_name'         => $document->name,
                        'hash'                  => $document->hash,
                        'duplicate_document_id' => $duplicate->id,
                        'duplicate_asset_id'    => $duplicate->documentable_id,
                    ],
                ]);
            }
        }
    }

    /**
     * Flag if a user has registered more than 5 assets within the last 24 hours.
     */
    private function checkSuspiciousActivity(Asset $asset): void
    {
        $recentCount = Asset::where('user_id', $asset->user_id)
            ->where('created_at', '>=', now()->subHours(24))
            ->count();

        if ($recentCount > 5) {
            // Only create one alert per user per 24h window (avoid spam)
            $alreadyFlagged = FraudAlert::where('user_id', $asset->user_id)
                ->where('alert_type', 'suspicious_activity')
                ->where('created_at', '>=', now()->subHours(24))
                ->exists();

            if (!$alreadyFlagged) {
                FraudAlert::create([
                    'user_id'     => $asset->user_id,
                    'asset_id'    => $asset->id,
                    'alert_type'  => 'suspicious_activity',
                    'severity'    => 'medium',
                    'description' => "User has registered {$recentCount} assets in the last 24 hours, exceeding the threshold of 5.",
                    'evidence'    => [
                        'asset_count_24h' => $recentCount,
                        'threshold'       => 5,
                        'latest_asset_id' => $asset->id,
                    ],
                ]);
            }
        }
    }

    /**
     * Flag if the same asset has had more than 3 transfers in the last 30 days.
     */
    private function checkRapidTransfers(OwnershipTransferRequest $transfer): void
    {
        $recentTransfers = OwnershipTransferRequest::where('asset_id', $transfer->asset_id)
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        if ($recentTransfers > 3) {
            $asset = $transfer->asset;

            FraudAlert::create([
                'user_id'     => $transfer->current_owner_id,
                'asset_id'    => $transfer->asset_id,
                'alert_type'  => 'rapid_transfers',
                'severity'    => 'high',
                'description' => "Asset #{$transfer->asset_id} has had {$recentTransfers} transfer requests in the last 30 days, exceeding the threshold of 3.",
                'evidence'    => [
                    'transfer_count_30d'  => $recentTransfers,
                    'threshold'           => 3,
                    'latest_transfer_id'  => $transfer->id,
                    'asset_number'        => $asset?->asset_number,
                ],
            ]);
        }
    }
}
