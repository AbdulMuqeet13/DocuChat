<?php

namespace App\Actions\Widget;

use App\Models\Workspace;

class UpdateAllowedDomains
{
    /**
     * @param  list<string>  $domains  Already normalized hostnames.
     */
    public function handle(Workspace $workspace, array $domains): void
    {
        $workspace->update(['allowed_domains' => array_values(array_unique($domains))]);
    }
}
