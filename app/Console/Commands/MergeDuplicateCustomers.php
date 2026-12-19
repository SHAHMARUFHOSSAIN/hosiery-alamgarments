<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\CustomerMergeService;
use Illuminate\Console\Command;

class MergeDuplicateCustomers extends Command
{
    protected $signature = 'customers:merge-duplicates {--user= : Only merge duplicates for one user id} {--dry-run : Show duplicate groups without merging}';

    protected $description = 'Merge duplicate customers that share the same name and mobile number';

    public function handle(CustomerMergeService $merger): int
    {
        $ownerId = $this->option('user') ? (int) $this->option('user') : null;

        $groups = Customer::query()
            ->selectRaw('created_by, name_key, mobile_key, COUNT(*) as customers_count, GROUP_CONCAT(id ORDER BY id) as ids')
            ->when($ownerId, fn ($q) => $q->where('created_by', $ownerId))
            ->whereNotNull('name_key')
            ->where('name_key', '!=', '')
            ->whereNotNull('mobile_key')
            ->where('mobile_key', '!=', '')
            ->groupBy('created_by', 'name_key', 'mobile_key')
            ->havingRaw('COUNT(*) > 1')
            ->orderByDesc('customers_count')
            ->get();

        if ($groups->isEmpty()) {
            $this->info('No duplicate customers found.');
            return self::SUCCESS;
        }

        $this->info('Duplicate groups found: ' . $groups->count());
        $this->table(
            ['User', 'Name key', 'Mobile', 'Count', 'IDs'],
            $groups->map(fn ($g) => [$g->created_by, $g->name_key, $g->mobile_key, $g->customers_count, $g->ids])
        );

        if ($this->option('dry-run')) {
            $this->warn('Dry run only. No changes made.');
            return self::SUCCESS;
        }

        $result = $merger->mergeAllDuplicates($ownerId);
        $this->info("Merged groups: {$result['groups']}, merged customers: {$result['merged']}, deleted duplicates: {$result['deleted']}");

        return self::SUCCESS;
    }
}
