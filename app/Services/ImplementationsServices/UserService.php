<?php

namespace App\Services\ImplementationsServices;

use App\Models\User;
use App\Services\InterfacesServices\UserServiceInterface;

class UserService implements UserServiceInterface
{
    public function all()
    {
        return User::all();
    }

    public function find($id)
    {
        return User::findOrFail($id);
    }

    public function create(array $data)
    {
        return User::create($data);
    }

    public function update($id, array $data)
    {
        $user = User::findOrFail($id);
        $user->update($data);
        return $user;
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return true;
    }

    // Admin management
    public function ban($id, $reason = null)
    {
        $user = User::findOrFail($id);
        $user->banned = true;
        $user->ban_reason = $reason;
        $user->save();
        return $user;
    }

    public function unban($id)
    {
        $user = User::findOrFail($id);
        $user->banned = false;
        $user->ban_reason = null;
        $user->save();
        return $user;
    }

    public function verify($id)
    {
        $user = User::findOrFail($id);
        $user->verification_status = 'approved';
        $user->save();
        return $user;
    }

    public function unverify($id)
    {
        $user = User::findOrFail($id);
        $user->verification_status = 'not_requested';
        $user->save();
        return $user;
    }

    public function search(array $filters = [], $perPage = 15, $page = 1)
    {
        $query = User::query();
        if (isset($filters['banned'])) {
            $query->where('banned', $filters['banned']);
        }
        if (isset($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }
        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        if (isset($filters['email'])) {
            $query->where('email', 'like', '%'.$filters['email'].'%');
        }
        if (isset($filters['name'])) {
            $query->where('name', 'like', '%'.$filters['name'].'%');
        }
        return $query->paginate($perPage, ['*'], 'page', $page);
    }
} 