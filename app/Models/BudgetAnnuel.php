<?php

namespace App\Models;

use App\Support\ExerciceBudget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BudgetAnnuel extends Model
{
    protected $table = 'budget_annuels';

    protected $fillable = ['annee', 'montant'];

    protected $casts = [
        'montant' => 'decimal:2',
        'annee' => 'integer',
    ];

    public function libelle(): string
    {
        return ExerciceBudget::libelle((int) $this->annee);
    }

    public function periode(): string
    {
        return ExerciceBudget::periode((int) $this->annee);
    }

    public function mensuels(): Builder
    {
        return ExerciceBudget::contraindre(Budget::query(), (int) $this->annee);
    }

    public function montantAlloue(): float
    {
        return (float) $this->mensuels()->sum('montant');
    }

    public function montantRestant(): float
    {
        return max(0, (float) $this->montant - $this->montantAlloue());
    }

    public function pourcentageAlloue(): int
    {
        if ((float) $this->montant <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->montantAlloue() / (float) $this->montant) * 100));
    }
}
