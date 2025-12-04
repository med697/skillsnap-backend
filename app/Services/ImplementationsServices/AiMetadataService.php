<?php

namespace App\Services\ImplementationsServices;

use App\Models\AiMetadata;
use App\Services\InterfacesServices\AiMetadataServiceInterface;

class AiMetadataService implements AiMetadataServiceInterface
{
    public function all()
    {
        return AiMetadata::all();
    }

    public function find($id)
    {
        return AiMetadata::findOrFail($id);
    }

    public function create(array $data)
    {
        return AiMetadata::create($data);
    }

    public function update($id, array $data)
    {
        $aiMetadata = AiMetadata::findOrFail($id);
        $aiMetadata->update($data);
        return $aiMetadata;
    }

    public function delete($id)
    {
        $aiMetadata = AiMetadata::findOrFail($id);
        $aiMetadata->delete();
        return true;
    }
} 