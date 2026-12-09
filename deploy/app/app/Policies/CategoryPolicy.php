<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function view(User $authUser, Category $category): bool
    {
        return $authUser->id === $category->user_id;
    }

    public function update(User $authUser, Category $category): bool
    {
        return $authUser->id === $category->user_id;
    }

    public function delete(User $authUser, Category $category): bool
    {
        return $authUser->id === $category->user_id;
    }
}
