<?php

namespace App\Providers;

use App\Models\CaseTip;
use App\Models\HelperPointTransaction;
use Illuminate\Support\ServiceProvider;

// F10 (Member 2): gives helper points when a tip is marked useful in F17,
// without changing Member 4's CaseTip code.
class HelperPointsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        CaseTip::updated(function (CaseTip $tip) {
            if ($tip->wasChanged('status') && $tip->status === 'useful') {
                HelperPointTransaction::forUsefulTip($tip);
            }
        });
    }
}
