<?php

namespace App\Domain\Transactions\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public static function defaultDefinitions(): array
    {
        return [
            ['name' => 'Food & Dining', 'slug' => 'food-dining', 'type' => 'expense', 'color' => '#f97316', 'icon' => 'utensils'],
            ['name' => 'Groceries / Bazar', 'slug' => 'groceries-bazar', 'type' => 'expense', 'color' => '#22c55e', 'icon' => 'shopping-bag'],
            ['name' => 'Transport', 'slug' => 'transport', 'type' => 'expense', 'color' => '#3b82f6', 'icon' => 'bus'],
            ['name' => 'Mobile & Internet', 'slug' => 'mobile-internet', 'type' => 'expense', 'color' => '#06b6d4', 'icon' => 'smartphone'],
            ['name' => 'Utilities', 'slug' => 'utilities', 'type' => 'expense', 'color' => '#eab308', 'icon' => 'zap'],
            ['name' => 'Rent & Housing', 'slug' => 'rent-housing', 'type' => 'expense', 'color' => '#8b5cf6', 'icon' => 'home'],
            ['name' => 'Health', 'slug' => 'health', 'type' => 'expense', 'color' => '#ef4444', 'icon' => 'heart'],
            ['name' => 'Shopping', 'slug' => 'shopping', 'type' => 'expense', 'color' => '#ec4899', 'icon' => 'tag'],
            ['name' => 'Other Expense', 'slug' => 'other-expense', 'type' => 'expense', 'color' => '#64748b', 'icon' => 'circle'],
            ['name' => 'Salary', 'slug' => 'salary', 'type' => 'income', 'color' => '#10b981', 'icon' => 'briefcase'],
            ['name' => 'Freelance', 'slug' => 'freelance', 'type' => 'income', 'color' => '#14b8a6', 'icon' => 'laptop'],
            ['name' => 'Business', 'slug' => 'business', 'type' => 'income', 'color' => '#0ea5e9', 'icon' => 'trending-up'],
            ['name' => 'Gift / Allowance', 'slug' => 'gift', 'type' => 'income', 'color' => '#a855f7', 'icon' => 'gift'],
            ['name' => 'Other Income', 'slug' => 'other-income', 'type' => 'income', 'color' => '#64748b', 'icon' => 'plus-circle'],
        ];
    }

    public function ensureDefaults(User $user): void
    {
        if (Category::where('user_id', $user->id)->exists()) {
            return;
        }

        $now = now();
        $rows = array_map(fn (array $def): array => [
            'user_id' => $user->id,
            'name' => $def['name'],
            'slug' => $def['slug'],
            'type' => $def['type'],
            'color' => $def['color'],
            'icon' => $def['icon'],
            'is_default' => true,
            'is_archived' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::defaultDefinitions());

        Category::insertOrIgnore($rows);
    }

    public function createCategory(User $user, array $data): Category
    {
        return DB::transaction(function () use ($user, $data): Category {
            $slug = $this->uniqueSlug($user->id, $data['type'], $data['name']);

            $category = Category::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'slug' => $slug,
                'type' => $data['type'],
                'color' => $data['color'] ?? '#10b981',
                'icon' => $data['icon'] ?? 'tag',
                'is_default' => false,
                'is_archived' => false,
            ]);

            $this->auditLogger->log($user, 'category', $category->id, 'created', [
                'type' => $category->type,
                'slug' => $category->slug,
            ]);

            return $category;
        });
    }

    public function updateCategory(User $user, Category $category, array $data): Category
    {
        return DB::transaction(function () use ($user, $category, $data): Category {
            $locked = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }

            $locked->fill([
                'name' => $data['name'],
                'color' => $data['color'] ?? $locked->color,
                'icon' => $data['icon'] ?? $locked->icon,
            ]);
            $locked->save();

            $this->auditLogger->log($user, 'category', $locked->id, 'updated');

            return $locked->refresh();
        });
    }

    public function setArchived(User $user, Category $category, bool $archived): Category
    {
        return DB::transaction(function () use ($user, $category, $archived): Category {
            $locked = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }

            $locked->is_archived = $archived;
            $locked->save();

            $this->auditLogger->log($user, 'category', $locked->id, $archived ? 'archived' : 'unarchived');

            return $locked->refresh();
        });
    }

    private function uniqueSlug(int $userId, string $type, string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (Category::where('user_id', $userId)->where('type', $type)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
