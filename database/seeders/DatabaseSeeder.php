<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Pass;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ImagePreparer;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo data for the BantayPass Pass Desk.
 *
 * Sales are not inserted directly. They are replayed through the real
 * SaleService at simulated times (Carbon::setTestNow), so every sale has a
 * genuine Ed25519-signed pass, stock is decreased the normal way, and the
 * audit log forms a valid hash chain.
 *
 * Demo sign-ins:
 *   admin / BantayAdmin2026   (Property Manager)
 *   guard / BantayGuard2026   (Security Guard)
 */
class DatabaseSeeder extends Seeder
{
    public function run(ImagePreparer $images, SaleService $sales, AuditLogger $audit): void
    {
        if (User::query()->exists()) {
            $this->command?->warn('Demo data already exists, so seeding was skipped. To start over: php artisan migrate:fresh --seed');

            return;
        }

        $assets = database_path('seeders/assets');
        $avatar = config('bantaypass.images.avatar');
        $tile = config('bantaypass.images.product');

        Carbon::setTestNow(now()->subDays(8)->setTime(7, 30));

        // Staff -------------------------------------------------------------
        $admin = User::create([
            'username' => 'admin', 'full_name' => 'Maria Santos', 'role' => User::ROLE_ADMIN,
            'password' => 'BantayAdmin2026',
            'avatar' => $images->storeFromPath("{$assets}/avatar-maria.jpg", 'avatars', $avatar['width'], $avatar['height']),
        ]);
        $guard = User::create([
            'username' => 'guard', 'full_name' => 'Jose Ramirez', 'role' => User::ROLE_GUARD,
            'password' => 'BantayGuard2026',
            'avatar' => $images->storeFromPath("{$assets}/avatar-jose.jpg", 'avatars', $avatar['width'], $avatar['height']),
        ]);
        $nightGuard = User::create([
            'username' => 'ana.delacruz', 'full_name' => 'Ana Dela Cruz', 'role' => User::ROLE_GUARD,
            'password' => 'BantayGuard2026',
            'avatar' => $images->storeFromPath("{$assets}/avatar-ana.jpg", 'avatars', $avatar['width'], $avatar['height']),
        ]);
        foreach ([$admin, $guard, $nightGuard] as $user) {
            $audit->record('user.created', $user, ['username' => $user->username, 'role' => $user->role, 'by' => 'seeder'], $admin);
        }

        // Pass types (products) -----------------------------------------------
        $catalog = [
            'guest' => ['Guest Day Pass', 50, 60, 12, 'guest-day'],
            'overnight' => ['Overnight Guest Pass', 150, 16, 24, 'overnight'],
            'parking' => ['Visitor Parking (4 hours)', 60, 20, 4, 'parking'],
            'delivery' => ['Delivery Rider Pass', 20, 40, 1, 'delivery'],
            'contractor' => ['Contractor Work Permit', 300, 10, 10, 'contractor'],
            'pool' => ['Pool Guest Pass', 120, 15, 6, 'pool'],
            'event' => ['Event Hall Guest Pass', 200, 5, 8, 'event-hall'],
            'helper' => ['Household Helper Monthly Pass', 500, 2, 720, 'helper'],
        ];
        $products = [];
        foreach ($catalog as $key => [$name, $price, $stock, $hours, $image]) {
            $products[$key] = Product::create([
                'name' => $name, 'price' => $price, 'stock_quantity' => $stock, 'validity_hours' => $hours,
                'image' => $images->storeFromPath("{$assets}/{$image}.jpg", 'products', $tile['width'], $tile['height']),
            ]);
            $audit->record('product.created', $products[$key], ['name' => $name, 'price' => $price, 'stock' => $stock], $admin);
        }

        // Visitors (customers) — fictional people -------------------------------
        $people = [
            ['Liza Mercado', 'liza.mercado@example.com', '09171234501'],
            ['Ramon Bautista', 'ramon.bautista@example.com', '09181234502'],
            ['Grace Tan', 'grace.tan@example.com', '09191234503'],
            ['Mark Anthony Reyes', 'markanthony.reyes@example.com', '09201234504'],
            ['Jenny Lim', 'jenny.lim@example.com', null],
            ['Paolo Garcia', 'paolo.garcia@example.com', '09271234506'],
            ['Carmela Aquino', 'carmela.aquino@example.com', '09281234507'],
            ['Dennis Navarro', 'dennis.navarro@example.com', '09391234508'],
            ['Bea Castillo', 'bea.castillo@example.com', '09451234509'],
            ['Miguel Torres', 'miguel.torres@example.com', '09561234510'],
        ];
        $customers = [];
        foreach ($people as $i => [$name, $email, $phone]) {
            Carbon::setTestNow(Carbon::now()->addMinutes(7));
            $customers[$i] = Customer::create(['full_name' => $name, 'email' => $email, 'phone' => $phone]);
            $audit->record('customer.created', $customers[$i], ['name' => $name], $i % 2 ? $guard : $admin);
        }

        // A week of sales: [days ago, time or minutes-ago, product, visitor index|null, qty, outcome, staff]
        $plan = [
            [6, '08:15', 'helper', 6, 1, 'out:540', $admin],
            [6, '09:40', 'guest', 0, 2, 'out:180', $guard],
            [6, '13:05', 'delivery', null, 1, 'out:12', $guard],
            [5, '10:20', 'contractor', 7, 2, 'out:420', $guard],
            [5, '15:45', 'parking', 1, 1, 'out:200', $guard],
            [5, '19:30', 'overnight', 2, 2, 'out:900', $nightGuard],
            [4, '11:10', 'pool', 3, 3, 'out:240', $guard],
            [4, '14:00', 'event', 4, 2, 'out:300', $admin],
            [3, '09:05', 'guest', 5, 1, 'out:150', $guard],
            [3, '12:30', 'delivery', null, 1, 'out:8', $guard],
            [3, '17:20', 'parking', 8, 1, 'revoke', $guard],
            [2, '10:00', 'contractor', 7, 1, 'out:480', $guard],
            [2, '16:10', 'guest', 9, 4, 'out:210', $nightGuard],
            [1, '08:45', 'helper', 6, 1, 'out:510', $admin],
            [1, '13:35', 'pool', 0, 2, 'out:180', $guard],
            [1, '18:50', 'event', 3, 1, 'out:240', $guard],
            [0, -235, 'guest', 2, 2, 'in', $guard],
            [0, -170, 'delivery', null, 1, 'out:9', $guard],
            [0, -120, 'contractor', 7, 1, 'in', $guard],
            [0, -75, 'parking', 1, 1, 'in', $guard],
            [0, -40, 'guest', 4, 1, 'active', $guard],
            [0, -15, 'overnight', 9, 2, 'active', $admin],
        ];

        $events = [];
        foreach ($plan as $n => [$daysAgo, $when, $productKey, $visitor, $qty, $outcome, $staff]) {
            // Today's sales are placed minutes before the real time; earlier days at fixed times.
            $at = is_int($when)
                ? $this->realNow()->addMinutes($when)->startOfMinute()
                : $this->realNow()->startOfDay()->subDays($daysAgo)->setTimeFromTimeString($when);
            $events[] = [$at, 'sale', $n];

            if ($outcome !== 'active') {
                $events[] = [$at->copy()->addMinutes(4), $outcome === 'revoke' ? 'revoke' : 'in', $n];
            }
            if (str_starts_with($outcome, 'out:')) {
                $events[] = [$at->copy()->addMinutes(4 + (int) substr($outcome, 4)), 'out', $n];
            }
        }
        usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

        $passes = [];
        foreach ($events as [$at, $type, $n]) {
            [, , $productKey, $visitor, $qty, , $staff] = $plan[$n];
            Carbon::setTestNow($at);

            if ($type === 'sale') {
                $sale = $sales->record($products[$productKey]->id, $visitor === null ? null : $customers[$visitor]->id, $qty, $staff);
                $passes[$n] = $sale->pass;

                continue;
            }

            $pass = $passes[$n]->refresh();

            match ($type) {
                'in' => $pass->update(['status' => Pass::CHECKED_IN, 'checked_in_at' => $at, 'checked_in_by' => $staff->id, 'verification_method' => 'id_sighted']),
                'out' => $pass->update(['status' => Pass::CHECKED_OUT, 'checked_out_at' => $at, 'checked_out_by' => $staff->id]),
                'revoke' => $pass->update(['status' => Pass::REVOKED, 'revoked_at' => $at, 'revoked_by' => $staff->id, 'revoke_reason' => 'Resident cancelled the visit']),
            };

            $action = ['in' => 'pass.checked_in', 'out' => 'pass.checked_out', 'revoke' => 'pass.revoked'][$type];
            $audit->record($action, $pass, $type === 'in' ? ['method' => 'id_sighted', 'admits' => $pass->admits] : [], $staff);
        }

        Carbon::setTestNow();

        $this->command?->info('Seeded: 3 staff, '.count($products).' pass types, '.count($customers).' visitors, '.count($plan).' sales.');
        $this->command?->info('Sign in with admin / BantayAdmin2026 or guard / BantayGuard2026');
    }

    /**
     * The real clock, ignoring any simulated time.
     */
    private function realNow(): Carbon
    {
        $test = Carbon::getTestNow();
        Carbon::setTestNow();
        $now = Carbon::now();
        Carbon::setTestNow($test);

        return $now;
    }
}
