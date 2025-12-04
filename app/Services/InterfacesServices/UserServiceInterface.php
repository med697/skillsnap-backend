<?php

namespace App\Services\InterfacesServices;

interface UserServiceInterface
{
    public function all();
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    // Admin management
    public function ban($id, $reason = null);
    public function unban($id);
    public function verify($id);
    public function unverify($id);
    public function search(array $filters = [], $perPage = 15, $page = 1);
} 