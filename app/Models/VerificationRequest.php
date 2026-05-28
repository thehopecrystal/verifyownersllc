<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationRequest extends Model
{
    protected $fillable = [
        'asset_id', 'requested_by', 'reference', 'status', 'current_stage',
        'stage_order', 'assigned_to', 'notes', 'rejection_reason', 'fraud_score',
        'checklist', 'inspection_scheduled_at', 'submitted_at', 'reviewed_at',
        'approved_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'inspection_scheduled_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public static array $stages = [
        'document_submission' => ['label' => 'Document Submission', 'order' => 1],
        'document_review' => ['label' => 'Document Review', 'order' => 2],
        'field_inspection' => ['label' => 'Field Inspection', 'order' => 3],
        'government_verification' => ['label' => 'Government Verification', 'order' => 4],
        'final_approval' => ['label' => 'Final Approval', 'order' => 5],
    ];

    public static array $statuses = [
        'draft' => ['label' => 'Draft', 'color' => 'gray'],
        'pending' => ['label' => 'Pending', 'color' => 'yellow'],
        'in_review' => ['label' => 'In Review', 'color' => 'blue'],
        'inspection_scheduled' => ['label' => 'Inspection Scheduled', 'color' => 'purple'],
        'government_review' => ['label' => 'Government Review', 'color' => 'orange'],
        'approved' => ['label' => 'Approved', 'color' => 'green'],
        'rejected' => ['label' => 'Rejected', 'color' => 'red'],
    ];

    public function getStatusColorAttribute(): string
    {
        return self::$statuses[$this->status]['color'] ?? 'gray';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::$statuses[$this->status]['label'] ?? ucfirst($this->status);
    }

    public function getStageLabelAttribute(): string
    {
        return self::$stages[$this->current_stage]['label'] ?? ucfirst(str_replace('_', ' ', $this->current_stage));
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(VerificationStageLog::class);
    }

    public function inspectionSchedules(): HasMany
    {
        return $this->hasMany(InspectionSchedule::class);
    }
}
