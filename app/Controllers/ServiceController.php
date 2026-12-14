<?php

require_once __DIR__ . '/../Models/Service.php';

class ServiceController
{
    private Service $service;

    public function __construct(PDO $db)
    {
        $this->service = new Service($db);
    }

    public function add($data)
    {
        return $this->service->create($data);
    }

    public function listByShop($shopId)
    {
        return $this->service->getByShop($shopId);
    }

    public function update($id, $data)
    {
        return $this->service->update($id, $data);
    }

    public function delete($id)
    {
        return $this->service->delete($id);
    }

    public static function validateInput(array $data): array|string
    {
        foreach (['service_name', 'description', 'price', 'duration_minutes'] as $field) {
            if (
                isset($data[$field])
                && !is_string($data[$field])
                && !is_numeric($data[$field])
            ) {
                return 'Invalid service details.';
            }
        }

        $name = trim((string) ($data['service_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $duration = filter_var(
            $data['duration_minutes'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($name === '' || strlen($name) > 150) {
            return 'Service name must be between 1 and 150 characters.';
        }

        if (strlen($description) > 5000) {
            return 'Service description must be 5,000 characters or fewer.';
        }

        if (
            $price === false || !is_finite((float) $price)
            || $price < 0 || $price > 99999999.99
        ) {
            return 'Enter a valid non-negative service price.';
        }

        if ($duration === false || $duration < 1 || $duration > 1440) {
            return 'Duration must be between 1 and 1,440 minutes.';
        }

        return [
            'service_name' => $name,
            'description' => $description ?: null,
            'price' => $price,
            'duration_minutes' => $duration,
        ];
    }
}
