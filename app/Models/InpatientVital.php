<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InpatientVital extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'recorded_by',
        'temperature',
        'systolic_bp',
        'diastolic_bp',
        'pulse_rate',
        'respiratory_rate',
        'spo2',
        'pain_score',
        'nurse_notes',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Compute a NEWS2-aligned Early Warning Score for bedside triage & escalation.
     *
     * @return array{score: int, level: string, label: string, flags: list<string>, badge: string}
     */
    public function earlyWarning(): array
    {
        $score = 0;
        $flags = [];

        if ($this->respiratory_rate !== null) {
            $rr = (int) $this->respiratory_rate;
            if ($rr <= 8 || $rr >= 25) {
                $score += 3;
                $flags[] = "RR {$rr}/min";
            } elseif ($rr >= 21) {
                $score += 2;
                $flags[] = "Tachypnoea ({$rr}/min)";
            } elseif ($rr <= 11) {
                $score += 1;
            }
        }

        if ($this->spo2 !== null) {
            $spo2 = (int) $this->spo2;
            if ($spo2 <= 91) {
                $score += 3;
                $flags[] = "SpO2 {$spo2}%";
            } elseif ($spo2 <= 93) {
                $score += 2;
                $flags[] = "Low SpO2 ({$spo2}%)";
            } elseif ($spo2 <= 95) {
                $score += 1;
            }
        }

        if ($this->systolic_bp !== null) {
            $sbp = (int) $this->systolic_bp;
            if ($sbp <= 90 || $sbp >= 220) {
                $score += 3;
                $flags[] = $sbp <= 90 ? "Hypotension ({$sbp})" : "Severe HTN ({$sbp})";
            } elseif ($sbp <= 100) {
                $score += 2;
                $flags[] = "Low BP ({$sbp})";
            } elseif ($sbp <= 110) {
                $score += 1;
            }
        }

        if ($this->pulse_rate !== null) {
            $hr = (int) $this->pulse_rate;
            if ($hr <= 40 || $hr >= 131) {
                $score += 3;
                $flags[] = "HR {$hr} bpm";
            } elseif ($hr >= 111) {
                $score += 2;
                $flags[] = "Tachycardia ({$hr})";
            } elseif ($hr <= 50 || $hr >= 91) {
                $score += 1;
            }
        }

        if ($this->temperature !== null) {
            $temp = (float) $this->temperature;
            if ($temp <= 35.0) {
                $score += 3;
                $flags[] = "Hypothermia ({$temp}°C)";
            } elseif ($temp >= 39.1) {
                $score += 2;
                $flags[] = "High Pyrexia ({$temp}°C)";
            } elseif ($temp <= 36.0 || $temp >= 38.1) {
                $score += 1;
                if ($temp >= 38.0) {
                    $flags[] = "Pyrexia ({$temp}°C)";
                }
            }
        }

        if ($score >= 7) {
            return [
                'score' => $score,
                'level' => 'high',
                'label' => 'Urgent Review (MO STAT)',
                'flags' => $flags,
                'badge' => 'bg-[#FFEBEE] text-[#C62828] border-[#FFCDD2] dark:bg-red-950/70 dark:text-red-200 dark:border-red-700',
            ];
        }

        if ($score >= 5) {
            return [
                'score' => $score,
                'level' => 'medium',
                'label' => 'Escalate to Doctor',
                'flags' => $flags,
                'badge' => 'bg-[#FFF8E1] text-[#B26A00] border-[#FFE082] dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-700',
            ];
        }

        if ($score >= 1) {
            return [
                'score' => $score,
                'level' => 'low',
                'label' => 'Routine Monitoring',
                'flags' => $flags,
                'badge' => 'bg-[#E3F2FD] text-[#1565C0] border-[#BBDEFB] dark:bg-blue-950/60 dark:text-blue-200 dark:border-blue-800',
            ];
        }

        return [
            'score' => 0,
            'level' => 'normal',
            'label' => 'Stable',
            'flags' => [],
            'badge' => 'bg-[#E8F5E9] text-[#2E7D32] border-[#C8E6C9] dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
        ];
    }
}
