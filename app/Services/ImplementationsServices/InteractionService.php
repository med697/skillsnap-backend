<?php

namespace App\Services\ImplementationsServices;

use App\Models\Interaction;
use App\Services\InterfacesServices\InteractionServiceInterface;

class InteractionService implements InteractionServiceInterface
{
    public function all()
    {
        return Interaction::all();
    }

    public function find($id)
    {
        return Interaction::findOrFail($id);
    }

    public function create(array $data)
    {
        return Interaction::create($data);
    }

    public function update($id, array $data)
    {
        $interaction = Interaction::findOrFail($id);
        $interaction->update($data);
        return $interaction;
    }

    public function delete($id)
    {
        $interaction = Interaction::findOrFail($id);
        $interaction->delete();
        return true;
    }
} 