<?php

class ShopFactory
{
    public static function createShop($type, $data)
    {
        if (!is_string($type) || !is_array($data)) {
            throw new InvalidArgumentException('Invalid shop details.');
        }

        $categories = [
            'barbershop' => 1,
            'salon' => 2
        ];

        if (!isset($categories[$type])) {
            throw new InvalidArgumentException("Invalid shop type.");
        }

        foreach ([
            'shop_name', 'description', 'address', 'barangay', 'phone',
            'email', 'opening_time', 'closing_time', 'latitude', 'longitude',
        ] as $field) {
            if (
                isset($data[$field])
                && !is_string($data[$field])
                && !is_numeric($data[$field])
            ) {
                throw new InvalidArgumentException('Invalid value for ' . $field . '.');
            }
        }

        $shopName = trim((string) ($data['shop_name'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $capacity = filter_var(
            $data['capacity'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if ($shopName === '' || strlen($shopName) > 150) {
            throw new InvalidArgumentException('Enter a shop name of 1 to 150 characters.');
        }

        if ($address === '' || strlen($address) > 255) {
            throw new InvalidArgumentException('Enter a shop address of 1 to 255 characters.');
        }

        if ($capacity === false || $capacity < 0) {
            throw new InvalidArgumentException('Capacity must be zero or a positive whole number.');
        }

        $email = trim((string) ($data['email'] ?? ''));
        if (
            $email !== ''
            && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)
        ) {
            throw new InvalidArgumentException('Enter a valid shop email address.');
        }

        foreach ([
            'description' => 5000,
            'barangay' => 100,
            'phone' => 30,
        ] as $field => $maxLength) {
            if (strlen(trim((string) ($data[$field] ?? ''))) > $maxLength) {
                throw new InvalidArgumentException(
                    ucfirst($field) . ' must be ' . $maxLength . ' characters or fewer.'
                );
            }
        }

        foreach (['opening_time', 'closing_time'] as $field) {
            $time = (string) ($data[$field] ?? '');
            if ($time !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
                throw new InvalidArgumentException('Enter valid opening and closing times.');
            }
        }

        $latitude = $data['latitude'] ?? '';
        $longitude = $data['longitude'] ?? '';
        if (($latitude === '') !== ($longitude === '')) {
            throw new InvalidArgumentException('Enter both coordinates or leave both blank.');
        }

        if ($latitude !== '') {
            require_once __DIR__ . '/../Structural/MapAdapter.php';
            $coordinates = MapAdapter::convert($latitude, $longitude);
            $latitude = $coordinates['lat'];
            $longitude = $coordinates['lng'];
        } else {
            $latitude = null;
            $longitude = null;
        }

        return [
            'category_id' => $categories[$type],
            'shop_name' => $shopName,
            'description' => trim($data['description'] ?? ''),
            'address' => $address,
            'barangay' => trim($data['barangay'] ?? ''),
            'phone' => trim($data['phone'] ?? ''),
            'email' => $email ?: null,
            'opening_time' => ($data['opening_time'] ?? '') ?: null,
            'closing_time' => ($data['closing_time'] ?? '') ?: null,
            'capacity' => $capacity,
            'latitude' => $latitude,
            'longitude' => $longitude
        ];
    }
}
