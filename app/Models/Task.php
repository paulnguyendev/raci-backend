<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'responsible_id',
        'consulted_id',
        'accountable_id',
        'accountable_contact_id',
        'created_by',
        'estimated_effort',
        'depends_on',
        'acceptance_criteria',
        'informed_user_ids',
        'approval_proof',
        'attachments',
        'start_date',
        'due_date',
        'completed_at',
        'mentor_review_pending',
        'mentor_comment',
        'client_feedback',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'string',
        'priority' => 'string',
        'estimated_effort' => 'integer',
        'depends_on' => 'array',
        'acceptance_criteria' => 'string',
        'informed_user_ids' => 'array',
        'approval_proof' => 'array',
        'attachments' => 'array',
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'date',
        'mentor_review_pending' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who is responsible for this task (developer)
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    /**
     * Get the user who is consulted for this task (mentor)
     */
    public function consulted(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consulted_id');
    }

    /**
     * Get the user who is accountable for this task (approver)
     */
    public function accountable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accountable_id');
    }

    /**
     * Get the user who created this task
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the contact who is accountable for this task (external approver)
     */
    public function accountableContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'accountable_contact_id');
    }

    /**
     * Get all comments for this task
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * Get all activity logs for this task
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(TaskActivityLog::class);
    }

    /**
     * Get informed users (users who should be notified about this task)
     */
    public function informedUsers()
    {
        if (!$this->informed_user_ids || empty($this->informed_user_ids)) {
            return collect([]);
        }

        return User::whereIn('id', $this->informed_user_ids)
            ->select('id', 'full_name', 'email', 'avatar_url')
            ->get();
    }
}
